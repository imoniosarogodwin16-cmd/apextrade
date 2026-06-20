<?php
/**
 * Copy Trading Positions Monitoring Page
 * 
 * Task 6.1: Copy Trading Positions Monitoring
 * - Display active copy trading positions across all users
 * - Filter by trader and follower (autocomplete search)
 * - Filter by status (active/paused/closed)
 * - Main table columns: ID | Trader Name | Follower Name | Copy Amount | Status | Start Date
 * - Fetch positions: GET /api/v1/admin/copy-trading/positions
 * - View Details button → leads to position detail page (future task 6.2)
 * 
 * Requirements: 10.1, 10.2, 10.3
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'copy-trading-positions';
$pageTitle = 'Copy Trading Positions - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$filters = [
    'trader_id' => $_GET['trader_id'] ?? '',
    'follower_id' => $_GET['follower_id'] ?? '',
    'status' => $_GET['status'] ?? 'active',
    'search' => $_GET['search'] ?? '',
    'page' => (int)($_GET['page'] ?? 1),
    'per_page' => 20
];

// Build API filter params (only include non-empty filters)
$apiFilters = array_filter([
    'trader_id' => $filters['trader_id'] ?: null,
    'follower_id' => $filters['follower_id'] ?: null,
    'status' => $filters['status'] ?: null,
    'search' => $filters['search'] ?: null,
    'page' => $filters['page'],
    'per_page' => $filters['per_page']
], fn($v) => $v !== null && $v !== '');

// Fetch copy trading positions from API
$positionsResponse = $api->getCopyTradingPositions($apiFilters);
$positions = $positionsResponse['data'] ?? [];
$pagination = $positionsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load copy trading positions: ' . $api->getLastError());
}

// Get counts for sidebar badges
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$pendingApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
$pendingApplicationsCount = $pendingApps['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Copy Trading Positions</h1>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 needs-validation" novalidate>
            <div class="col-md-3">
                <label for="traderIdInput" class="form-label">Trader</label>
                <input type="text" class="form-control" id="traderIdInput" name="trader_id" 
                       placeholder="Search trader name/ID" value="<?php echo e($filters['trader_id']); ?>"
                       data-type="trader">
                <small class="text-muted">Search by trader name or ID</small>
            </div>
            
            <div class="col-md-3">
                <label for="followerIdInput" class="form-label">Follower</label>
                <input type="text" class="form-control" id="followerIdInput" name="follower_id" 
                       placeholder="Search follower name/ID" value="<?php echo e($filters['follower_id']); ?>"
                       data-type="follower">
                <small class="text-muted">Search by follower name or ID</small>
            </div>
            
            <div class="col-md-3">
                <label for="statusSelect" class="form-label">Status</label>
                <select class="form-select" id="statusSelect" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="paused" <?php echo $filters['status'] === 'paused' ? 'selected' : ''; ?>>Paused</option>
                    <option value="closed" <?php echo $filters['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="searchInput" class="form-label">General Search</label>
                <input type="text" class="form-control" id="searchInput" name="search" 
                       placeholder="Search positions..." value="<?php echo e($filters['search']); ?>">
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/copy-trading-positions.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Active Filters Display -->
<?php if (array_filter([
    $filters['trader_id'],
    $filters['follower_id'],
    $filters['status'],
    $filters['search']
])): ?>
    <div class="mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php if ($filters['trader_id']): ?>
                <span class="badge bg-info">
                    Trader: <?php echo e($filters['trader_id']); ?>
                    <a href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($filters, ['trader_id' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['follower_id']): ?>
                <span class="badge bg-info">
                    Follower: <?php echo e($filters['follower_id']); ?>
                    <a href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($filters, ['follower_id' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['status']): ?>
                <span class="badge bg-info">
                    Status: <?php echo e(ucfirst($filters['status'])); ?>
                    <a href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($filters, ['status' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['search']): ?>
                <span class="badge bg-info">
                    Search: <?php echo e($filters['search']); ?>
                    <a href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($filters, ['search' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Copy Trading Positions Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($positions)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No copy trading positions found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Trader Name</th>
                        <th>Follower Name</th>
                        <th>Copy Amount</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $position): ?>
                        <tr>
                            <td><code><?php echo e($position['id']); ?></code></td>
                            <td>
                                <strong><?php echo e($position['trader']['first_name'] ?? $position['trader']['email'] ?? 'N/A'); ?> <?php echo e($position['trader']['last_name'] ?? ''); ?></strong>
                                <br><small class="text-muted">#<?php echo e($position['trader_id']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo e($position['follower']['first_name'] ?? $position['follower']['email'] ?? 'N/A'); ?> <?php echo e($position['follower']['last_name'] ?? ''); ?></strong>
                                <br><small class="text-muted">#<?php echo e($position['follower_id']); ?></small>
                            </td>
                            <td>
                                <strong>$<?php echo e(number_format($position['copy_amount'] ?? 0, 2)); ?></strong>
                                <?php if (!empty($position['copy_percentage'])): ?>
                                    <br><small class="text-muted"><?php echo e(number_format($position['copy_percentage'], 1)); ?>% of trader</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $s = $position['status'] ?? 'active';
                                        if ($s === 'active') echo 'bg-success';
                                        elseif ($s === 'paused') echo 'bg-warning text-dark';
                                        else echo 'bg-secondary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($position['status'] ?? 'active')); ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo e(date('M d, Y H:i', strtotime($position['created_at'] ?? date('Y-m-d')))); ?></small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?php echo url('admin/copy-trading-position-detail.php?id=' . $position['id']); ?>" 
                                       class="btn btn-outline-primary">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <?php if ($position['status'] === 'active'): ?>
                                        <button type="button" class="btn btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#forceCloseModal"
                                                data-position-id="<?php echo e($position['id']); ?>"
                                                data-trader-name="<?php echo e($position['trader']['first_name'] ?? $position['trader']['email']); ?>"
                                                data-follower-name="<?php echo e($position['follower']['first_name'] ?? $position['follower']['email']); ?>">
                                            <i class="bi bi-x"></i> Force Close
                                        </button>
                                    <?php endif; ?>
                                </div>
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
                    <a class="page-link" href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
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
                    <a class="page-link" href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($_GET, ['page' => $i]))); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/copy-trading-positions.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="text-center text-muted mt-2">
        Showing page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['last_page']; ?>
        (<?php echo $pagination['total']; ?> total positions)
    </div>
<?php endif; ?>

<!-- Force Close Position Modal -->
<div class="modal fade" id="forceCloseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Force Close Position</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="forceCloseForm" method="POST" action="<?php echo url('admin/api/copy-trading-actions.php'); ?>">
                <div class="modal-body">
                    <input type="hidden" name="action" value="force_close">
                    <input type="hidden" name="position_id" id="forceClosePositionId">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(Session::get('csrf_token')); ?>">
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Warning:</strong> This will force close the copy trading position for 
                        <span id="forceCloseTraderName"></span> → <span id="forceCloseFollowerName"></span>.
                        This action cannot be undone.
                    </div>
                    
                    <div class="mb-3">
                        <label for="forceCloseReason" class="form-label">Reason for Force Close <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="forceCloseReason" name="reason" rows="4" 
                                  placeholder="Enter mandatory reason for force closing this position..."
                                  required></textarea>
                        <small class="text-muted">This reason will be recorded in the audit log and shown to users.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x"></i> Force Close Position
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle force close modal
    const forceCloseModal = document.getElementById('forceCloseModal');
    if (forceCloseModal) {
        forceCloseModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('forceClosePositionId').value = button.dataset.positionId;
            document.getElementById('forceCloseTraderName').textContent = button.dataset.traderName;
            document.getElementById('forceCloseFollowerName').textContent = button.dataset.followerName;
            document.getElementById('forceCloseReason').value = '';
        });
    }
    
    // Handle form submission
    const forceCloseForm = document.getElementById('forceCloseForm');
    if (forceCloseForm) {
        forceCloseForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const reason = document.getElementById('forceCloseReason').value.trim();
            if (!reason) {
                showToast('Please enter a reason for force closing this position.', 'warning');
                return;
            }
            
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Position force closed successfully.', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error: ' + (data.message || 'Failed to force close position'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while force closing the position.', 'danger');
            });
        });
    }
});
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
