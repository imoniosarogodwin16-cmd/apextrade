<?php
/**
 * Admin Dashboard
 * 
 * Overview of platform statistics and key metrics
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'dashboard';
$pageTitle = 'Dashboard - ApexTrade Admin';

$api = new AdminApiClient();

// Get dashboard statistics
$stats = $api->getDashboardStats() ?? [];

// If API call failed, set error
if ($api->hasError()) {
    Session::set('error', 'Failed to load dashboard: ' . $api->getLastError());
}

// Get counts for sidebar badges
$deposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$withdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$kyc = $api->getPendingKyc(['per_page' => 1]);

$pendingDepositsCount = $deposits['meta']['total'] ?? 0;
$pendingWithdrawalsCount = $withdrawals['meta']['total'] ?? 0;
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Dashboard</h1>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Total Users</h6>
                        <h3 class="mb-0"><?php echo e(number_format($stats['total_users'] ?? 0)); ?></h3>
                    </div>
                    <i class="bi bi-people-fill" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Active Users</h6>
                        <h3 class="mb-0"><?php echo e(number_format($stats['active_users'] ?? 0)); ?></h3>
                    </div>
                    <i class="bi bi-activity" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Trading Volume</h6>
                        <h3 class="mb-0">$<?php echo e(number_format($stats['total_volume'] ?? 0, 0)); ?></h3>
                    </div>
                    <i class="bi bi-graph-up-arrow" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Pending Actions</h6>
                        <h3 class="mb-0"><?php echo e($pendingDepositsCount + $pendingWithdrawalsCount + $pendingKycCount); ?></h3>
                    </div>
                    <i class="bi bi-hourglass-split" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Items Overview -->
<div class="row mb-4">
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Pending Deposits</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Awaiting approval</span>
                    <span class="badge bg-danger" style="font-size: 1.2em;">
                        <?php echo (int)$pendingDepositsCount; ?>
                    </span>
                </div>
                <a href="<?php echo url('admin/deposits.php'); ?>" class="btn btn-sm btn-outline-danger mt-3 w-100">
                    Review Deposits
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Pending Withdrawals</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Awaiting approval</span>
                    <span class="badge bg-danger" style="font-size: 1.2em;">
                        <?php echo (int)$pendingWithdrawalsCount; ?>
                    </span>
                </div>
                <a href="<?php echo url('admin/withdrawals.php'); ?>" class="btn btn-sm btn-outline-danger mt-3 w-100">
                    Review Withdrawals
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-shield-check"></i> Pending KYC</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Awaiting verification</span>
                    <span class="badge bg-warning text-dark" style="font-size: 1.2em;">
                        <?php echo (int)$pendingKycCount; ?>
                    </span>
                </div>
                <a href="<?php echo url('admin/kyc.php'); ?>" class="btn btn-sm btn-outline-warning mt-3 w-100">
                    Review KYC
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Links</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-primary w-100">
                            <i class="bi bi-people"></i> Manage Users
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="<?php echo url('admin/deposits.php'); ?>" class="btn btn-outline-success w-100">
                            <i class="bi bi-arrow-down-circle"></i> Approve Transactions
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="<?php echo url('admin/audit-log.php'); ?>" class="btn btn-outline-info w-100">
                            <i class="bi bi-journal-text"></i> View Audit Log
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
