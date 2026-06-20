<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Services\OKXService;
use ApexTrade\Repositories\Table;
use Exception;

/**
 * TradersApiController
 * 
 * Handles trader-related API endpoints with OKX API integration
 */
class TradersApiController extends BaseController
{
    private OKXService $okxService;

    public function __construct()
    {
        // Load environment configuration
        $config = require dirname(__DIR__, 2) . '/config/config.php';
        
        // Initialize OKX service
        $apiKey = $config['okx']['api_key'] ?? '';
        $apiSecret = $config['okx']['api_secret'] ?? '';
        $passphrase = $config['okx']['passphrase'] ?? '';
        $apiUrl = $config['okx']['api_url'] ?? 'https://www.okx.com';
        
        $this->okxService = new OKXService($apiKey, $apiSecret, $passphrase, $apiUrl);
    }

    /**
     * GET /api/v1/traders
     * 
     * List traders with pagination and filtering
     * Merges Bybit API data with local sample traders
     * 
     * Query Parameters:
     * - search: string (search by name/username)
     * - sort: string (roi_30d, roi_1y, aum, win_rate, copiers_count)
     * - direction: string (asc, desc)
     * - risk: string (low, medium, high)
     * - page: int
     * - per_page: int (default: 20)
     */
    public function index(Request $request): void
    {
        try {
            // Get query parameters
            $search = $request->input('search');
            $sort = $request->input('sort', 'roi_30d');
            $direction = $request->input('direction', 'desc');
            $risk = $request->input('risk');
            $page = max(1, (int)$request->input('page', 1));
            $perPage = max(1, min(100, (int)$request->input('per_page', 20)));

            // Validate sort field
            $validSorts = ['roi_30d', 'roi_1y', 'aum', 'win_rate', 'copiers_count', 'roi_7d', 'roi_90d', 'total_trades'];
            if (!in_array($sort, $validSorts, true)) {
                $sort = 'roi_30d';
            }

            // Fetch traders from local database
            $where = [];
            if ($risk) {
                $where['LOWER(risk_level) = ?'] = strtolower((string)$risk);
            }
            if ($search) {
                $where['(username LIKE ? OR display_name LIKE ?)'] = ['%' . $search . '%', '%' . $search . '%'];
            }

            $localTraders = $this->paginate('traders', $where, $sort, $direction, $perPage, $page);

            // Try to fetch OKX traders (non-blocking - don't fail if API is down)
            $okxTraders = [];
            try {
                $okxResult = $this->okxService->getLeaderboard([
                    'instType' => 'SWAP' // Futures trading
                ]);

                if ($okxResult['success'] && !empty($okxResult['data'])) {
                    $okxTraders = $this->mapOKXTraders($okxResult['data']);
                }
            } catch (Exception $e) {
                // Log error but continue with local data
                error_log("TradersApiController: Failed to fetch OKX traders: " . $e->getMessage());
            }

            // Merge OKX traders with local traders
            if (!empty($okxTraders)) {
                $localTraders['data'] = $this->mergeTraders($okxTraders, $localTraders['data']);
                $localTraders['meta']['okx_integration'] = true;
                $localTraders['meta']['okx_traders_count'] = count($okxTraders);
            } else {
                $localTraders['meta']['okx_integration'] = false;
            }

            $this->json($localTraders);

        } catch (Exception $e) {
            $this->error('Failed to fetch traders: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/traders/{id}
     * 
     * Get detailed trader information
     */
    public function show(Request $request, string $id): void
    {
        try {
            // Check if this is an OKX trader ID (starts with 'okx_')
            if (strpos($id, 'okx_') === 0) {
                $okxCode = substr($id, 4); // Remove 'okx_' prefix
                
                $okxResult = $this->okxService->getTraderDetails($okxCode);
                
                if ($okxResult['success'] && !empty($okxResult['data'])) {
                    $trader = $this->mapOKXTraderDetails($okxResult['data'][0] ?? []);
                    $this->json(['data' => $trader]);
                    return;
                }
                
                $this->error('Trader not found', 404);
                return;
            }

            // Local trader
            $trader = Table::find('traders', $id);
            if (!$trader) {
                $this->error('Trader not found', 404);
                return;
            }

            // Add related data
            $trader['performance_history'] = $this->getPerformanceHistory($id);
            $trader['open_positions'] = $this->getOpenPositions($id);
            $trader['trade_history'] = $this->getTradeHistory($id, 10);
            $trader['source'] = 'local';

            $this->json(['data' => $trader]);

        } catch (Exception $e) {
            $this->error('Failed to fetch trader: ' . $e->getMessage(), 500);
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
     */
    public function copy(Request $request): void
    {
        try {
            // Validate required fields
            $data = $this->requireFields($request, ['trader_id', 'amount', 'mode']);
            if ($data === null) {
                return; // Error already sent by requireFields
            }

            $traderId = $data['trader_id'];
            $amount = (float)$data['amount'];
            $mode = $data['mode'];

            // Validate amount (minimum $100)
            if ($amount < 100) {
                $this->error('Validation failed', 422, [
                    'amount' => ['Minimum investment amount is $100']
                ]);
                return;
            }

            // Validate mode
            if (!in_array($mode, ['smart', 'fixed'], true)) {
                $this->error('Validation failed', 422, [
                    'mode' => ['Mode must be either "smart" or "fixed"']
                ]);
                return;
            }

            // Verify trader exists
            $trader = Table::find('traders', $traderId);
            if (!$trader) {
                $this->error('Trader not found', 404);
                return;
            }

            // TODO: Implement actual copy trading logic
            // For now, return a mock response
            $copyId = uniqid('copy_', true);

            $this->json([
                'data' => [
                    'copy_id' => $copyId,
                    'trader_id' => (int)$traderId,
                    'trader_name' => $trader['username'] ?? 'Unknown',
                    'amount' => $amount,
                    'mode' => $mode,
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ]
            ], 201);

        } catch (Exception $e) {
            $this->error('Failed to initiate copy trading: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Map OKX API traders to local format
     * 
     * @param array $okxTraders Raw OKX trader data
     * @return array Normalized trader data
     */
    private function mapOKXTraders(array $okxTraders): array
    {
        $mapped = [];

        foreach ($okxTraders as $trader) {
            $mapped[] = [
                'id' => 'okx_' . ($trader['uniqueCode'] ?? uniqid()),
                'okx_id' => $trader['uniqueCode'] ?? null,
                'username' => $trader['nickName'] ?? 'Unknown',
                'display_name' => $trader['nickName'] ?? 'Unknown Trader',
                'bio' => 'Professional trader from OKX',
                'avatar' => $trader['avatar'] ?? null,
                'risk_level' => $this->calculateRiskLevel($trader),
                'verified' => true,
                'performance_grade' => $this->calculateGrade((float)($trader['ror'] ?? 0) * 100),
                
                // Performance metrics (OKX format)
                'roi_7d' => round((float)($trader['ror7Day'] ?? 0) * 100, 2),
                'roi_30d' => round((float)($trader['ror30Day'] ?? 0) * 100, 2),
                'roi_90d' => round((float)($trader['ror90Day'] ?? 0) * 100, 2),
                'roi_1y' => round((float)($trader['ror'] ?? 0) * 100, 2), // Total ROI
                'win_rate' => round((float)($trader['winRatio'] ?? 0) * 100, 2),
                'total_trades' => 0, // Not provided by OKX public API
                'aum' => (float)($trader['curCopyTotalAmt'] ?? 0),
                'copiers_count' => (int)($trader['copyTotalNum'] ?? 0),
                'max_drawdown' => 0, // Not directly provided
                'pnl' => (float)($trader['pnl'] ?? 0),
                
                // Metadata
                'source' => 'okx',
                'trader_since' => date('Y-m-d', time() - (365 * 24 * 60 * 60)) // Default to 1 year
            ];
        }

        return $mapped;
    }

    /**
     * Map OKX trader details to local format
     * 
     * @param array $okxTrader Raw OKX trader details
     * @return array Normalized trader data
     */
    private function mapOKXTraderDetails(array $okxTrader): array
    {
        $traders = $this->mapOKXTraders([$okxTrader]);
        return $traders[0] ?? [];
    }

    /**
     * Merge OKX traders with local traders
     * 
     * @param array $okxTraders OKX traders
     * @param array $localTraders Local traders
     * @return array Merged trader list
     */
    private function mergeTraders(array $okxTraders, array $localTraders): array
    {
        // Add source metadata to local traders
        foreach ($localTraders as &$trader) {
            if (!isset($trader['source'])) {
                $trader['source'] = 'local';
            }
        }

        // Prepend OKX traders (they're usually top performers)
        return array_merge($okxTraders, $localTraders);
    }

    /**
     * Map local sort field to OKX sort field
     * 
     * @param string $sort Local sort field
     * @return string OKX sort field
     */
    private function mapSortToOKX(string $sort): string
    {
        return match ($sort) {
            'roi_30d' => 'ror', // Rate of return
            'roi_1y' => 'ror',
            'roi_7d' => 'ror',
            'roi_90d' => 'ror',
            'aum' => 'curCopyTotalAmt',
            'win_rate' => 'winRatio',
            'copiers_count' => 'copyTotalNum',
            default => 'ror'
        };
    }

    /**
     * Calculate risk level from trader data
     * 
     * @param array $trader Trader data
     * @return string Risk level (Low, Medium, High)
     */
    private function calculateRiskLevel(array $trader): string
    {
        $maxDrawdown = abs($trader['maxDrawDown'] ?? 0);
        
        if ($maxDrawdown < 10) {
            return 'Low';
        } elseif ($maxDrawdown < 25) {
            return 'Medium';
        } else {
            return 'High';
        }
    }

    /**
     * Calculate performance grade from ROI
     * 
     * @param float $roi ROI percentage
     * @return string Grade (A+, A, B+, B, C, D, F)
     */
    private function calculateGrade(float $roi): string
    {
        if ($roi >= 50) return 'A+';
        if ($roi >= 35) return 'A';
        if ($roi >= 25) return 'B+';
        if ($roi >= 15) return 'B';
        if ($roi >= 5) return 'C';
        if ($roi >= 0) return 'D';
        return 'F';
    }

    /**
     * Get performance history for a trader
     * 
     * @param string $traderId Trader ID
     * @param int $limit Number of records
     * @return array Performance history
     */
    private function getPerformanceHistory(string $traderId, int $limit = 30): array
    {
        $stmt = $this->pdo()->prepare(
            "SELECT timestamp, value, daily_return 
             FROM performance_history 
             WHERE trader_id = ? 
             ORDER BY timestamp DESC 
             LIMIT {$limit}"
        );
        $stmt->execute([$traderId]);
        return array_reverse($stmt->fetchAll());
    }

    /**
     * Get open positions for a trader
     * 
     * @param string $traderId Trader ID
     * @param int $limit Number of records
     * @return array Open positions
     */
    private function getOpenPositions(string $traderId, int $limit = 10): array
    {
        $stmt = $this->pdo()->prepare(
            "SELECT * FROM open_positions 
             WHERE trader_id = ? 
             ORDER BY entry_time DESC 
             LIMIT {$limit}"
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }

    /**
     * Get trade history for a trader
     * 
     * @param string $traderId Trader ID
     * @param int $limit Number of records
     * @return array Trade history
     */
    private function getTradeHistory(string $traderId, int $limit = 10): array
    {
        $stmt = $this->pdo()->prepare(
            "SELECT * FROM trade_history 
             WHERE trader_id = ? 
             ORDER BY entry_time DESC 
             LIMIT {$limit}"
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }
}

