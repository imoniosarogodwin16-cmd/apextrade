<?php
/**
 * Suspicious Activity Actions API Handler
 * 
 * Handles POST requests for suspicious activity flag actions:
 * - dismiss: Dismiss a suspicious activity flag with reason
 * - escalate: Escalate a suspicious activity flag with reason
 * 
 * Task 14.3: Flag Dismissal and Escalation Actions
 * - Create API endpoints to handle dismiss and escalate operations
 * - Require mandatory reason fields for both actions
 * - Validate input and return appropriate responses
 */

require_once __DIR__ . '/../../../src/autoload.php';
require_once __DIR__ . '/../../../src/Helpers/functions.php';
require_once __DIR__ . '/../../../includes/auth.php';

use App\Core\Session;
use App\Core\Csrf;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

// Get content type - support both JSON and form data
header('Content-Type: application/json');
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

// Get input data based on content type
if (strpos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

// Verify CSRF token (optional for JSON, required for form data)
if (strpos($contentType, 'application/json') === false) {
    if (!Csrf::verify($input['_csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid security token. Please try again.'
        ]);
        exit;
    }
}

$action = trim($input['action'] ?? '');
$flagId = (int)($input['flag_id'] ?? 0);
$reason = trim($input['reason'] ?? '');

$api = new AdminApiClient();

try {
    // Validate required fields
    if (!$flagId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Flag ID is required'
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

    // Check minimum length for reason
    if (strlen($reason) < 10) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Reason must be at least 10 characters long'
        ]);
        exit;
    }

    switch ($action) {
        case 'dismiss':
            $result = $api->dismissSuspiciousActivityFlag($flagId, $reason);
            
            if ($api->hasError()) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $api->getLastError()
                ]);
                exit;
            }
            
            // Set session message for redirect
            Session::set('success', 'Suspicious activity flag dismissed successfully');
            
            echo json_encode([
                'success' => true,
                'message' => 'Flag dismissed successfully',
                'data' => $result,
                'redirect' => url('admin/suspicious-activity.php?status=dismissed')
            ]);
            break;
            
        case 'escalate':
            $result = $api->escalateSuspiciousActivityFlag($flagId, $reason);
            
            if ($api->hasError()) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $api->getLastError()
                ]);
                exit;
            }
            
            // Set session message for redirect
            Session::set('success', 'Suspicious activity flag escalated successfully');
            
            echo json_encode([
                'success' => true,
                'message' => 'Flag escalated successfully',
                'data' => $result,
                'redirect' => url('admin/suspicious-activity.php?status=escalated')
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Unknown action: ' . e($action)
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
