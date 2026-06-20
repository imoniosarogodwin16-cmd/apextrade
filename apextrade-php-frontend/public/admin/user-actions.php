<?php
/**
 * User Actions Handler
 * 
 * Processes suspend, ban, and reactivate actions
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Core\Csrf;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('admin/users.php'));
    exit;
}

// Verify CSRF token
if (!Csrf::verify($_POST['_csrf_token'] ?? '')) {
    Session::set('error', 'Invalid security token. Please try again.');
    header('Location: ' . url('admin/users.php'));
    exit;
}

$action = sanitizeString($_POST['action'] ?? '');
$userId = sanitizeInt($_POST['user_id'] ?? 0);
$reason = sanitizeString($_POST['reason'] ?? '');

if (!$userId || !$action) {
    Session::set('error', 'Invalid request parameters');
    header('Location: ' . url('admin/users.php'));
    exit;
}

$api = new AdminApiClient();
$success = false;
$errorMessage = 'An unknown error occurred';

switch ($action) {
    case 'suspend':
        if (empty($reason)) {
            Session::set('error', 'Suspension reason is required');
            header('Location: ' . url('admin/user-detail.php?id=' . $userId));
            exit;
        }
        
        $result = $api->suspendUser($userId, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'User account suspended successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to suspend account';
        }
        break;
    
    case 'ban':
        if (empty($reason)) {
            Session::set('error', 'Ban reason is required');
            header('Location: ' . url('admin/user-detail.php?id=' . $userId));
            exit;
        }
        
        $result = $api->banUser($userId, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'User account banned successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to ban account';
        }
        break;
    
    case 'reactivate':
        $result = $api->reactivateUser($userId);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'User account reactivated successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to reactivate account';
        }
        break;
    
    default:
        Session::set('error', 'Unknown action');
        header('Location: ' . url('admin/users.php'));
        exit;
}

if (!$success) {
    Session::set('error', $errorMessage);
}

header('Location: ' . url('admin/user-detail.php?id=' . $userId));
exit;
