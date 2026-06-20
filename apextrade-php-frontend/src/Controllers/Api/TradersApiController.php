<?php

namespace App\Controllers\Api;

use App\Core\Request;
use App\Services\OKXService;

/**
 * TradersApiController
 * 
 * Handles trader-related API endpoints with OKX API integration
 */
class TradersApiController
{
    private OKXService $okxService;
    private \PDO $pdo;

    public function __construct()
    {
        // Load database configuration
        $dbHost = getenv('DB_HOST') ?: '127.0.0.1';
        $dbPort = getenv('DB_PORT') ?: '3306';
        $dbName = getenv('DB_DATABASE') ?: 'apextrade';
        $dbUser = getenv('DB_USERNAME') ?: 'root';
        $dbPass = getenv('DB_PASSWORD') ?: '';
        
        // Initialize PDO
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $this->pdo = new \PDO($dsn, $dbUser, $dbPass, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        // Initialize OKX service
        $apiKey = getenv('OKX_API_KEY') ?: '';
        $apiSecret = getenv('OKX_API_SECRET') ?: '';
        $passphrase = getenv('OKX_API_PASSPHRASE') ?: '';
        $apiUrl = getenv('OKX_API_URL') ?: 'https://www.okx.com';
        
        $this->okxService = new OKXService($apiKey, $apiSecret, $passphrase, $apiUrl);
    }

    /**
     * GET /api/v1/traders
     * 
     * List traders with pagination and filtering
     * Merges OKX API data with local sample traders
     */
    public function index(): void
    {
        try {
            // Get query parameters
            $search = $_GET['search'] ?? null;
            $sort = $_GET['sort'] ?? 'roi_30d';
            $direction = $_GET['direction'] ?? 'desc';
            $risk = $_GET['risk'] ?? null;
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 20)));

            // Validate sort field
            $validSorts = ['roi_30d', 'total_roi', 'aum', 'win_rate', 'copiers_count', 'pnl'];
            if (!in_array($sort, $validSorts, true)) {
                $sort = 'roi_30d';
            }

            // Fetch traders from local database
            $where = ['1 = 1'];
            $params = [];
            
            if ($risk) {
                $where[] = 'LOWER(risk_level) = ?';
                $params[] = strtolower((string)$risk);
            }
            if ($search) {
                $where[] = '(username LIKE ? OR display_name LIKE ?)';
                $params[] = '%' . $search . '%';
                $params[] = '%' . $search . '%';
            }

            $whereClause = implode(' AND ', $where);
            $orderDirection = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
            $offset = ($page - 1) * $perPage;

            $countSql = "SELECT COUNT(*) as total FROM traders WHERE {$whereClause}";
            $stmt = $this->pdo->prepare($countSql);
            $stmt->execute($params);
            $total = $stmt->fetch()['total'];

            $sql = "SELECT * FROM traders WHERE {$whereClause} ORDER BY {$sort} {$orderDirection} LIMIT {$perPage} OFFSET {$offset}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $localTraders = $stmt->fetchAll();

            // Try to fetch OKX traders (non-blocking - don't fail if API is down)
            $okxTraders = [];
            try {
                $okxResult = $this->okxService->getLeaderboard([
                    'instType' => 'SWAP' // Futures trading
                ]);

                if ($okxResult['success'] && !empty($okxResult['data'])) {
                    $okxTraders = $this->mapOKXTraders($okxResult['data']);
                }
            } catch (\Exception $e) {
                // Log error but continue with local data
                error_log("TradersApiController: Failed to fetch OKX traders: " . $e->getMessage());
            }

            // Merge OKX traders with local traders
            $mergedTraders = $localTraders;
            if (!empty($okxTraders)) {
                $mergedTraders = $this->mergeTraders($okxTraders, $localTraders);
            }

            $response = [
                'data' => $mergedTraders,
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total + count($okxTraders),
                    'last_page' => ceil(($total + count($okxTraders)) / $perPage),
                    'okx_integration' => !empty($okxTraders),
                    'okx_traders_count' => count($okxTraders)
                ]
            ];

            $this->json($response);

        } catch (\Exception $e) {
            $this->error('Failed to fetch traders: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/traders/{id}
     * 
     * Get detailed trader information
     */
    public function show(string $id): void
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
            $stmt = $this->pdo->prepare("SELECT * FROM traders WHERE id = ?");
            $stmt->execute([$id]);
            $trader = $stmt->fetch();
            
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

        } catch (\Exception $e) {
            $this->error('Failed to fetch trader: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Map OKX API traders to local format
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
                'total_roi' => round((float)($trader['ror'] ?? 0) * 100, 2),
                'win_rate' => round((float)($trader['winRatio'] ?? 0) * 100, 2),
                'total_trades' => 0,
                'aum' => (float)($trader['curCopyTotalAmt'] ?? 0),
                'copiers_count' => (int)($trader['copyTotalNum'] ?? 0),
                'max_drawdown' => 0,
                'pnl' => (float)($trader['pnl'] ?? 0),
                
                // Metadata
                'source' => 'okx',
                'trader_since' => date('Y-m-d', time() - (365 * 24 * 60 * 60))
            ];
        }

        return $mapped;
    }

    /**
     * Map OKX trader details to local format
     */
    private function mapOKXTraderDetails(array $okxTrader): array
    {
        $traders = $this->mapOKXTraders([$okxTrader]);
        return $traders[0] ?? [];
    }

    /**
     * Merge OKX traders with local traders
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
     * Calculate risk level from trader data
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
     */
    private function getPerformanceHistory(string $traderId, int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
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
     */
    private function getOpenPositions(string $traderId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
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
     */
    private function getTradeHistory(string $traderId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM trade_history 
             WHERE trader_id = ? 
             ORDER BY entry_time DESC 
             LIMIT {$limit}"
        );
        $stmt->execute([$traderId]);
        return $stmt->fetchAll();
    }

    /**
     * Send JSON response
     */
    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Send error response
     */
    private function error(string $message, int $status = 400, array $errors = []): void
    {
        $response = ['error' => $message];
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        $this->json($response, $status);
    }
}
