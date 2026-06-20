<?php
/**
 * Support Tickets API Endpoint
 * 
 * Provides AJAX endpoints for support ticket operations:
 * - Reply to ticket (replyToTicket action)
 * - Resolve ticket (resolve action)
 * - Close ticket (close action) - Task 11.3
 * - Assign ticket (assign action) - Task 11.3
 * 
 * All actions include:
 * - Input validation
 * - Error handling with user-friendly messages
 * - Logging via admin audit trail (handled by backend API)
 * - JSON response format
 */

require_once __DIR__ . '/../../../src/autoload.php';
require_once __DIR__ . '/../../../src/Helpers/functions.php';
require_once __DIR__ . '/../../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

header('Content-Type: application/json');

$api = new AdminApiClient();
$response = ['success' => false, 'status' => 'error', 'message' => null, 'data' => null];

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? null;

    if (!$action) {
        throw new Exception('No action specified');
    }

    switch ($action) {
        case 'reply':
            $ticketId = (int)($input['ticket_id'] ?? 0);
            $message = $input['message'] ?? '';

            if ($ticketId <= 0) {
                throw new Exception('Invalid ticket ID');
            }

            if (empty($message)) {
                throw new Exception('Message cannot be empty');
            }

            $result = $api->replyToTicket($ticketId, $message);

            if ($api->hasError()) {
                throw new Exception($api->getLastError());
            }

            $response['success'] = true;
            $response['status'] = 'success';
            $response['message'] = 'Reply sent successfully';
            $response['data'] = $result['data'] ?? $result;
            break;

        case 'resolve':
            $ticketId = (int)($input['ticket_id'] ?? 0);

            if ($ticketId <= 0) {
                throw new Exception('Invalid ticket ID');
            }

            $result = $api->resolveTicket($ticketId);

            if ($api->hasError()) {
                throw new Exception($api->getLastError());
            }

            $response['success'] = true;
            $response['status'] = 'success';
            $response['message'] = 'Ticket marked as resolved';
            $response['data'] = $result['data'] ?? $result;
            break;

        case 'close':
            // Task 11.3: Close support ticket with optional resolution note
            $ticketId = (int)($input['ticket_id'] ?? 0);
            $resolutionNote = $input['resolution_note'] ?? '';

            // Validate ticket ID
            if ($ticketId <= 0) {
                throw new Exception('Invalid ticket ID');
            }

            // Call API to close ticket - backend handles logging and audit trail
            $result = $api->closeTicket($ticketId, $resolutionNote);

            // Check for API errors
            if ($api->hasError()) {
                throw new Exception($api->getLastError());
            }

            $response['success'] = true;
            $response['status'] = 'success';
            $response['message'] = 'Ticket closed successfully';
            $response['data'] = $result['data'] ?? $result;
            break;

        case 'assign':
            // Task 11.3: Assign support ticket to admin user
            $ticketId = (int)($input['ticket_id'] ?? 0);
            $adminId = (int)($input['admin_id'] ?? 0);

            // Validate ticket ID
            if ($ticketId <= 0) {
                throw new Exception('Invalid ticket ID');
            }

            // Validate admin ID
            if ($adminId <= 0) {
                throw new Exception('Invalid admin ID');
            }

            // Call API to assign ticket - backend handles logging and audit trail
            $result = $api->assignTicket($ticketId, $adminId);

            // Check for API errors
            if ($api->hasError()) {
                throw new Exception($api->getLastError());
            }

            $response['success'] = true;
            $response['status'] = 'success';
            $response['message'] = 'Ticket assigned successfully';
            $response['data'] = $result['data'] ?? $result;
            break;

        default:
            throw new Exception('Unknown action: ' . $action);
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
