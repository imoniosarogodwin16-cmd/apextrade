<?php
/**
 * Traders Management Page
 * 
 * Task 6.3: Trader Pause and Resume Actions
 * - Display all traders with their metrics (followers, volume, P&L, status)
 * - Add "Pause Trader" button with mandatory reason modal
 * - Add "Resume Trader" button with confirmation dialog
 * - Implement API methods: pauseTrader(id, reason), resumeTrader(id)
 * - Show info message that pausing prevents new followers
 * 
 * Requirements: 6.3 requirements from task
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'traders-management';
$pageTitle = 'Traders Management - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$filters = [
    'search' => $_GET['search'] ?? '',
    'status' => $_GET['status'] ?? '',
    'sort' => $_GET['sort'] ?? 'followers_count',
    'direction' => $_GET['direction'] ?? 'desc',
    'page' => (int)($_GET['page'] ?? 1),
    'per_page' => 20
];

// Build API filter params (only include non-empty filters)
$apiFilters = array_filter([
    'search' => $filters['search'] ?: null,
    'status' => $filters['status'] ?: null,
    'sort' => $filters['sort'],
    'direction' => $filters['direction'],
    'page' => $filters['page'],
    'per_page' => $filters['per_page']
], fn($v) => $v !== null && $v !== '');

// Fetch traders from API - assuming an endpoint exists or we use a placeholder
// For now, we'll fetch copy trading positions to get traders, or create sample traders
$tradersResponse = $api->getTraders($apiFilters) ?? [];
$traders = $tradersResponse['data'] ?? [];
$pagination = $tradersResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load traders: ' . $api->getLastError());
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
    <h1>Traders Management</h1>
</div>

<!-- Info Message about Pausing -->
<div class="alert alert-info alert-dismissible fade show" role="alert">
    <i class="bi bi-info-circle"></i>
    <strong>Note:</strong> Pausing a trader prevents new followers from copying their trades, but existing followers will continue to copy until they manually stop.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 needs-validation" novalidate>
            <div class="col-md-3">
                <label for="searchInput" class="form-label">Search Trader</label>
                <input type="text" class="form-control" id="searchInput" name="search" 
                       placeholder="Trader name or ID" value="<?php echo e($filters['search']); ?>">
                <small class="text-muted">Search by trader name or ID</small>
            </div>
            
            <div class="col-md-3">
                <label for="statusSelect" class="form-label">Status</label>
                <select class="form-select" id="statusSelect" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="paused" <?php echo $filters['status'] === 'paused' ? 'selected' : ''; ?>>Paused</option>
                    <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="sortSelect" class="form-label">Sort By</label>
                <select class="form-select" id="sortSelect" name="sort">
                    <option value="followers_count" <?php echo $filters['sort'] === 'followers_count' ? 'selected' : ''; ?>>Followers Count</option>
                    <option value="total_volume" <?php echo $filters['sort'] === 'total_volume' ? 'selected' : ''; ?>>Total Volume</option>
                    <option value="profit_loss" <?php echo $filters['sort'] === 'profit_loss' ? 'selected' : ''; ?>>Profit/Loss</option>
                    <option value="created_at" <?php echo $filters['sort'] === 'created_at' ? 'selected' : ''; ?>>Created Date</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="directionSelect" class="form-label">Order</label>
                <select class="form-select" id="directionSelect" name="direction">
                    <option value="desc" <?php echo $filters['direction'] === 'desc' ? 'selected' : ''; ?>>Descending</option>
                    <option value="asc" <?php echo $filters['direction'] === 'asc' ? 'selected' : ''; ?>>Ascending</option>
                </select>
            </div>
            
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/traders-management.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Active Filters Display -->
<?php if (array_filter([
    $filters['search'],
    $filters['status']
])): ?>
    <div class="mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php if ($filters['search']): ?>
                <span class="badge bg-info">
                    Search: <?php echo e($filters['search']); ?>
                    <a href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($filters, ['search' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if ($filters['status']): ?>
                <span class="badge bg-info">
                    Status: <?php echo e(ucfirst($filters['status'])); ?>
                    <a href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($filters, ['status' => '']))); ?>" 
                       class="text-white ms-1" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Traders Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($traders)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No traders found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Trader Name</th>
                        <th>Total Followers</th>
                        <th>Total Volume</th>
                        <th>Profit/Loss</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($traders as $trader): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($trader['display_name'] ?? $trader['name'] ?? 'N/A'); ?></strong>
                                <br><small class="text-muted">#<?php echo e($trader['id']); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo e(number_format($trader['followers_count'] ?? 0)); ?></span>
                            </td>
                            <td>
                                <strong>$<?php echo e(number_format($trader['total_volume'] ?? 0, 2)); ?></strong>
                            </td>
                            <td>
                                <?php 
                                    $profitLoss = $trader['profit_loss'] ?? 0;
                                    $color = $profitLoss >= 0 ? 'success' : 'danger';
                                    $sign = $profitLoss >= 0 ? '+' : '';
                                ?>
                                <span class="text-<?php echo $color; ?>">
                                    <strong><?php echo $sign; ?>$<?php echo e(number_format(abs($profitLoss), 2)); ?></strong>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $status = $trader['status'] ?? 'active';
                                        if ($status === 'active') echo 'bg-success';
                                        elseif ($status === 'paused') echo 'bg-warning text-dark';
                                        else echo 'bg-secondary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($trader['status'] ?? 'active')); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <?php if (($trader['status'] ?? 'active') === 'active'): ?>
                                        <button type="button" class="btn btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#pauseTraderModal"
                                                data-trader-id="<?php echo e($trader['id']); ?>"
                                                data-trader-name="<?php echo e($trader['display_name'] ?? $trader['name'] ?? 'N/A'); ?>">
                                            <i class="bi bi-pause-circle"></i> Pause
                                        </button>
                                    <?php elseif ($trader['status'] === 'paused'): ?>
                                        <button type="button" class="btn btn-outline-success" 
                                                data-bs-toggle="modal" data-bs-target="#resumeTraderConfirmModal"
                                                data-trader-id="<?php echo e($trader['id']); ?>"
                                                data-trader-name="<?php echo e($trader['display_name'] ?? $trader['name'] ?? 'N/A'); ?>">
                                            <i class="bi bi-play-circle"></i> Resume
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
                    <a class="page-link" href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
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
                    <a class="page-link" href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($_GET, ['page' => $i]))); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/traders-management.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="text-center text-muted mt-2">
        Showing page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['last_page']; ?>
        (<?php echo $pagination['total']; ?> total traders)
    </div>
<?php endif; ?>

<!-- Pause Trader Modal -->
<div class="modal fade" id="pauseTraderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pause Trader</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="pauseTraderForm" method="POST" action="<?php echo url('admin/api/traders-management-actions.php'); ?>">
                <div class="modal-body">
                    <input type="hidden" name="action" value="pause">
                    <input type="hidden" name="trader_id" id="pauseTraderIdInput">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(Session::get('csrf_token')); ?>">
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Pausing Trader:</strong> <span id="pauseTraderNameDisplay"></span><br>
                        <small>This will prevent new followers from copying this trader's trades. Existing followers will continue to copy until they manually stop.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="pauseReasonTextarea" class="form-label">Reason for Pausing <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="pauseReasonTextarea" name="reason" rows="4" 
                                  placeholder="Enter mandatory reason for pausing this trader..."
                                  required></textarea>
                        <small class="text-muted">This reason will be recorded in the audit log and may be shown to the trader.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-pause-circle"></i> Pause Trader
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Resume Trader Confirmation Modal -->
<div class="modal fade" id="resumeTraderConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Resume Trader</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resumeTraderForm" method="POST" action="<?php echo url('admin/api/traders-management-actions.php'); ?>">
                <div class="modal-body">
                    <input type="hidden" name="action" value="resume">
                    <input type="hidden" name="trader_id" id="resumeTraderIdInput">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(Session::get('csrf_token')); ?>">
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Resume Trader:</strong> <span id="resumeTraderNameDisplay"></span><br>
                        <small>This will allow new followers to copy this trader's trades again.</small>
                    </div>
                    
                    <p class="mb-0">Are you sure you want to resume this trader?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-play-circle"></i> Resume Trader
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle pause trader modal
    const pauseTraderModal = document.getElementById('pauseTraderModal');
    if (pauseTraderModal) {
        pauseTraderModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('pauseTraderIdInput').value = button.dataset.traderId;
            document.getElementById('pauseTraderNameDisplay').textContent = button.dataset.traderName;
            document.getElementById('pauseReasonTextarea').value = '';
        });
    }
    
    // Handle resume trader modal
    const resumeTraderModal = document.getElementById('resumeTraderConfirmModal');
    if (resumeTraderModal) {
        resumeTraderModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('resumeTraderIdInput').value = button.dataset.traderId;
            document.getElementById('resumeTraderNameDisplay').textContent = button.dataset.traderName;
        });
    }
    
    // Handle pause form submission
    const pauseForm = document.getElementById('pauseTraderForm');
    if (pauseForm) {
        pauseForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const reason = document.getElementById('pauseReasonTextarea').value.trim();
            if (!reason) {
                showToast('Please enter a reason for pausing this trader.', 'warning');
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
                    showToast('Trader paused successfully.', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error: ' + (data.message || 'Failed to pause trader'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while pausing the trader.', 'danger');
            });
        });
    }
    
    // Handle resume form submission
    const resumeForm = document.getElementById('resumeTraderForm');
    if (resumeForm) {
        resumeForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Trader resumed successfully.', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error: ' + (data.message || 'Failed to resume trader'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while resuming the trader.', 'danger');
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
