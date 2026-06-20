<?php

namespace App\Services;

use App\Core\ApiClient;
use App\Core\CacheManager;

/**
 * TraderService - Orchestrates trader data fetching, caching, and avatar assignment
 * 
 * This service coordinates between the backend API, cache, and avatar service
 * to provide a seamless trader data experience with intelligent fallback.
 */
class TraderService
{
    private ApiClient $api;
    private CacheManager $cache;
    private AvatarService $avatarService;
    private string $logFile;

    /**
     * @param ApiClient $api API client for backend communication
     * @param CacheManager $cache Cache manager for response caching
     * @param AvatarService $avatarService Avatar service for trader avatars
     */
    public function __construct(ApiClient $api, CacheManager $cache, AvatarService $avatarService)
    {
        $this->api = $api;
        $this->cache = $cache;
        $this->avatarService = $avatarService;
        
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $this->logFile = $logDir . '/traders.log';
    }

    /**
     * Fetch traders with caching and fallback
     * 
     * Orchestrates the entire data flow:
     * 1. Check cache for valid data
     * 2. If cache miss, call Plain PHP backend API (which calls OKX)
     * 3. Merge OKX traders with local sample traders
     * 4. Normalize data format and assign avatars
     * 5. Cache and return results
     * 
     * @param array $params Query parameters (search, sort, page, risk, etc.)
     * @return array ['data' => Trader[], 'meta' => array, 'using_fallback' => bool]
     */
    public function fetchTraders(array $params = []): array
    {
        // Generate cache key based on params
        $cacheKey = $this->generateCacheKey($params);
        
        // Try to get from cache first (Requirement 3.1, 3.3)
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            $this->log('INFO', 'Cache hit for traders', ['cache_key' => $cacheKey]);
            $cached['meta']['from_cache'] = true;
            return $cached;
        }
        
        $this->log('INFO', 'Cache miss, fetching from API', ['cache_key' => $cacheKey]);
        
        // Fetch from Plain PHP backend API (which calls OKX)
        $response = $this->api->get('/api/v1/traders', $params);
        
        if ($response['success'] && isset($response['data'])) {
            // Success - process the API data
            $apiData = $response['data'];
            
            // Extract OKX traders if present
            $okxTraders = [];
            if (isset($apiData['okx_traders']) && is_array($apiData['okx_traders'])) {
                // Map OKX format to local format (Requirement 1.1, 1.4)
                foreach ($apiData['okx_traders'] as $okxTrader) {
                    $okxTraders[] = $this->mapOKXToLocal($okxTrader);
                }
            } elseif (is_array($apiData) && !isset($apiData['meta'])) {
                // Legacy format: assume all data is traders
                $okxTraders = is_array($apiData) ? $apiData : [];
            }
            
            // Get sample traders for merging
            $sampleTraders = $this->getSampleTraders();
            
            // Merge OKX traders with samples (Requirement 1.2)
            $mergedTraders = $this->mergeOKXWithSamples($okxTraders, $sampleTraders);
            
            // Assign avatars to all traders (Requirement 4.1, 4.4)
            $mergedTraders = $this->assignAvatars($mergedTraders);
            
            $result = [
                'data' => $mergedTraders,
                'meta' => $apiData['meta'] ?? [
                    'pagination' => [
                        'current_page' => (int)($params['page'] ?? 1),
                        'per_page' => (int)($params['per_page'] ?? 20),
                        'total' => count($mergedTraders),
                        'last_page' => 1
                    ]
                ],
                'using_fallback' => false
            ];
            
            // Cache the result (5 minutes TTL - Requirement 3.2)
            $this->cache->set($cacheKey, $result, 300);
            
            return $result;
        }
        
        // API failed - use fallback data (Requirement 1.3, 2.2)
        $this->log('WARNING', 'API call failed, using fallback data', [
            'error' => $response['error'] ?? 'Unknown error',
            'status' => $response['status'] ?? 0
        ]);
        
        $fallbackData = $this->getSampleTraders();
        
