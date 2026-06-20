<?php
/**
 * Copy Trading Actions API Handler
 * 
 * Handles POST requests for copy trading actions:
 * - force_close: Force close a copy trading position
 * 
 * Task 6.2: Position Force-Close Action (future, called from 6.1 page)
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
        case 'force_close':
            $positionId = (int)($input['position_id'] ?? 0);
            $reason = trim($input['reason'] ?? '');
            
            if (!$positionId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Position ID is required'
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
            
            $result = $api->forceClosePosition($positionId, $reason);
            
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
                'message' => 'Position force closed successfully',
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
