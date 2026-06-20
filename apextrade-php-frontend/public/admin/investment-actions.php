<?php
/**
 * Investment Actions Handler
 * 
 * Task 8.2: Payout management actions
 * Task 8.3: Investment cancellation
 * 
 * Processes:
 * - Trigger manual payout
 * - Override payout amount
 * - Cancel investment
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
    header('Location: ' . url('admin/active-investments.php'));
    exit;
}

// Verify CSRF token
if (!Csrf::verify($_POST['_csrf_token'] ?? '')) {
    Session::set('error', 'Invalid security token. Please try again.');
    header('Location: ' . url('admin/active-investments.php'));
    exit;
}

$action = sanitizeString($_POST['action'] ?? '');
$investmentId = sanitizeInt($_POST['investment_id'] ?? 0);
$reason = sanitizeString($_POST['reason'] ?? '');
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;

if (!$investmentId || !$action) {
    Session::set('error', 'Invalid request parameters');
    header('Location: ' . url('admin/active-investments.php'));
    exit;
}

$api = new AdminApiClient();
$success = false;
$errorMessage = 'An unknown error occurred';

switch ($action) {
    case 'manual_payout':
        $result = $api->triggerManualPayout($investmentId);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Manual payout triggered successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to trigger manual payout';
        }
        break;
    
    case 'override_payout':
        if (empty($reason)) {
            Session::set('error', 'Override reason is required');
            header('Location: ' . url('admin/investment-detail.php?id=' . $investmentId));
            exit;
        }
        
        if ($amount <= 0) {
            Session::set('error', 'Payout amount must be greater than 0');
            header('Location: ' . url('admin/investment-detail.php?id=' . $investmentId));
            exit;
        }
        
        $result = $api->overridePayoutAmount($investmentId, $amount, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Payout amount overridden successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to override payout amount';
        }
        break;
    
    case 'cancel':
        if (empty($reason)) {
            Session::set('error', 'Cancellation reason is required');
            header('Location: ' . url('admin/investment-detail.php?id=' . $investmentId));
            exit;
        }
        
        $result = $api->cancelInvestment($investmentId, $reason);
        if ($result && !$api->hasError()) {
            $success = true;
            Session::set('success', 'Investment cancelled successfully');
        } else {
            $errorMessage = $api->getLastError() ?? 'Failed to cancel investment';
        }
        break;
    
    default:
        Session::set('error', 'Unknown action');
        header('Location: ' . url('admin/active-investments.php'));
        exit;
}

if (!$success) {
    Session::set('error', $errorMessage);
}

header('Location: ' . url('admin/investment-detail.php?id=' . $investmentId));
exit;