        return [
            'data' => $fallbackData,
            'meta' => [
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => count($fallbackData),
                    'total' => count($fallbackData),
                    'last_page' => 1
                ],
                'using_fallback' => true
            ],
            'using_fallback' => true
        ];
    }

    /**
     * Fetch single trader details
     * 
     * @param string|int $id Trader ID
     * @return array|null Trader data or null if not found
     */
    public function getTrader($id): ?array
    {
        // Try cache first
        $cacheKey = "trader_{$id}";
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            $this->log('INFO', 'Cache hit for trader', ['trader_id' => $id]);
            return $cached;
        }
        
        // Fetch from API
        $response = $this->api->get("/api/v1/traders/{$id}");
        
        if ($response['success'] && isset($response['data'])) {
            $trader = $response['data'];
            
            // Assign avatar
            if (!isset($trader['avatar']) || empty($trader['avatar'])) {
                $trader['avatar'] = $this->avatarService->generateAvatar(
                    $trader['id'] ?? $id,
                    $trader['display_name'] ?? $trader['username'] ?? null
                );
            }
            
            // Cache for 5 minutes
            $this->cache->set($cacheKey, $trader, 300);
            
            return $trader;
        }
        
        $this->log('WARNING', 'Failed to fetch trader', [
            'trader_id' => $id,
            'error' => $response['error'] ?? 'Unknown error'
        ]);
        
        // Try to find in sample traders
        $sampleTraders = $this->getSampleTraders();
        foreach ($sampleTraders as $trader) {
            if ($trader['id'] == $id) {
                return $trader;
            }
        }
        
        return null;
    }

    /**
     * Merge OKX API traders with sample traders
     * 
     * This creates a comprehensive dataset by combining real OKX data
     * with local sample traders. OKX traders take precedence.
     * 
     * @param array $okxTraders Traders from OKX API (already normalized)
     * @param array $sampleTraders Local sample traders
     * @return array Merged trader list
     * 
     * Validates: Requirement 1.2
     */
    private function mergeOKXWithSamples(array $okxTraders, array $sampleTraders): array
    {
        // Start with OKX traders (they take precedence)
        $merged = $okxTraders;
        
        // Track OKX trader IDs to avoid duplicates
        $okxIds = array_map(function($trader) {
            return $trader['id'] ?? null;
        }, $okxTraders);
        $okxIds = array_filter($okxIds);
        
        // Add sample traders that don't conflict with OKX IDs
        foreach ($sampleTraders as $sampleTrader) {
            $sampleId = $sampleTrader['id'] ?? null;
            
            // Only add if ID doesn't exist in OKX traders
            if ($sampleId === null || !in_array($sampleId, $okxIds)) {
                $merged[] = $sampleTrader;
            }
        }
        
        $this->log('INFO', 'Merged traders', [
            'okx_count' => count($okxTraders),
            'sample_count' => count($sampleTraders),
            'total_count' => count($merged)
        ]);
        
        return $merged;
    }

    /**
     * Map OKX API response to local format
     * 
     * Normalizes OKX trader data structure to match our local format.
     * Handles missing fields gracefully with sensible defaults.
     * 
     * Expected OKX format (from /api/v5/copytrading/public-lead-traders):
     * {
     *   "uniqueCode": "E1A2B3C4D5",
     *   "nickName": "CryptoTrader2026",
     *   "ror": "1.5625",
     *   "ror30Day": "0.3420",
     *   "winRatio": "0.7850",
     *   "curCopyTotalAmt": "2450000.00",
     *   "copyTotalNum": "1247"
     * }
     * 
     * @param array $okxTrader OKX trader data
     * @return array Normalized trader data
     * 
     * Validates: Requirement 1.4
     */
    private function mapOKXToLocal(array $okxTrader): array
    {
        // Extract performance data (OKX uses decimal format, multiply by 100 for percentage)
        $ror = (float)($okxTrader['ror'] ?? 0) * 100; // Total ROI
        $ror7Day = (float)($okxTrader['ror7Day'] ?? 0) * 100;
        $ror30Day = (float)($okxTrader['ror30Day'] ?? 0) * 100;
        $ror90Day = (float)($okxTrader['ror90Day'] ?? 0) * 100;
        $winRatio = (float)($okxTrader['winRatio'] ?? 0) * 100;
        
        // Determine risk level (we don't have max drawdown from OKX public API)
        $riskLevel = 'Medium'; // Default to medium
        
        // Calculate performance grade based on 30d ROI
        $performanceGrade = 'B';
        if ($ror30Day >= 30) {
            $performanceGrade = 'A+';
        } elseif ($ror30Day >= 20) {
            $performanceGrade = 'A';
        } elseif ($ror30Day >= 15) {
            $performanceGrade = 'A-';
        } elseif ($ror30Day >= 10) {
            $performanceGrade = 'B+';
        } elseif ($ror30Day >= 5) {
            $performanceGrade = 'B';
        } else {
            $performanceGrade = 'B-';
        }
        
        // Generate display name from nickname if not provided
        $username = $okxTrader['nickName'] ?? 'trader_' . ($okxTrader['uniqueCode'] ?? uniqid());
        $displayName = $okxTrader['nickName'] ?? $this->generateDisplayName($username);
        
        // Map to local format
        return [
            'id' => 'okx_' . ($okxTrader['uniqueCode'] ?? uniqid()),
            'username' => $username,
            'display_name' => $displayName,
            'first_name' => explode(' ', $displayName)[0] ?? 'Unknown',
            'last_name' => explode(' ', $displayName)[1] ?? 'Trader',
            'avatar' => $okxTrader['avatar'] ?? null, // OKX provides avatars
            'bio' => $okxTrader['bio'] ?? 'Professional trader from OKX.',
            'location' => $okxTrader['location'] ?? 'Global',
            'risk_level' => $okxTrader['riskLevel'] ?? $riskLevel,
            'verified' => true, // OKX traders are verified
            'performance_grade' => $okxTrader['performanceGrade'] ?? $performanceGrade,
            
            // Performance Metrics (Requirement 1.4)
            'roi_7d' => round($ror7Day, 2),
            'roi_30d' => round($ror30Day, 2),
            'roi_90d' => round($ror90Day, 2),
            'roi_1y' => round($ror, 2), // Total ROI as 1-year
            'win_rate' => round($winRatio, 2),
            'total_trades' => 0, // Not provided by OKX public API
            'aum' => (float)($okxTrader['curCopyTotalAmt'] ?? 0),
            'copiers_count' => (int)($okxTrader['copyTotalNum'] ?? 0),
            'max_drawdown' => 0, // Not provided by OKX public API
            'sharpe_ratio' => 1.5, // Not provided, default value
            'avg_trade_duration' => '7 days', // Not provided
            'trader_since' => date('Y-m-d', strtotime('-2 years')), // Not provided
            
            // Historical data (generate if not provided)
            'returns' => $okxTrader['returns'] ?? $this->generateReturns($ror30Day),
            
            // Source metadata
            'source' => 'okx',
            'okx_id' => $okxTrader['uniqueCode'] ?? null,
        ];
    }

    /**
     * Generate a display name from username
     * 
     * Converts usernames like "crypto_veteran" to "Crypto Veteran"
     * 
     * @param string $username Username
     * @return string Display name
     */
    private function generateDisplayName(string $username): string
    {
        // Remove common prefixes/suffixes
        $cleaned = preg_replace('/^(trader|user|crypto)_|_(trader|user|crypto)$/i', '', $username);
        
        // Replace underscores and hyphens with spaces
        $cleaned = str_replace(['_', '-'], ' ', $cleaned);
        
        // Capitalize each word
        return ucwords(strtolower($cleaned));
    }

    /**
     * Generate historical returns based on current ROI
     * 
     * Creates a plausible 6-month return history based on 30-day ROI
     * 
     * @param float $currentRoi Current 30-day ROI
     * @return array Array of 6 monthly returns
     */
    private function generateReturns(float $currentRoi): array
    {
        $returns = [];
        $baseReturn = $currentRoi;
        
        // Generate 6 months of returns with some variance
        for ($i = 5; $i >= 0; $i--) {
            $variance = ($i === 0) ? 0 : (rand(-20, 20) / 100); // -20% to +20% variance
            $monthReturn = $baseReturn * (1 + $variance);
            $returns[] = round($monthReturn, 1);
        }
        
        return $returns;
    }

    /**
     * Assign avatars to traders
     * 
     * @param array $traders Array of trader data
     * @return array Traders with avatars assigned
     */
    private function assignAvatars(array $traders): array
    {
        foreach ($traders as &$trader) {
            // Only generate avatar if not already set
            if (!isset($trader['avatar']) || empty($trader['avatar'])) {
                $traderId = $trader['id'] ?? uniqid();
                $name = $trader['display_name'] ?? $trader['username'] ?? null;
                
                $trader['avatar'] = $this->avatarService->generateAvatar($traderId, $name);
            }
        }
        
        return $traders;
    }

    /**
     * Get sample/fallback traders
     * 
     * @return array Sample trader data with avatars
     */
    private function getSampleTraders(): array
    {
        $sampleTraders = [
            [
                'id' => 1,
                'username' => 'crypto_veteran',
                'display_name' => 'Marcus Sterling',
                'first_name' => 'Marcus',
                'last_name' => 'Sterling',
                'bio' => 'Professional trader with 8+ years in crypto markets. Specialized in swing trading and technical analysis.',
                'location' => 'Singapore',
                'risk_level' => 'Medium',
                'verified' => true,
                'performance_grade' => 'A+',
                'roi_7d' => 8.5,
                'roi_30d' => 24.3,
                'roi_90d' => 67.8,
                'roi_1y' => 145.2,
                'win_rate' => 74.5,
                'total_trades' => 1247,
                'aum' => 4250000,
                'copiers_count' => 2847,
                'max_drawdown' => -12.4,
                'sharpe_ratio' => 1.85,
                'avg_trade_duration' => '6.2 days',
                'trader_since' => '2016-03-15',
                'returns' => [12.5, 15.8, -3.2, 18.9, 22.1, 24.3],
                'source' => 'sample'
            ],
            [
                'id' => 2,
                'username' => 'blockchain_pro',
                'display_name' => 'Sarah Chen',
                'first_name' => 'Sarah',
                'last_name' => 'Chen',
                'bio' => 'Blockchain enthusiast and DeFi specialist. Focus on long-term growth strategies.',
                'location' => 'Hong Kong',
                'risk_level' => 'Low',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 5.2,
                'roi_30d' => 18.7,
                'roi_90d' => 52.3,
                'roi_1y' => 112.8,
                'win_rate' => 68.9,
                'total_trades' => 892,
                'aum' => 3180000,
                'copiers_count' => 1923,
                'max_drawdown' => -8.7,
                'sharpe_ratio' => 1.62,
                'avg_trade_duration' => '12.5 days',
                'trader_since' => '2017-08-22',
                'returns' => [8.5, 12.3, 5.7, 15.2, 16.8, 18.7],
                'source' => 'sample'
            ],
            [
                'id' => 3,
                'username' => 'defi_master',
                'display_name' => 'Alex Rodriguez',
                'first_name' => 'Alex',
                'last_name' => 'Rodriguez',
                'bio' => 'Aggressive trader targeting high-growth altcoins. High risk, high reward strategy.',
                'location' => 'Dubai',
                'risk_level' => 'High',
                'verified' => true,
                'performance_grade' => 'B+',
                'roi_7d' => 15.8,
                'roi_30d' => 42.5,
                'roi_90d' => 95.7,
                'roi_1y' => 198.4,
                'win_rate' => 62.3,
                'total_trades' => 2134,
                'aum' => 2850000,
                'copiers_count' => 1456,
                'max_drawdown' => -28.5,
                'sharpe_ratio' => 1.12,
                'avg_trade_duration' => '3.1 days',
                'trader_since' => '2018-01-10',
                'returns' => [25.8, -5.4, 32.1, 28.9, 35.2, 42.5],
                'source' => 'sample'
            ],
            [
                'id' => 4,
                'username' => 'btc_hodler',
                'display_name' => 'James Wilson',
                'first_name' => 'James',
                'last_name' => 'Wilson',
                'bio' => 'Bitcoin maximalist with proven track record. Conservative approach with steady returns.',
                'location' => 'London',
                'risk_level' => 'Low',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 4.3,
                'roi_30d' => 16.2,
                'roi_90d' => 45.8,
                'roi_1y' => 98.5,
                'win_rate' => 71.2,
                'total_trades' => 654,
                'aum' => 5120000,
                'copiers_count' => 3245,
                'max_drawdown' => -7.2,
                'sharpe_ratio' => 1.78,
                'avg_trade_duration' => '18.3 days',
                'trader_since' => '2015-11-05',
                'returns' => [10.2, 11.8, 8.5, 13.6, 14.9, 16.2],
                'source' => 'sample'
            ],
            [
                'id' => 5,
                'username' => 'eth_whale',
                'display_name' => 'Emma Thompson',
                'first_name' => 'Emma',
                'last_name' => 'Thompson',
                'bio' => 'Ethereum ecosystem specialist. Expert in Layer 2 solutions and NFT markets.',
                'location' => 'Berlin',
                'risk_level' => 'Medium',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 7.1,
                'roi_30d' => 21.8,
                'roi_90d' => 61.4,
                'roi_1y' => 132.7,
                'win_rate' => 69.8,
                'total_trades' => 1089,
                'aum' => 3890000,
                'copiers_count' => 2156,
                'max_drawdown' => -11.3,
                'sharpe_ratio' => 1.71,
                'avg_trade_duration' => '8.7 days',
                'trader_since' => '2017-05-20',
                'returns' => [14.2, 16.5, 12.8, 18.3, 19.7, 21.8],
                'source' => 'sample'
            ],
            [
                'id' => 6,
                'username' => 'alt_hunter',
                'display_name' => 'Michael Chang',
                'first_name' => 'Michael',
                'last_name' => 'Chang',
                'bio' => 'Altcoin specialist hunting hidden gems. Data-driven approach with technical indicators.',
                'location' => 'Seoul',
                'risk_level' => 'High',
                'verified' => false,
                'performance_grade' => 'B',
                'roi_7d' => 12.4,
                'roi_30d' => 35.6,
                'roi_90d' => 78.9,
                'roi_1y' => 165.3,
                'win_rate' => 64.7,
                'total_trades' => 1876,
                'aum' => 1950000,
                'copiers_count' => 987,
                'max_drawdown' => -22.8,
                'sharpe_ratio' => 1.28,
                'avg_trade_duration' => '4.5 days',
                'trader_since' => '2018-09-14',
                'returns' => [18.5, 22.3, -8.2, 28.4, 31.2, 35.6],
                'source' => 'sample'
            ],
            [
                'id' => 7,
                'username' => 'stable_gains',
                'display_name' => 'Lisa Martinez',
                'first_name' => 'Lisa',
                'last_name' => 'Martinez',
                'bio' => 'Risk-averse trader focusing on stablecoins and yield farming. Consistent returns.',
                'location' => 'Miami',
                'risk_level' => 'Low',
                'verified' => true,
                'performance_grade' => 'B+',
                'roi_7d' => 3.2,
                'roi_30d' => 12.5,
                'roi_90d' => 38.7,
                'roi_1y' => 82.4,
                'win_rate' => 76.3,
                'total_trades' => 432,
                'aum' => 2780000,
                'copiers_count' => 1654,
                'max_drawdown' => -5.1,
                'sharpe_ratio' => 1.95,
                'avg_trade_duration' => '22.1 days',
                'trader_since' => '2019-02-28',
                'returns' => [8.7, 9.5, 10.2, 11.3, 11.8, 12.5],
                'source' => 'sample'
            ],
            [
                'id' => 8,
                'username' => 'momentum_king',
                'display_name' => 'David Park',
                'first_name' => 'David',
                'last_name' => 'Park',
                'bio' => 'Momentum trader riding market trends. Fast-paced trading style with quick profits.',
                'location' => 'Tokyo',
                'risk_level' => 'High',
                'verified' => true,
                'performance_grade' => 'A-',
                'roi_7d' => 11.2,
                'roi_30d' => 32.8,
                'roi_90d' => 82.5,
                'roi_1y' => 172.9,
                'win_rate' => 66.5,
                'total_trades' => 2567,
                'aum' => 3240000,
                'copiers_count' => 1823,
                'max_drawdown' => -18.9,
                'sharpe_ratio' => 1.42,
                'avg_trade_duration' => '2.8 days',
                'trader_since' => '2017-12-03',
                'returns' => [20.3, 18.7, 15.2, 25.8, 28.9, 32.8],
                'source' => 'sample'
            ],
            [
                'id' => 9,
                'username' => 'swing_wizard',
                'display_name' => 'Jennifer Kim',
                'first_name' => 'Jennifer',
                'last_name' => 'Kim',
                'bio' => 'Swing trader with exceptional timing. Balance between risk and reward.',
                'location' => 'Vancouver',
                'risk_level' => 'Medium',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 6.8,
                'roi_30d' => 22.4,
                'roi_90d' => 64.3,
                'roi_1y' => 138.6,
                'win_rate' => 72.1,
                'total_trades' => 1345,
                'aum' => 4050000,
                'copiers_count' => 2478,
                'max_drawdown' => -10.6,
                'sharpe_ratio' => 1.68,
                'avg_trade_duration' => '9.4 days',
                'trader_since' => '2016-07-18',
                'returns' => [15.3, 17.8, 14.2, 19.5, 20.8, 22.4],
                'source' => 'sample'
            ],
            [
                'id' => 10,
                'username' => 'quant_trader',
                'display_name' => 'Robert Lee',
                'first_name' => 'Robert',
                'last_name' => 'Lee',
                'bio' => 'Quantitative analyst using algorithmic strategies. Data science meets trading.',
                'location' => 'Sydney',
                'risk_level' => 'Medium',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 7.9,
                'roi_30d' => 25.6,
                'roi_90d' => 71.2,
                'roi_1y' => 152.3,
                'win_rate' => 70.4,
                'total_trades' => 1678,
                'aum' => 3650000,
                'copiers_count' => 2134,
                'max_drawdown' => -13.8,
                'sharpe_ratio' => 1.58,
                'avg_trade_duration' => '7.3 days',
                'trader_since' => '2016-11-22',
                'returns' => [16.8, 19.2, 17.5, 21.3, 23.4, 25.6],
                'source' => 'sample'
            ],
            [
                'id' => 11,
                'username' => 'breakout_pro',
                'display_name' => 'Sophia Nguyen',
                'first_name' => 'Sophia',
                'last_name' => 'Nguyen',
                'bio' => 'Breakout pattern specialist. Technical analysis expert with proven results.',
                'location' => 'Toronto',
                'risk_level' => 'Medium',
                'verified' => false,
                'performance_grade' => 'B+',
                'roi_7d' => 6.3,
                'roi_30d' => 19.8,
                'roi_90d' => 56.7,
                'roi_1y' => 124.5,
                'win_rate' => 67.8,
                'total_trades' => 967,
                'aum' => 2340000,
                'copiers_count' => 1289,
                'max_drawdown' => -14.2,
                'sharpe_ratio' => 1.45,
                'avg_trade_duration' => '10.8 days',
                'trader_since' => '2018-04-07',
                'returns' => [12.8, 14.5, 11.2, 16.7, 18.3, 19.8],
                'source' => 'sample'
            ],
            [
                'id' => 12,
                'username' => 'crypto_whale',
                'display_name' => 'Thomas Anderson',
                'first_name' => 'Thomas',
                'last_name' => 'Anderson',
                'bio' => 'Large-cap crypto investor. Institutional-grade strategies for serious traders.',
                'location' => 'Zurich',
                'risk_level' => 'Low',
                'verified' => true,
                'performance_grade' => 'A',
                'roi_7d' => 5.7,
                'roi_30d' => 20.3,
                'roi_90d' => 58.9,
                'roi_1y' => 128.7,
                'win_rate' => 73.5,
                'total_trades' => 756,
                'aum' => 6780000,
                'copiers_count' => 3892,
                'max_drawdown' => -9.4,
                'sharpe_ratio' => 1.82,
                'avg_trade_duration' => '15.6 days',
                'trader_since' => '2015-06-12',
                'returns' => [13.5, 15.8, 14.2, 17.6, 18.9, 20.3],
                'source' => 'sample'
            ]
        ];

        // Assign avatars to sample traders
        return $this->assignAvatars($sampleTraders);
    }

    /**
     * Generate cache key from query parameters
     * 
     * @param array $params Query parameters
     * @return string Cache key
     */
    private function generateCacheKey(array $params): string
    {
        // Sort params for consistent cache keys
        ksort($params);
        
        // Create hash of params
        $paramsHash = md5(json_encode($params));
        
        return "traders_{$paramsHash}";
    }

    /**
     * Log message to file
     * 
     * @param string $level Log level (INFO, WARNING, ERROR)
     * @param string $message Log message
     * @param array $context Additional context data
     * @return void
     */
    private function log(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}\n";
        
        @file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
