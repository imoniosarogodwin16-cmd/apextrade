<?php
/**
 * Trader Application Actions Handler
 * 
 * Processes approve and reject actions for trader applications
 * 
 * Task 5.2: Trader Application Approval and Rejection
 * - Approve with profit-share percentage
 * - Reject with mandatory reason
 * - Display success toast after action
 * 
 * Requirements: 9.2, 9.3, 9.5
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
    header('Location: ' . url('admin/trader-applications.php'));
    exit;
}

// Verify CSRF token
if (!Csrf::verify($_POST['_csrf_token'] ?? '')) {
    Session::set('error', 'Invalid security token. Please try again.');
    header('Location: ' . url('admin/trader-applications.php'));
    exit;
}

$action = sanitizeString($_POST['action'] ?? '');
$applicationId = sanitizeInt($_POST['application_id'] ?? 0);
$profitSharePercentage = isset($_POST['profit_share_percentage']) ? (float)$_POST['profit_share_percentage'] : null;
$notes = sanitizeString($_POST['notes'] ?? '');
$reason = sanitizeString($_POST['reason'] ?? '');

if (!$applicationId || !$action) {
    Session::set('error', 'Invalid request parameters');
    header('Location: ' . url('admin/trader-applications.php'));
    exit;
}

$api = new AdminApiClient();
$success = false;
$errorMessage = 'An unknown error occurred';

switch ($action) {
    case 'approve':
        // Validate profit share percentage
        if ($profitSharePercentage === null || $profitSharePercentage < 0 || $profitSharePercentage > 100) {
            Session::set('error', 'Profit share percentage is required and must be between 0-100');
            header('Location: ' . url('admin/trader-application-detail.php?id=' . $applicationId));
            exit;
        }
        
        $result = $api->approveTraderApplication($applicationId, $profitSharePercentage);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Trader application approved successfully. Profit share set to ' . number_format($profitSharePercentage, 2) . '%');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to approve trader application';
        }
        break;
    
    case 'reject':
        if (empty($reason)) {
            Session::set('error', 'Rejection reason is required');
            header('Location: ' . url('admin/trader-application-detail.php?id=' . $applicationId));
            exit;
        }
        
        $result = $api->rejectTraderApplication($applicationId, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Trader application rejected successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to reject trader application';
        }
        break;
    
    default:
        Session::set('error', 'Unknown action');
        header('Location: ' . url('admin/trader-applications.php'));
        exit;
}

if (!$success) {
    Session::set('error', $errorMessage);
}

header('Location: ' . url('admin/trader-application-detail.php?id=' . $applicationId));
exit;
