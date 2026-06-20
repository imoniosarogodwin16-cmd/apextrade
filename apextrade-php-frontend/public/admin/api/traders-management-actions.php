<?php
/**
 * Traders Management Actions API Handler
 * 
 * Handles POST requests for trader management actions:
 * - pause: Pause a trader (prevents new followers)
 * - resume: Resume a paused trader
 * 
 * Task 6.3: Trader Pause and Resume Actions
 */

require_once __DIR__ . '/../../../src/autoload.php';
require_once __DIR__ . '/../../../src/Helpers/functions.php';
require_once __DIR__ . '/../../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

header('Content-Type: application/json');

// Get JSON request body
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$action = $input['action'] ?? null;
$api = new AdminApiClient();

try {
    switch ($action) {
        case 'pause':
            $traderId = (int)($input['trader_id'] ?? 0);
            $reason = trim($input['reason'] ?? '');
            
            if (!$traderId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Trader ID is required'
                ]);
                exit;
            }
            
            if (!$reason) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Reason is required'
                ]);
                exit;
            }
            
            $result = $api->pauseTrader($traderId, $reason);
            
            if ($api->hasError()) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $api->getLastError()
                ]);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Trader paused successfully',
                'data' => $result
            ]);
            break;
            
        case 'resume':
            $traderId = (int)($input['trader_id'] ?? 0);
            
            if (!$traderId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Trader ID is required'
                ]);
                exit;
            }
            
            $result = $api->resumeTrader($traderId);
            
            if ($api->hasError()) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $api->getLastError()
                ]);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Trader resumed successfully',
                'data' => $result
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Unknown action'
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>
