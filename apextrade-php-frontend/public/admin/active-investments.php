<?php
/**
 * Active Investments Monitoring Page
 * 
 * Task 8.1: Create active investments monitoring page (active-investments.php)
 * - Display active investments with filtering
 * - Show investment statistics
 * - Allow filtering by package, user, and status
 * - Display payout schedule and next payout date
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'investments';
$pageTitle = 'Active Investments - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$filters = [
    'status' => $_GET['status'] ?? 'active',
    'package_id' => $_GET['package_id'] ?? '',
    'user_id' => $_GET['user_id'] ?? '',
    'page' => (int)($_GET['page'] ?? 1),
    'per_page' => 20
];

// Build API filter params (only include non-empty filters)
$apiFilters = array_filter([
    'status' => $filters['status'] ?: null,
    'package_id' => $filters['package_id'] ? (int)$filters['package_id'] : null,
    'user_id' => $filters['user_id'] ? (int)$filters['user_id'] : null,
    'page' => $filters['page'],
    'per_page' => $filters['per_page']
], fn($v) => $v !== null && $v !== '');

// Fetch investments from API
$investmentsResponse = $api->getInvestments($apiFilters);
$investments = $investmentsResponse['data'] ?? [];
$pagination = $investmentsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load investments: ' . $api->getLastError());
}

// Fetch investment packages for filter dropdown
$packagesResponse = $api->getInvestmentPackages(['per_page' => 100]);
$packages = $packagesResponse['data'] ?? [];

// Calculate statistics
$stats = [
    'total_invested' => 0,
    'total_paid_out' => 0,
    'active_count' => 0
];

foreach ($investments as $investment) {
    if ($investment['status'] === 'active') {
        $stats['total_invested'] += (float)($investment['amount'] ?? 0);
        $stats['total_paid_out'] += (float)($investment['total_paid_out'] ?? 0);
        $stats['active_count']++;
    }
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
    <h1>Active Investments</h1>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-muted mb-2">Total Invested</h6>
                        <h3 class="mb-0">$<?php echo e(number_format($stats['total_invested'], 2)); ?></h3>
                    </div>
                    <div class="fs-1 text-primary opacity-50">
                        <i class="bi bi-piggy-bank"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-muted mb-2">Total Paid Out</h6>
                        <h3 class="mb-0">$<?php echo e(number_format($stats['total_paid_out'], 2)); ?></h3>
                    </div>
                    <div class="fs-1 text-success opacity-50">
                        <i class="bi bi-arrow-up-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-muted mb-2">Active Investments</h6>
                        <h3 class="mb-0"><?php echo e($stats['active_count']); ?></h3>
                    </div>
                    <div class="fs-1 text-info opacity-50">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 needs-validation" novalidate>
            <div class="col-md-3">
                <label for="statusSelect" class="form-label">Status</label>
                <select class="form-select" id="statusSelect" name="status">
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="completed" <?php echo $filters['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $filters['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="" <?php echo $filters['status'] === '' ? 'selected' : ''; ?>>All Status</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="packageSelect" class="form-label">Investment Package</label>
                <select class="form-select" id="packageSelect" name="package_id">
                    <option value="">All Packages</option>
                    <?php foreach ($packages as $package): ?>
                        <option value="<?php echo e($package['id']); ?>" 
                                <?php echo $filters['package_id'] == $package['id'] ? 'selected' : ''; ?>>
                            <?php echo e($package['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="userIdInput" class="form-label">User ID</label>
                <input type="number" class="form-control" id="userIdInput" name="user_id" 
                       placeholder="Enter user ID" value="<?php echo e($filters['user_id']); ?>">
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/active-investments.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Active Filters Display -->
<?php if (array_filter([
    $filters['status'] !== 'active' ? $filters['status'] : '',
    $filters['package_id'],
    $filters['user_id']
])): ?>
    <div class="mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php if ($filters['status'] !== 'active' && $filters['status'] !== ''): ?>
                <span class="badge bg-info">
                    Status: <?php echo e(ucfirst($filters['status'])); ?>
                    <a href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($filters, ['status' => 'active']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['package_id']): ?>
                <span class="badge bg-info">
                    Package: <?php 
                    $selectedPackage = array_filter($packages, fn($p) => $p['id'] == $filters['package_id']);
                    echo e(isset(array_values($selectedPackage)[0]) ? array_values($selectedPackage)[0]['name'] : $filters['package_id']);
                    ?>
                    <a href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($filters, ['package_id' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['user_id']): ?>
                <span class="badge bg-info">
                    User ID: <?php echo e($filters['user_id']); ?>
                    <a href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($filters, ['user_id' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Investments Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($investments)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No investments found matching the current filters.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Next Payout</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($investments as $investment): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($investment['id']); ?></strong>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/user-detail.php?id=' . $investment['user_id']); ?>" 
                                   class="text-decoration-none">
                                    <?php echo e($investment['user']['first_name'] ?? ''); ?> <?php echo e($investment['user']['last_name'] ?? ''); ?>
                                    <br>
                                    <small class="text-muted"><?php echo e($investment['user']['email'] ?? ''); ?></small>
                                </a>
                            </td>
                            <td>
                                <?php echo e($investment['package']['name'] ?? 'N/A'); ?>
                            </td>
                            <td>
                                <strong>$<?php echo e(number_format($investment['amount'] ?? 0, 2)); ?></strong>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        if ($investment['status'] === 'cancelled') echo 'bg-danger';
                                        elseif ($investment['status'] === 'completed') echo 'bg-secondary';
                                        else echo 'bg-success';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($investment['status'] ?? 'active')); ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo e(date('M d, Y', strtotime($investment['start_date'] ?? date('Y-m-d')))); ?></small>
                            </td>
                            <td>
                                <small><?php echo e(date('M d, Y', strtotime($investment['end_date'] ?? date('Y-m-d')))); ?></small>
                            </td>
                            <td>
                                <?php 
                                $nextPayoutDate = $investment['next_payout_date'] ?? null;
                                if ($nextPayoutDate):
                                ?>
                                    <small><?php echo e(date('M d, Y', strtotime($nextPayoutDate))); ?></small>
                                    <br>
                                    <span class="badge bg-light text-dark">
                                        $<?php echo e(number_format($investment['next_payout_amount'] ?? 0, 2)); ?>
                                    </span>
                                <?php else: ?>
                                    <small class="text-muted">N/A</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/investment-detail.php?id=' . $investment['id']); ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Pagination -->
<?php if (isset($pagination['last_page']) && $pagination['last_page'] > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($pagination['current_page'] > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <?php
            $start = max(1, $pagination['current_page'] - 2);
            $end = min($pagination['last_page'], $pagination['current_page'] + 2);
            
            for ($i = $start; $i <= $end; $i++):
            ?>
                <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($_GET, ['page' => $i]))); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/active-investments.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="text-center text-muted mt-2">
        Showing page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['last_page']; ?>
        (<?php echo $pagination['total']; ?> total investments)
    </div>
<?php endif; ?>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
