<?php
/**
 * Announcement API Endpoint
 * 
 * Provides AJAX endpoints for announcement operations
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
$response = ['success' => false, 'data' => null, 'error' => null];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
        $announcementId = (int)$_GET['id'];
        $result = $api->getAnnouncement($announcementId);
        
        if ($api->hasError()) {
            $response['error'] = $api->getLastError();
        } else {
            $response['success'] = true;
            $response['data'] = $result['data'] ?? $result;
        }
    } else {
        $response['error'] = 'Invalid request';
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
