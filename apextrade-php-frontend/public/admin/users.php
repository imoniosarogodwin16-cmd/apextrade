<?php
/**
 * User Management Page with Advanced Filtering
 * 
 * Task 1.1: Advanced User Filtering
 * - Status dropdown (active/suspended/banned)
 * - Balance range inputs (min/max)
 * - Signup date range pickers (from/to)
 * - Display active filters as badges
 * - Add clear filters button
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'users';
$pageTitle = 'Users - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$filters = [
    'status' => $_GET['status'] ?? '',
    'balance_min' => $_GET['balance_min'] ?? '',
    'balance_max' => $_GET['balance_max'] ?? '',
    'signup_from' => $_GET['signup_from'] ?? '',
    'signup_to' => $_GET['signup_to'] ?? '',
    'search' => $_GET['search'] ?? '',
    'page' => (int)($_GET['page'] ?? 1),
    'per_page' => 20
];

// Build API filter params (only include non-empty filters)
$apiFilters = array_filter([
    'status' => $filters['status'] ?: null,
    'balance_min' => $filters['balance_min'] ? (float)$filters['balance_min'] : null,
    'balance_max' => $filters['balance_max'] ? (float)$filters['balance_max'] : null,
    'signup_from' => $filters['signup_from'] ?: null,
    'signup_to' => $filters['signup_to'] ?: null,
    'search' => $filters['search'] ?: null,
    'page' => $filters['page'],
    'per_page' => $filters['per_page']
], fn($v) => $v !== null && $v !== '');

// Fetch users from API
$usersResponse = $api->getUsers($apiFilters);
$users = $usersResponse['data'] ?? [];
$pagination = $usersResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load users: ' . $api->getLastError());
}

// Get counts for sidebar badges
$deposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingDepositsCount = $deposits['meta']['total'] ?? 0;
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>User Management</h1>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 needs-validation" novalidate>
            <div class="col-md-3">
                <label for="searchInput" class="form-label">Search</label>
                <input type="text" class="form-control" id="searchInput" name="search" 
                       placeholder="Name, email, username" value="<?php echo e($filters['search']); ?>">
            </div>
            
            <div class="col-md-3">
                <label for="statusSelect" class="form-label">Status</label>
                <select class="form-select" id="statusSelect" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="suspended" <?php echo $filters['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    <option value="banned" <?php echo $filters['status'] === 'banned' ? 'selected' : ''; ?>>Banned</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="balanceMinInput" class="form-label">Min Balance</label>
                <input type="number" class="form-control" id="balanceMinInput" name="balance_min" 
                       placeholder="0" step="0.01" value="<?php echo e($filters['balance_min']); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="balanceMaxInput" class="form-label">Max Balance</label>
                <input type="number" class="form-control" id="balanceMaxInput" name="balance_max" 
                       placeholder="999999" step="0.01" value="<?php echo e($filters['balance_max']); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="signupFromInput" class="form-label">Signup From</label>
                <input type="date" class="form-control" id="signupFromInput" name="signup_from" 
                       value="<?php echo e($filters['signup_from']); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="signupToInput" class="form-label">Signup To</label>
                <input type="date" class="form-control" id="signupToInput" name="signup_to" 
                       value="<?php echo e($filters['signup_to']); ?>">
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Active Filters Display -->
<?php if (array_filter([
    $filters['status'],
    $filters['balance_min'],
    $filters['balance_max'],
    $filters['signup_from'],
    $filters['signup_to'],
    $filters['search']
])): ?>
    <div class="mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php if ($filters['search']): ?>
                <span class="badge bg-info">
                    Search: <?php echo e($filters['search']); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['search' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['status']): ?>
                <span class="badge bg-info">
                    Status: <?php echo e(ucfirst($filters['status'])); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['status' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['balance_min']): ?>
                <span class="badge bg-info">
                    Min Balance: $<?php echo e(number_format($filters['balance_min'], 2)); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['balance_min' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['balance_max']): ?>
                <span class="badge bg-info">
                    Max Balance: $<?php echo e(number_format($filters['balance_max'], 2)); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['balance_max' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['signup_from']): ?>
                <span class="badge bg-info">
                    From: <?php echo e(date('M d, Y', strtotime($filters['signup_from']))); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['signup_from' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['signup_to']): ?>
                <span class="badge bg-info">
                    To: <?php echo e(date('M d, Y', strtotime($filters['signup_to']))); ?>
                    <a href="<?php echo url('admin/users.php?' . http_build_query(array_merge($filters, ['signup_to' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Users Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($users)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No users found matching the current filters.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Balance</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo e($user['id']); ?></td>
                            <td>
                                <strong><?php echo e($user['first_name'] ?? 'N/A'); ?> <?php echo e($user['last_name'] ?? ''); ?></strong>
                            </td>
                            <td>
                                <small><?php echo e($user['email']); ?></small>
                            </td>
                            <td>
                                <code><?php echo e($user['username'] ?? 'N/A'); ?></code>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        if ($user['status'] === 'banned') echo 'bg-danger';
                                        elseif ($user['status'] === 'suspended') echo 'bg-warning text-dark';
                                        else echo 'bg-success';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($user['status'] ?? 'active')); ?>
                                </span>
                            </td>
                            <td>$<?php echo e(number_format($user['balance'] ?? 0, 2)); ?></td>
                            <td>
                                <small><?php echo e(date('M d, Y', strtotime($user['created_at'] ?? date('Y-m-d')))); ?></small>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/user-detail.php?id=' . $user['id']); ?>" 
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
                    <a class="page-link" href="<?php echo url('admin/users.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/users.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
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
                    <a class="page-link" href="<?php echo url('admin/users.php?' . http_build_query(array_merge($_GET, ['page' => $i]))); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/users.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/users.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="text-center text-muted mt-2">
        Showing page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['last_page']; ?>
        (<?php echo $pagination['total']; ?> total users)
    </div>
<?php endif; ?>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
