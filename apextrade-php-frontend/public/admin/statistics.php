<?php
/**
 * Platform Statistics Dashboard
 * 
 * Displays comprehensive platform statistics and reporting metrics
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'reports';
$pageTitle = 'Platform Statistics - ApexTrade Admin';

$api = new AdminApiClient();

// Get time period filter from request
$period = $_GET['period'] ?? 'all-time';
$fromDate = $_GET['from_date'] ?? null;
$toDate = $_GET['to_date'] ?? null;

// Build filters array
$filters = ['period' => $period];
if ($fromDate) {
    $filters['from_date'] = $fromDate;
}
if ($toDate) {
    $filters['to_date'] = $toDate;
}

// Get statistics
$stats = $api->getStatistics($filters) ?? [];

// If API call failed, set error
if ($api->hasError()) {
    Session::set('error', 'Failed to load statistics: ' . $api->getLastError());
}

// Get counts for sidebar badges
$deposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$withdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$kyc = $api->getPendingKyc(['per_page' => 1]);

$pendingDepositsCount = $deposits['meta']['total'] ?? 0;
$pendingWithdrawalsCount = $withdrawals['meta']['total'] ?? 0;
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Extract statistics data
$summary = $stats['summary'] ?? [];
$deposits_stats = $stats['deposits'] ?? [];
$withdrawals_stats = $stats['withdrawals'] ?? [];
$users_stats = $stats['users'] ?? [];
$platform_metrics = $stats['platform_metrics'] ?? [];
$crypto_breakdown = $stats['crypto_breakdown'] ?? [];

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Platform Statistics</h1>
</div>

<!-- Time Period Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row align-items-end">
            <div class="col-md-3">
                <label for="periodSelect" class="form-label">Time Period</label>
                <select id="periodSelect" name="period" class="form-select" onchange="updatePeriod()">
                    <option value="all-time" <?php echo $period === 'all-time' ? 'selected' : ''; ?>>All Time</option>
                    <option value="last-7-days" <?php echo $period === 'last-7-days' ? 'selected' : ''; ?>>Last 7 Days</option>
                    <option value="last-30-days" <?php echo $period === 'last-30-days' ? 'selected' : ''; ?>>Last 30 Days</option>
                    <option value="custom-range" <?php echo $period === 'custom-range' ? 'selected' : ''; ?>>Custom Range</option>
                </select>
            </div>
            
            <?php if ($period === 'custom-range'): ?>
                <div class="col-md-3">
                    <label for="fromDate" class="form-label">From Date</label>
                    <input type="date" id="fromDate" name="from_date" class="form-control" value="<?php echo e($fromDate); ?>">
                </div>
                
                <div class="col-md-3">
                    <label for="toDate" class="form-label">To Date</label>
                    <input type="date" id="toDate" name="to_date" class="form-control" value="<?php echo e($toDate); ?>">
                </div>
            <?php endif; ?>
            
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Total Users</h6>
                        <h3 class="mb-0"><?php echo e(number_format($summary['total_users'] ?? 0)); ?></h3>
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
                        <h3 class="mb-0"><?php echo e(number_format($summary['active_users'] ?? 0)); ?></h3>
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
                        <h6 class="card-title text-uppercase">Total Deposits</h6>
                        <h3 class="mb-0">$<?php echo e(number_format($deposits_stats['total_amount'] ?? 0, 0)); ?></h3>
                    </div>
                    <i class="bi bi-arrow-down-circle-fill" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title text-uppercase">Total Withdrawals</h6>
                        <h3 class="mb-0">$<?php echo e(number_format($withdrawals_stats['total_amount'] ?? 0, 0)); ?></h3>
                    </div>
                    <i class="bi bi-arrow-up-circle-fill" style="font-size: 2rem; opacity: 0.5;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Financial Metrics Section -->
<div class="row mb-4">
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Deposit Metrics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <p class="text-muted mb-1">Total Amount</p>
                        <h4 class="mb-3">$<?php echo e(number_format($deposits_stats['total_amount'] ?? 0, 2)); ?></h4>
                    </div>
                    <div class="col-6">
                        <p class="text-muted mb-1">Transaction Count</p>
                        <h4 class="mb-3"><?php echo e(number_format($deposits_stats['transaction_count'] ?? 0)); ?></h4>
                    </div>
                </div>
                
                <?php if (isset($deposits_stats['trend'])): ?>
                    <div class="trend-indicator">
                        <?php if ($deposits_stats['trend'] > 0): ?>
                            <span class="badge bg-success">
                                <i class="bi bi-arrow-up"></i> <?php echo e(abs($deposits_stats['trend'])); ?>% vs previous period
                            </span>
                        <?php elseif ($deposits_stats['trend'] < 0): ?>
                            <span class="badge bg-danger">
                                <i class="bi bi-arrow-down"></i> <?php echo e(abs($deposits_stats['trend'])); ?>% vs previous period
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">No change vs previous period</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Withdrawal Metrics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <p class="text-muted mb-1">Total Amount</p>
                        <h4 class="mb-3">$<?php echo e(number_format($withdrawals_stats['total_amount'] ?? 0, 2)); ?></h4>
                    </div>
                    <div class="col-6">
                        <p class="text-muted mb-1">Transaction Count</p>
                        <h4 class="mb-3"><?php echo e(number_format($withdrawals_stats['transaction_count'] ?? 0)); ?></h4>
                    </div>
                </div>
                
                <?php if (isset($withdrawals_stats['trend'])): ?>
                    <div class="trend-indicator">
                        <?php if ($withdrawals_stats['trend'] > 0): ?>
                            <span class="badge bg-success">
                                <i class="bi bi-arrow-up"></i> <?php echo e(abs($withdrawals_stats['trend'])); ?>% vs previous period
                            </span>
                        <?php elseif ($withdrawals_stats['trend'] < 0): ?>
                            <span class="badge bg-danger">
                                <i class="bi bi-arrow-down"></i> <?php echo e(abs($withdrawals_stats['trend'])); ?>% vs previous period
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">No change vs previous period</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Net Flow Section -->
<?php 
$deposits_total = $deposits_stats['total_amount'] ?? 0;
$withdrawals_total = $withdrawals_stats['total_amount'] ?? 0;
$net_flow = $deposits_total - $withdrawals_total;
?>
<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Net Flow Analysis</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="text-muted">Total Deposits</p>
                <h4 class="text-success">+$<?php echo e(number_format($deposits_total, 2)); ?></h4>
            </div>
            <div class="col-md-4">
                <p class="text-muted">Total Withdrawals</p>
                <h4 class="text-danger">-$<?php echo e(number_format($withdrawals_total, 2)); ?></h4>
            </div>
            <div class="col-md-4">
                <p class="text-muted">Net Flow</p>
                <h4 class="<?php echo $net_flow >= 0 ? 'text-success' : 'text-danger'; ?>">
                    <?php echo $net_flow >= 0 ? '+' : '-'; ?>$<?php echo e(number_format(abs($net_flow), 2)); ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- User Activity Section -->
<div class="row mb-4">
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-people-fill"></i> User Activity</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <p class="text-muted mb-1">Active Users</p>
                        <h4 class="mb-3"><?php echo e(number_format($users_stats['active_count'] ?? 0)); ?></h4>
                    </div>
                    <div class="col-6">
                        <p class="text-muted mb-1">Total Users</p>
                        <h4 class="mb-3"><?php echo e(number_format($users_stats['total_count'] ?? 0)); ?></h4>
                    </div>
                </div>
                
                <?php if (isset($users_stats['growth_rate'])): ?>
                    <div class="mt-2">
                        <p class="text-muted mb-1">Growth Rate</p>
                        <span class="badge bg-info">
                            <?php echo e(number_format($users_stats['growth_rate'], 2)); ?>%
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Platform Metrics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <p class="text-muted mb-1">Avg Transaction Velocity</p>
                        <h4 class="mb-3"><?php echo e(number_format($platform_metrics['avg_transaction_velocity'] ?? 0, 2)); ?></h4>
                    </div>
                    <div class="col-6">
                        <p class="text-muted mb-1">Platform Exposure</p>
                        <h4 class="<?php echo ($platform_metrics['platform_exposure'] ?? 0) >= 0 ? 'text-success mb-3' : 'text-danger mb-3'; ?>">
                            $<?php echo e(number_format(abs($platform_metrics['platform_exposure'] ?? 0), 0)); ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cryptocurrency Breakdown Section -->
<?php if (!empty($crypto_breakdown)): ?>
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="bi bi-currency-bitcoin"></i> Cryptocurrency Breakdown</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Cryptocurrency</th>
                            <th>Deposits</th>
                            <th>Withdrawals</th>
                            <th>Net Flow</th>
                            <th>Transaction Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($crypto_breakdown as $crypto): ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($crypto['symbol'] ?? 'Unknown'); ?></strong>
                                </td>
                                <td>$<?php echo e(number_format($crypto['deposits_amount'] ?? 0, 2)); ?></td>
                                <td>$<?php echo e(number_format($crypto['withdrawals_amount'] ?? 0, 2)); ?></td>
                                <td>
                                    <?php 
                                    $crypto_net = ($crypto['deposits_amount'] ?? 0) - ($crypto['withdrawals_amount'] ?? 0);
                                    ?>
                                    <span class="<?php echo $crypto_net >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $crypto_net >= 0 ? '+' : '-'; ?>$<?php echo e(number_format(abs($crypto_net), 2)); ?>
                                    </span>
                                </td>
                                <td><?php echo e(number_format(($crypto['transaction_count'] ?? 0), 0)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function updatePeriod() {
    const period = document.getElementById('periodSelect').value;
    if (period === 'custom-range') {
        // Show custom date fields
        const form = document.querySelector('form');
        const customFieldsHtml = `
            <div class="col-md-3">
                <label for="fromDate" class="form-label">From Date</label>
                <input type="date" id="fromDate" name="from_date" class="form-control">
            </div>
            <div class="col-md-3">
                <label for="toDate" class="form-label">To Date</label>
                <input type="date" id="toDate" name="to_date" class="form-control">
            </div>
        `;
        // This could be enhanced with AJAX to reload without page refresh
        form.submit();
    } else {
        // Submit form with selected period
        document.querySelector('form').submit();
    }
}
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
