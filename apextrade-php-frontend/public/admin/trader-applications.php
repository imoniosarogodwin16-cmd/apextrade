<?php
/**
 * Trader Applications Management Page
 * 
 * Task 5.1: Trader Applications Management
 * - Status tabs: Pending (default) | Approved | Rejected | All
 * - Main table columns: ID | User Name | Trading History | Performance Stats | Submitted Date | Status
 * - Fetch pending: GET /api/v1/admin/trader-applications?status=pending&page=1
 * - View Details button → leads to trader-application-detail.php
 * - Show badge in sidebar: Pending Trader Applications (count)
 * 
 * Requirements: 9.1, 9.7
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'trader-applications';
$pageTitle = 'Trader Applications - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$status = $_GET['status'] ?? 'pending';
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'status' => $status ?: null,
    'page' => $page,
    'per_page' => 20
];

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Fetch trader applications from API
$applicationsResponse = $api->getTraderApplications($apiFilters);
$applications = $applicationsResponse['data'] ?? [];
$pagination = $applicationsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load trader applications: ' . $api->getLastError());
}

// Get counts for sidebar badges
$pendingApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
$pendingApplicationsCount = $pendingApps['meta']['total'] ?? 0;

// Get other pending counts for sidebar
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Trader Applications</h1>
</div>

<!-- Status Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'pending' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/trader-applications.php?status=pending'); ?>">
            <i class="bi bi-hourglass-split"></i> Pending
            <span class="badge bg-danger ms-1"><?php echo $pendingApplicationsCount; ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'approved' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/trader-applications.php?status=approved'); ?>">
            <i class="bi bi-check-circle"></i> Approved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'rejected' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/trader-applications.php?status=rejected'); ?>">
            <i class="bi bi-x-circle"></i> Rejected
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === '' || ($status !== 'pending' && $status !== 'approved' && $status !== 'rejected') ? 'active' : ''; ?>" 
           href="<?php echo url('admin/trader-applications.php'); ?>">
            <i class="bi bi-list"></i> All
        </a>
    </li>
</ul>

<!-- Trader Applications Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($applications)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No trader applications found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User Name</th>
                        <th>Trading History</th>
                        <th>Performance Stats</th>
                        <th>Submitted Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td><code><?php echo e($app['id']); ?></code></td>
                            <td>
                                <strong><?php echo e($app['user']['first_name'] ?? $app['user']['email'] ?? 'N/A'); ?> <?php echo e($app['user']['last_name'] ?? ''); ?></strong>
                                <br><small class="text-muted">#<?php echo e($app['user_id']); ?></small>
                            </td>
                            <td>
                                <?php 
                                $tradingHistory = $app['trading_history'] ?? [];
                                if (is_array($tradingHistory)):
                                ?>
                                    <small>
                                        <?php if (!empty($tradingHistory['total_trades'])): ?>
                                            <span class="badge bg-info">Trades: <?php echo (int)$tradingHistory['total_trades']; ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($tradingHistory['win_rate'])): ?>
                                            <span class="badge bg-primary">Win Rate: <?php echo e(number_format($tradingHistory['win_rate'], 1)); ?>%</span>
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $perfStats = $app['performance_stats'] ?? [];
                                if (is_array($perfStats)):
                                ?>
                                    <small>
                                        <?php if (isset($perfStats['avg_profit_per_trade'])): ?>
                                            <span class="badge 
                                                <?php echo ($perfStats['avg_profit_per_trade'] ?? 0) >= 0 ? 'bg-success' : 'bg-danger'; ?>
                                            ">
                                                Avg Profit: <?php echo e(number_format($perfStats['avg_profit_per_trade'], 2)); ?>%
                                            </span>
                                        <?php endif; ?>
                                        <?php if (isset($perfStats['total_profit'])): ?>
                                            <span class="badge 
                                                <?php echo ($perfStats['total_profit'] ?? 0) >= 0 ? 'bg-success' : 'bg-danger'; ?>
                                            ">
                                                Total: $<?php echo e(number_format($perfStats['total_profit'], 2)); ?>
                                            </span>
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e(date('M d, Y H:i', strtotime($app['submitted_at'] ?? date('Y-m-d')))); ?></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $s = $app['status'] ?? 'pending';
                                        if ($s === 'approved') echo 'bg-success';
                                        elseif ($s === 'rejected') echo 'bg-danger';
                                        else echo 'bg-warning text-dark';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($app['status'] ?? 'pending')); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/trader-application-detail.php?id=' . $app['id']); ?>" 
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
                    <a class="page-link" href="<?php echo url('admin/trader-applications.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/trader-applications.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/trader-applications.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/trader-applications.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
