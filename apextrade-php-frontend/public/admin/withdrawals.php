<?php
/**
 * Withdrawal Approval Queue Page
 * 
 * Task 3.1: Withdrawal Approval Queue
 * - Status tabs: Pending (default) | Approved | Rejected | All
 * - Main table columns: ID | User | Amount | Crypto | Network | Address | Date | Status
 * - Filters: Cryptocurrency dropdown, Date range picker
 * - Fetch pending: GET /api/v1/admin/withdrawals?status=pending&page=1
 * - View Details button → leads to withdrawal-detail.php
 * - Show badge in sidebar: Pending Withdrawals (count)
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'withdrawals';
$pageTitle = 'Withdrawals - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$status = $_GET['status'] ?? 'pending';
$cryptocurrency = $_GET['cryptocurrency'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'status' => $status ?: null,
    'cryptocurrency' => $cryptocurrency ?: null,
    'date_from' => $dateFrom ?: null,
    'date_to' => $dateTo ?: null,
    'page' => $page,
    'per_page' => 20
];

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Fetch withdrawals from API
$withdrawalsResponse = $api->getWithdrawals($apiFilters);
$withdrawals = $withdrawalsResponse['data'] ?? [];
$pagination = $withdrawalsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load withdrawals: ' . $api->getLastError());
}

// Get counts for sidebar badges
$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Withdrawal Approval Queue</h1>
</div>

<!-- Status Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'pending' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/withdrawals.php?status=pending'); ?>">
            <i class="bi bi-hourglass-split"></i> Pending
            <span class="badge bg-danger ms-1"><?php echo isset($pendingWithdrawals) && $status === 'pending' ? $pendingWithdrawalsCount : ''; ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'approved' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/withdrawals.php?status=approved'); ?>">
            <i class="bi bi-check-circle"></i> Approved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'rejected' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/withdrawals.php?status=rejected'); ?>">
            <i class="bi bi-x-circle"></i> Rejected
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === '' || ($status !== 'pending' && $status !== 'approved' && $status !== 'rejected') ? 'active' : ''; ?>" 
           href="<?php echo url('admin/withdrawals.php'); ?>">
            <i class="bi bi-list"></i> All
        </a>
    </li>
</ul>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="status" value="<?php echo e($status); ?>">
            
            <div class="col-md-4">
                <label for="cryptoSelect" class="form-label">Cryptocurrency</label>
                <select class="form-select" id="cryptoSelect" name="cryptocurrency">
                    <option value="">All Cryptocurrencies</option>
                    <option value="BTC" <?php echo $cryptocurrency === 'BTC' ? 'selected' : ''; ?>>Bitcoin (BTC)</option>
                    <option value="ETH" <?php echo $cryptocurrency === 'ETH' ? 'selected' : ''; ?>>Ethereum (ETH)</option>
                    <option value="USDT" <?php echo $cryptocurrency === 'USDT' ? 'selected' : ''; ?>>Tether (USDT)</option>
                    <option value="USDC" <?php echo $cryptocurrency === 'USDC' ? 'selected' : ''; ?>>USD Coin (USDC)</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="dateFromInput" class="form-label">From Date</label>
                <input type="date" class="form-control" id="dateFromInput" name="date_from" 
                       value="<?php echo e($dateFrom); ?>">
            </div>
            
            <div class="col-md-3">
                <label for="dateToInput" class="form-label">To Date</label>
                <input type="date" class="form-control" id="dateToInput" name="date_to" 
                       value="<?php echo e($dateTo); ?>">
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/withdrawals.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Withdrawals Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($withdrawals)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No withdrawals found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Amount</th>
                        <th>Crypto</th>
                        <th>Network</th>
                        <th>Destination Address</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr>
                            <td><code><?php echo e($withdrawal['id']); ?></code></td>
                            <td>
                                <strong><?php echo e($withdrawal['user']['first_name'] ?? $withdrawal['user']['email'] ?? 'N/A'); ?></strong>
                                <br><small class="text-muted">#<?php echo e($withdrawal['user_id']); ?></small>
                            </td>
                            <td><strong><?php echo e(number_format($withdrawal['amount'] ?? 0, 2)); ?></strong></td>
                            <td><code><?php echo e($withdrawal['cryptocurrency'] ?? 'N/A'); ?></code></td>
                            <td><?php echo e($withdrawal['network'] ?? 'N/A'); ?></td>
                            <td>
                                <code style="font-size: 0.8em;">
                                    <?php 
                                    $address = $withdrawal['destination_address'] ?? '';
                                    echo e(strlen($address) > 20 ? substr($address, 0, 20) . '...' : $address);
                                    ?>
                                </code>
                            </td>
                            <td><?php echo e(date('M d, Y H:i', strtotime($withdrawal['submitted_at'] ?? date('Y-m-d')))); ?></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $s = $withdrawal['status'] ?? 'pending';
                                        if ($s === 'approved') echo 'bg-success';
                                        elseif ($s === 'rejected') echo 'bg-danger';
                                        else echo 'bg-warning text-dark';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($withdrawal['status'] ?? 'pending')); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/withdrawal-detail.php?id=' . $withdrawal['id']); ?>" 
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
                    <a class="page-link" href="<?php echo url('admin/withdrawals.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/withdrawals.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/withdrawals.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/withdrawals.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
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
