<?php

namespace ApexTrade\Http\Controllers\Api;

use ApexTrade\Controllers\BaseController;
use ApexTrade\Core\Request;
use ApexTrade\Services\BybitService;
use ApexTrade\Repositories\Table;
use Exception;

/**
 * TradersApiController
 * 
 * Handles trader-related API endpoints with Bybit API integration.
 * Provides real-time trader data from Bybit with fallback to local database.
 */
class TradersApiController extends BaseController
{
    private BybitService $bybitService;
    private int $cacheTtl = 300; // 5 minutes cache TTL

    public function __construct()
    {
        // Initialize BybitService with credentials from environment
        $apiKey = $_ENV['BYBIT_API_KEY'] ?? '';
        $apiSecret = $_ENV['BYBIT_API_SECRET'] ?? '';
        $baseUrl = $_ENV['BYBIT_API_URL'] ?? 'https://api.bybit.com';
        
        $this->bybitService = new BybitService($apiKey, $apiSecret, $baseUrl);
    }

    /**
     * GET /api/v1/traders
     * 
     * List traders with pagination and filtering, merging Bybit data with local database
     * 
     * Query Parameters:
     * - search: string (search by name/username)
     * - sort: string (roi_30d, roi_1y, aum, win_rate, copiers_count)
     * - direction: string (asc, desc)
     * - risk: string (low, medium, high)
     * - page: int
     * - per_page: int (default: 20, max: 100)
     * 
     * @param Request $request
     * @return void
     */
    public function index(Request $request): void
    {
        try {
            // Get query parameters
            $search = $request->input('search');
            $sort = $request->input('sort', 'roi_30d');
            $direction = strtolower($request->input('direction', 'desc'));
            $risk = $request->input('risk');
            $page = max(1, (int) $request->input('page', 1));
            $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
            
            // Validate sort field
            $validSortFields = ['roi_30d', 'roi_1y', 'aum', 'win_rate', 'copiers_count', 'total_roi', 'roi_7d', 'roi_90d'];
            if (!in_array($sort, $validSortFields, true)) {
                $sort = 'roi_30d';
            }
            
            // Validate direction
            $direction = $direction === 'asc' ? 'asc' : 'desc';
            
            // Try to get Bybit traders
            $bybitTraders = $this->fetchBybitTraders();
            
            // Get local traders from database
            $localTraders = $this->fetchLocalTraders($search, $risk, $sort, $direction, $perPage, $page);
            
            // Merge Bybit traders with local traders
            $mergedTraders = $this->mergeTraders($bybitTraders, $localTraders['data']);
            
            // Apply sorting to merged data
            $mergedTraders = $this->sortTraders($mergedTraders, $sort, $direction);
            
            // Apply pagination to merged data
            $offset = ($page - 1) * $perPage;
            $paginatedTraders = array_slice($mergedTraders, $offset, $perPage);
            
            // Calculate total
            $total = count($mergedTraders);
            
            // Build response
            $response = [
                'data' => $paginatedTraders,
                'meta' => [
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $total,
                        'last_page' => (int) max(1, ceil($total / $perPage)),
                    ],
                    'source' => !empty($bybitTraders) ? 'bybit_merged' : 'local_only',
                ],
            ];
            
            $this->json($response);
            
        } catch (Exception $e) {
            // Log error and return local traders only
            error_log("TradersApiController::index error: " . $e->getMessage());
            
            // Fallback to local traders only
            $where = [];
            if ($risk) {
                $where['LOWER(risk_level) = ?'] = strtolower((string) $risk);
            }
            if ($search) {
                $where['username LIKE ?'] = '%' . $search . '%';
            }
            
            $result = $this->paginate(
                'traders',
                $where,
                $request->input('sort', 'roi_30d'),
                $direction ?? 'desc',
                $perPage ?? 20,
                $page ?? 1
            );
            
            $result['meta']['source'] = 'local_fallback';
            $this->json($result);
        }
    }

    /**
     * GET /api/v1/traders/{id}
     * 
     * Get detailed trader information, checking Bybit first then local database
     * 
     * @param Request $request
     * @param string $id Trader ID
     * @return void
     */
    public function show(Request $request, string $id): void
    {
        try {
            // Try to get trader details from Bybit if ID looks like a Bybit ID
            $bybitTrader = null;
            if (preg_match('/^[a-zA-Z0-9_-]+$/', $id)) {
                $bybitResponse = $this->bybitService->getTraderDetails($id);
                if ($bybitResponse['success'] && !empty($bybitResponse['data'])) {
                    $bybitTrader = $this->mapBybitTraderToLocal($bybitResponse['data']);
                }
            }
            
            // If found in Bybit, return it
            if ($bybitTrader) {
                $this->json([
                    'data' => $bybitTrader,
                    'meta' => ['source' => 'bybit']
                ]);
                return;
            }
            
            // Fallback to local database
            $trader = Table::find('traders', $id);
            if (!$trader) {
                $this->error('Trader not found', 404);
                return;
            }
            
            // Enrich with related data
            $trader['performance_history'] = $this->getPerformanceHistory($id);
            $trader['open_positions'] = $this->getOpenPositions($id);
            $trader['trade_history'] = $this->getTradeHistory($id);
            
            $this->json([
                'data' => $trader,
                'meta' => ['source' => 'local']
            ]);
            
        } catch (Exception $e) {
            error_log("TradersApiController::show error: " . $e->getMessage());
            
            // Fallback to local database only
            $trader = Table::find('traders', $id);
            if (!$trader) {
                $this->error('Trader not found', 404);
                return;
            }
            
            $trader['performance_history'] = $this->getPerformanceHistory($id);
            $trader['open_positions'] = $this->getOpenPositions($id);
            $trader['trade_history'] = $this->getTradeHistory($id);
            
            $this->json([
                'data' => $trader,
                'meta' => ['source' => 'local_fallback']
            ]);
        }
    }

    /**
     * POST /api/v1/portfolio/copy
     * 
     * Initiate copy trading for a trader
     * 
     * Request Body:
     * {
     *   "trader_id": 1,
     *   "amount": 1000,
     *   "mode": "smart"|"fixed"
     * }
     * 
     * @param Request $request
     * @return void
     */
    public function copy(Request $request): void
    {
        try {
            // Validate required fields
            $data = $this->requireFields($request, ['trader_id', 'amount', 'mode']);
            if ($data === null) {
                return;
            }
            
            // Validate amount (minimum $100)
            $amount = (float) $data['amount'];
            if ($amount < 100) {
                $this->error('Validation failed', 422, [
                    'amount' => ['The amount must be at least $100']
                ]);
                return;
            }
            
            // Validate mode
            $mode = $data['mode'];
            if (!in_array($mode, ['smart', 'fixed'], true)) {
                $this->error('Validation failed', 422, [
                    'mode' => ['The mode must be either "smart" or "fixed"']
                ]);
                return;
            }
            
            // Check if trader exists
            $traderId = $data['trader_id'];
            $trader = Table::find('traders', $traderId);
            if (!$trader) {
                $this->error('Trader not found', 404);
                return;
            }
            
            // Check if user is authenticated
            if (!isset($request->user) || empty($request->user['id'])) {
                $this->error('Authentication required', 401);
                return;
            }
            
            $userId = $request->user['id'];
            
            // Check if user is trying to copy themselves
            if (isset($trader['user_id']) && (int) $trader['user_id'] === (int) $userId) {
                $this->error('Cannot copy your own trading', 400);
                return;
            }
            
            // Check if already copying this trader
            $stmt = $this->pdo()->prepare(
                'SELECT id FROM copy_followers WHERE user_id = ? AND master_trader_id = ? LIMIT 1'
            );
            $stmt->execute([$userId, $traderId]);
            $existingCopy = $stmt->fetchColumn();
            
            // Generate copy ID
            $copyId = $this->generateUuid();
            
            // Prepare copy data
            $copyData = [
                'user_id' => $userId,
                'master_trader_id' => $traderId,
                'copy_mode' => $mode,
                'allocated_amount' => $amount,
                'leverage_multiplier' => $request->input('leverage_multiplier', 1.0),
                'equity_stop_percent' => $request->input('equity_stop_percent'),
                'max_slippage_percent' => $request->input('max_slippage_percent'),
                'max_daily_positions' => $request->input('max_daily_positions'),
                'is_active' => 1,
                'followed_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            
            // If already copying, update the record
            if ($existingCopy) {
                unset($copyData['followed_at']);
                unset($copyData['created_at']);
                Table::update('copy_followers', $existingCopy, $copyData);
                $insertedId = (int) $existingCopy;
            } else {
                // Insert new copy record
                $insertedId = Table::insert('copy_followers', $copyData);
            }
            
            // Fetch the created/updated record
            $copyRecord = Table::find('copy_followers', $insertedId);
            
            // Build response
            $response = [
                'data' => [
                    'copy_id' => $copyId,
                    'trader_id' => (int) $traderId,
                    'amount' => $amount,
                    'mode' => $mode,
                    'status' => 'active',
                    'created_at' => $copyRecord['created_at'] ?? date('Y-m-d H:i:s'),
                ],
                'meta' => [
                    'message' => $existingCopy 
                        ? 'Copy trading settings updated successfully' 
                        : 'Copy trading initiated successfully'
                ]
            ];
            
            $this->json($response, $existingCopy ? 200 : 201);
            
        } catch (Exception $e) {
            error_log("TradersApiController::copy error: " . $e->getMessage());
            $this->error('Failed to initiate copy trading: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Fetch traders from Bybit API
     * 
     * @return array Array of Bybit traders
     */
    private function fetchBybitTraders(): array
    {
        try {
            $response = $this->bybitService->getLeaderboard([
                'limit' => 50, // Get top 50 traders from Bybit
                'sort' => 'roi',
                'timeframe' => '30d',
            ]);
            
            if (!$response['success'] || empty($response['data'])) {
                return [];
            }
            
            // Map Bybit traders to local format
            $traders = [];
            $list = $response['data']['list'] ?? $response['data'];
            
            if (!is_array($list)) {
                return [];
            }
            
            foreach ($list as $bybitTrader) {
                $traders[] = $this->mapBybitTraderToLocal($bybitTrader);
            }
            
            return $traders;
            
        } catch (Exception $e) {
            error_log("Failed to fetch Bybit traders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch traders from local database
     * 
     * @param string|null $search Search term
     * @param string|null $risk Risk level filter
     * @param string $sort Sort field
     * @param string $direction Sort direction
     * @param int $perPage Items per page
     * @param int $page Current page
     * @return array Paginated local traders
     */
    private function fetchLocalTraders(?string $search, ?string $risk, string $sort, string $direction, int $perPage, int $page): array
    {
        $where = [];
        
        if ($risk) {
            $where['LOWER(risk_level) = ?'] = strtolower($risk);
        }
        
        if ($search) {
            $where['username LIKE ? OR display_name LIKE ?'] = ['%' . $search . '%', '%' . $search . '%'];
        }
        
        return $this->paginate('traders', $where, $sort, $direction, $perPage, $page);
    }

    /**
     * Merge Bybit traders with local traders
     * 
     * @param array $bybitTraders Traders from Bybit
     * @param array $localTraders Traders from local database
     * @return array Merged trader list
     */
    private function mergeTraders(array $bybitTraders, array $localTraders): array
    {
        // If no Bybit traders, return local only
        if (empty($bybitTraders)) {
            return $localTraders;
        }
        
        // Add source metadata
        foreach ($bybitTraders as &$trader) {
            $trader['source'] = 'bybit';
        }
        
        foreach ($localTraders as &$trader) {
            $trader['source'] = 'local';
        }
        
        // Merge: Bybit traders first, then local traders
        return array_merge($bybitTraders, $localTraders);
    }

    /**
     * Sort traders by specified field
     * 
     * @param array $traders Trader list
     * @param string $sort Sort field
     * @param string $direction Sort direction
     * @return array Sorted traders
     */
    private function sortTraders(array $traders, string $sort, string $direction): array
    {
        usort($traders, function ($a, $b) use ($sort, $direction) {
            $aVal = $a[$sort] ?? 0;
            $bVal = $b[$sort] ?? 0;
            
            if ($direction === 'asc') {
                return $aVal <=> $bVal;
            } else {
                return $bVal <=> $aVal;
            }
        });
        
        return $traders;
    }

    /**
     * Map Bybit trader data to local format
     * 
     * @param array $bybitTrader Bybit trader data
     * @return array Normalized trader data
     */
    private function mapBybitTraderToLocal(array $bybitTrader): array
    {
        // Extract ROI data
        $roi = $bybitTrader['roi'] ?? [];
        $pnl = $bybitTrader['pnl'] ?? [];
        
        return [
            'id' => $bybitTrader['traderUid'] ?? $bybitTrader['traderId'] ?? null,
            'username' => $bybitTrader['traderName'] ?? $bybitTrader['username'] ?? 'Unknown',
            'display_name' => $bybitTrader['displayName'] ?? $bybitTrader['traderName'] ?? 'Unknown Trader',
            'avatar' => $bybitTrader['avatar'] ?? null,
            'bio' => $bybitTrader['description'] ?? null,
            'location' => $bybitTrader['location'] ?? null,
            'risk_level' => $this->calculateRiskLevel($bybitTrader),
            'verified' => $bybitTrader['verified'] ?? false,
            'performance_grade' => $this->calculatePerformanceGrade($roi),
            
            // Performance metrics
            'roi_7d' => $roi['roi7d'] ?? 0,
            'roi_30d' => $roi['roi30d'] ?? 0,
            'roi_90d' => $roi['roi90d'] ?? 0,
            'roi_1y' => $roi['roi1y'] ?? 0,
            'win_rate' => $pnl['winRate'] ?? 0,
            'total_trades' => $bybitTrader['totalTrades'] ?? 0,
            'aum' => $bybitTrader['aum'] ?? 0,
            'copiers_count' => $bybitTrader['followers'] ?? $bybitTrader['copiers'] ?? 0,
            'max_drawdown' => $bybitTrader['maxDrawDown'] ?? 0,
            'total_roi' => $pnl['totalPnl'] ?? 0,
            
            // Metadata
            'source' => 'bybit',
            'bybit_id' => $bybitTrader['traderUid'] ?? $bybitTrader['traderId'] ?? null,
        ];
    }

    /**
     * Calculate risk level based on trader metrics
     * 
     * @param array $trader Trader data
     * @return string Risk level (Low, Medium, High)
     */
    private function calculateRiskLevel(array $trader): string
    {
        $maxDrawdown = abs((float) ($trader['maxDrawDown'] ?? 0));
        
        if ($maxDrawdown < 10) {
            return 'Low';
        } elseif ($maxDrawdown < 25) {
            return 'Medium';
        } else {
            return 'High';
        }
    }

    /**
     * Calculate performance grade based on ROI
     * 
     * @param array $roi ROI data
     * @return string Performance grade (A+, A, B+, B, C+, C, D)
     */
    private function calculatePerformanceGrade(array $roi): string
    {
        $roi30d = (float) ($roi['roi30d'] ?? 0);
        
        if ($roi30d >= 50) return 'A+';
        if ($roi30d >= 30) return 'A';
        if ($roi30d >= 20) return 'B+';
        if ($roi30d >= 10) return 'B';
        if ($roi30d >= 5) return 'C+';
        if ($roi30d >= 0) return 'C';
        return 'D';
    }

    /**
     * Get performance history for a trader
     * 
     * @param string $traderId Trader ID
     * @return array Performance history
     */
    private function getPerformanceHistory(string $traderId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT timestamp, value, daily_return FROM performance_history WHERE trader_id = ? ORDER BY timestamp DESC LIMIT 100'
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }

    /**
     * Get open positions for a trader
     * 
     * @param string $traderId Trader ID
     * @return array Open positions
     */
    private function getOpenPositions(string $traderId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT * FROM open_positions WHERE trader_id = ? ORDER BY entry_time DESC LIMIT 100'
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }

    /**
     * Get trade history for a trader
     * 
     * @param string $traderId Trader ID
     * @return array Trade history
     */
    private function getTradeHistory(string $traderId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT * FROM trade_history WHERE trader_id = ? ORDER BY entry_time DESC LIMIT 100'
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }

    /**
     * Generate a UUID v4
     * 
     * @return string UUID
     */
    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // Set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // Set bits 6-7 to 10
        
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
