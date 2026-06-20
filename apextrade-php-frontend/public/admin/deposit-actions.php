<?php
/**
 * Deposit Actions Handler
 * 
 * Processes approve and reject actions for deposits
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
    header('Location: ' . url('admin/deposits.php'));
    exit;
}

// Verify CSRF token
if (!Csrf::verify($_POST['_csrf_token'] ?? '')) {
    Session::set('error', 'Invalid security token. Please try again.');
    header('Location: ' . url('admin/deposits.php'));
    exit;
}

$action = sanitizeString($_POST['action'] ?? '');
$depositId = sanitizeInt($_POST['deposit_id'] ?? 0);
$notes = sanitizeString($_POST['notes'] ?? '');
$reason = sanitizeString($_POST['reason'] ?? '');

if (!$depositId || !$action) {
    Session::set('error', 'Invalid request parameters');
    header('Location: ' . url('admin/deposits.php'));
    exit;
}

$api = new AdminApiClient();
$success = false;
$errorMessage = 'An unknown error occurred';

switch ($action) {
    case 'approve':
        $data = [];
        if ($notes) {
            $data['notes'] = $notes;
        }
        
        $result = $api->approveDeposit($depositId, $data);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Deposit approved successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to approve deposit';
        }
        break;
    
    case 'reject':
        if (empty($reason)) {
            Session::set('error', 'Rejection reason is required');
            header('Location: ' . url('admin/deposit-detail.php?id=' . $depositId));
            exit;
        }
        
        $result = $api->rejectDeposit($depositId, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Deposit rejected successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to reject deposit';
        }
        break;
    
    default:
        Session::set('error', 'Unknown action');
        header('Location: ' . url('admin/deposits.php'));
        exit;
}

if (!$success) {
    Session::set('error', $errorMessage);
}

header('Location: ' . url('admin/deposit-detail.php?id=' . $depositId));
exit;
