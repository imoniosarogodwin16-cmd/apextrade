<?php
/**
 * Support Tickets Inbox Page
 * 
 * Task 11.1: Create support tickets inbox page
 * - Display support tickets in table: ID, User Name, Subject, Category, Priority, Status, Last Updated
 * - Status filter tabs: open/pending/resolved/closed
 * - Category filter dropdown
 * - Display unread ticket count badge in sidebar navigation
 * - Highlight unread tickets with bold font or background color
 * - Fetch support tickets via API endpoint /admin/support-tickets
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'tickets';
$pageTitle = 'Support Tickets - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$status = $_GET['status'] ?? 'open';
$category = $_GET['category'] ?? '';
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'status' => $status ?: null,
    'category' => $category ?: null,
    'page' => $page,
    'per_page' => 20
];

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Fetch support tickets from API
$ticketsResponse = $api->getSupportTickets($apiFilters);
$tickets = $ticketsResponse['data'] ?? [];
$pagination = $ticketsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load support tickets: ' . $api->getLastError());
}

// Get counts for sidebar badges
$unreadTickets = $api->getSupportTickets(['status' => 'unread', 'per_page' => 1]);
$unreadTicketsCount = $unreadTickets['meta']['total'] ?? 0;

// Get other sidebar counts
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Common ticket categories
$categories = [
    'general' => 'General Inquiry',
    'account' => 'Account Issues',
    'trading' => 'Trading Help',
    'deposit' => 'Deposit Issues',
    'withdrawal' => 'Withdrawal Issues',
    'kyc' => 'KYC Verification',
    'technical' => 'Technical Support',
    'security' => 'Security Concerns',
    'other' => 'Other'
];

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Support Tickets Inbox</h1>
    <div class="badge bg-info text-dark" style="font-size: 1rem;">
        <i class="bi bi-envelope"></i> <?php echo (int)$unreadTicketsCount; ?> Unread
    </div>
</div>

<!-- Status Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'open' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/support-tickets.php?status=open'); ?>">
            <i class="bi bi-envelope-open"></i> Open
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'pending' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/support-tickets.php?status=pending'); ?>">
            <i class="bi bi-hourglass-split"></i> Pending
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'resolved' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/support-tickets.php?status=resolved'); ?>">
            <i class="bi bi-check-circle"></i> Resolved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'closed' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/support-tickets.php?status=closed'); ?>">
            <i class="bi bi-x-circle"></i> Closed
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === '' || ($status !== 'open' && $status !== 'pending' && $status !== 'resolved' && $status !== 'closed') ? 'active' : ''; ?>" 
           href="<?php echo url('admin/support-tickets.php'); ?>">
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
            
            <div class="col-md-6">
                <label for="categorySelect" class="form-label">Category</label>
                <select class="form-select" id="categorySelect" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?php echo e($key); ?>" <?php echo $category === $key ? 'selected' : ''; ?>>
                            <?php echo e($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/support-tickets.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Support Tickets Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($tickets)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No support tickets found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr class="<?php echo !($ticket['is_read'] ?? true) ? 'table-active' : ''; ?>" 
                            style="<?php echo !($ticket['is_read'] ?? true) ? 'font-weight: bold; background-color: #e8f4f8;' : ''; ?>">
                            <td>
                                <code><?php echo e($ticket['id']); ?></code>
                                <?php if (!($ticket['is_read'] ?? true)): ?>
                                    <span class="badge bg-info ms-1">NEW</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($ticket['user']['first_name'] ?? $ticket['user']['email'] ?? 'N/A'); ?></strong>
                                <br><small class="text-muted">#<?php echo e($ticket['user_id']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo e($ticket['subject'] ?? 'N/A'); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo e(ucfirst($ticket['category'] ?? 'other')); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $p = $ticket['priority'] ?? 'low';
                                        if ($p === 'urgent') echo 'bg-danger';
                                        elseif ($p === 'high') echo 'bg-warning text-dark';
                                        elseif ($p === 'medium') echo 'bg-info';
                                        else echo 'bg-secondary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($p)); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $s = $ticket['status'] ?? 'open';
                                        if ($s === 'closed') echo 'bg-success';
                                        elseif ($s === 'resolved') echo 'bg-info';
                                        elseif ($s === 'pending') echo 'bg-warning text-dark';
                                        else echo 'bg-primary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($s)); ?>
                                </span>
                            </td>
                            <td><?php echo e(date('M d, Y H:i', strtotime($ticket['updated_at'] ?? $ticket['created_at'] ?? date('Y-m-d')))); ?></td>
                            <td>
                                <a href="<?php echo url('admin/support-ticket-detail.php?id=' . $ticket['id']); ?>" 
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
                    <a class="page-link" href="<?php echo url('admin/support-tickets.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/support-tickets.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/support-tickets.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/support-tickets.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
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
