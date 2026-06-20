<?php
/**
 * Audit Log Viewer Page
 * 
 * Task 12.1: Create audit log viewer page (audit-log.php)
 * - Fetch audit log entries via API endpoint /admin/audit-log with pagination
 * - Display entries in table: Timestamp, Admin Name, Action Type, Description, Target, IP Address
 * - Use color coding for action types (approval=green, rejection=red, modification=blue, deletion=orange)
 * - Display pagination controls at bottom
 * _Requirements: 16.1, 16.2_
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'audit-log';
$pageTitle = 'Audit Log - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$adminId = $_GET['admin_id'] ?? '';
$actionType = $_GET['action_type'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$export = (bool)($_GET['export'] ?? false);

// Fetch list of admin users for dropdown (using getUsers with is_admin filter if available)
// For now, we'll use a simple approach - fetching users and filtering
$adminList = [];
$adminUsersResponse = $api->getUsers(['is_admin' => true, 'per_page' => 100]);
if ($adminUsersResponse && isset($adminUsersResponse['data'])) {
    $adminList = $adminUsersResponse['data'];
}

// Build a map of admin ID to display name for filter badges
$adminNameMap = [];
foreach ($adminList as $admin) {
    $displayName = trim(($admin['first_name'] ?? '') . ' ' . ($admin['last_name'] ?? ''));
    $adminNameMap[$admin['id']] = !empty($displayName) ? $displayName : ($admin['email'] ?? 'Admin #' . $admin['id']);
}

// Build API filter params
$apiFilters = [
    'admin_id' => $adminId ?: null,
    'action_type' => $actionType ?: null,
    'date_from' => $dateFrom ?: null,
    'date_to' => $dateTo ?: null,
    'search' => $search ?: null,
];

// Don't include page/per_page for export
if (!$export) {
    $apiFilters['page'] = $page;
    $apiFilters['per_page'] = 20;
}

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Handle CSV export
if ($export) {
    $csvContent = $api->exportAuditLog($apiFilters);
    if ($csvContent) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit-log-' . date('Y-m-d-His') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $csvContent;
        exit;
    } else {
        Session::set('error', 'Failed to export audit log: ' . $api->getLastError());
        header('Location: ' . url('admin/audit-log.php?' . http_build_query($_GET)));
        exit;
    }
}

// Fetch audit log from API
$auditLogResponse = $api->getAuditLog($apiFilters);
$entries = $auditLogResponse['data'] ?? [];
$pagination = $auditLogResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load audit log: ' . $api->getLastError());
}

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Audit Log</h1>
    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#exportModal" title="Export to CSV">
        <i class="bi bi-download"></i> Export CSV
    </button>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="adminSelect" class="form-label">Admin User</label>
                <select class="form-select" id="adminSelect" name="admin_id">
                    <option value="">All Admins</option>
                    <?php foreach ($adminList as $admin): ?>
                        <option value="<?php echo e($admin['id']); ?>" <?php echo $adminId == $admin['id'] ? 'selected' : ''; ?>>
                            <?php echo e($admin['first_name'] . ' ' . $admin['last_name'] ?? $admin['email']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="actionTypeSelect" class="form-label">Action Type</label>
                <select class="form-select" id="actionTypeSelect" name="action_type">
                    <option value="">All Actions</option>
                    <option value="approval" <?php echo $actionType === 'approval' ? 'selected' : ''; ?>>Approval</option>
                    <option value="rejection" <?php echo $actionType === 'rejection' ? 'selected' : ''; ?>>Rejection</option>
                    <option value="modification" <?php echo $actionType === 'modification' ? 'selected' : ''; ?>>Modification</option>
                    <option value="deletion" <?php echo $actionType === 'deletion' ? 'selected' : ''; ?>>Deletion</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="dateFromInput" class="form-label">From Date</label>
                <input type="date" class="form-control" id="dateFromInput" name="date_from" 
                       value="<?php echo e($dateFrom); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="dateToInput" class="form-label">To Date</label>
                <input type="date" class="form-control" id="dateToInput" name="date_to" 
                       value="<?php echo e($dateTo); ?>">
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            
            <div class="col-12">
                <label for="searchInput" class="form-label">Search (Description or User ID)</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" name="search" 
                           placeholder="Search audit log..." value="<?php echo e($search); ?>">
                    <a href="<?php echo url('admin/audit-log.php'); ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear All
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Active Filters Display -->
<?php if (!empty($adminId) || !empty($actionType) || !empty($dateFrom) || !empty($dateTo) || !empty($search)): ?>
    <div class="mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php if (!empty($adminId)): ?>
                <span class="badge bg-info">
                    Admin: <?php echo e($adminNameMap[$adminId] ?? 'Admin #' . $adminId); ?>
                    <a href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['admin_id' => '']))); ?>" 
                       class="ms-1 text-white" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($actionType)): ?>
                <span class="badge bg-info">
                    Action: <?php echo ucfirst(e($actionType)); ?>
                    <a href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['action_type' => '']))); ?>" 
                       class="ms-1 text-white" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($dateFrom)): ?>
                <span class="badge bg-info">
                    From: <?php echo e($dateFrom); ?>
                    <a href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['date_from' => '']))); ?>" 
                       class="ms-1 text-white" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($dateTo)): ?>
                <span class="badge bg-info">
                    To: <?php echo e($dateTo); ?>
                    <a href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['date_to' => '']))); ?>" 
                       class="ms-1 text-white" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($search)): ?>
                <span class="badge bg-info">
                    Search: <?php echo e($search); ?>
                    <a href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['search' => '']))); ?>" 
                       class="ms-1 text-white" style="cursor: pointer;">×</a>
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Audit Log Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($entries)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No audit log entries found.
            </div>
        <?php else: ?>
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Admin Name</th>
                        <th>Action Type</th>
                        <th>Description</th>
                        <th>Target</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php
                            // Determine action type color
                            $actionType = $entry['action_type'] ?? 'modification';
                            $badgeClass = match($actionType) {
                                'approval' => 'bg-success',
                                'rejection' => 'bg-danger',
                                'modification' => 'bg-info',
                                'deletion' => 'bg-warning text-dark',
                                default => 'bg-secondary'
                            };
                        ?>
                        <tr>
                            <td>
                                <small class="text-muted">
                                    <?php echo e(date('M d, Y H:i:s', strtotime($entry['created_at'] ?? date('Y-m-d')))); ?>
                                </small>
                            </td>
                            <td>
                                <strong><?php echo e($entry['admin']['first_name'] ?? $entry['admin']['email'] ?? 'System'); ?></strong>
                                <br><small class="text-muted">#<?php echo e($entry['admin_id'] ?? 'N/A'); ?></small>
                            </td>
                            <td>
                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php 
                                        echo match($actionType) {
                                            'approval' => '<i class="bi bi-check-circle"></i> Approval',
                                            'rejection' => '<i class="bi bi-x-circle"></i> Rejection',
                                            'modification' => '<i class="bi bi-pencil"></i> Modification',
                                            'deletion' => '<i class="bi bi-trash"></i> Deletion',
                                            default => ucfirst($actionType)
                                        };
                                    ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo e($entry['action_description'] ?? 'N/A'); ?></small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo e($entry['target_type'] ?? 'N/A'); ?>#<?php echo e($entry['target_id'] ?? 'N/A'); ?>
                                </small>
                            </td>
                            <td>
                                <code><?php echo e($entry['ip_address'] ?? 'N/A'); ?></code>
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
                    <a class="page-link" href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        <i class="bi bi-chevron-double-left"></i> First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        <i class="bi bi-chevron-left"></i> Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link">
                    Page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['last_page']; ?>
                </span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/audit-log.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last <i class="bi bi-chevron-double-right"></i>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exportModalLabel">
                    <i class="bi bi-download"></i> Export Audit Log to CSV
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="exportForm">
                    <div class="mb-3">
                        <label for="exportDateFrom" class="form-label">Date From (Optional)</label>
                        <input type="date" class="form-control" id="exportDateFrom" name="export_date_from" 
                               value="<?php echo e($dateFrom); ?>">
                        <small class="text-muted">Leave empty to include all records from the beginning</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exportDateTo" class="form-label">Date To (Optional)</label>
                        <input type="date" class="form-control" id="exportDateTo" name="export_date_to" 
                               value="<?php echo e($dateTo); ?>">
                        <small class="text-muted">Leave empty to include all records until today</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exportAdminFilter" class="form-label">Filter by Admin (Optional)</label>
                        <select class="form-select" id="exportAdminFilter" name="export_admin_id">
                            <option value="">Include all admins</option>
                            <?php foreach ($adminList as $admin): ?>
                                <option value="<?php echo e($admin['id']); ?>">
                                    <?php echo e($admin['first_name'] . ' ' . $admin['last_name'] ?? $admin['email']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exportActionFilter" class="form-label">Filter by Action Type (Optional)</label>
                        <select class="form-select" id="exportActionFilter" name="export_action_type">
                            <option value="">Include all actions</option>
                            <option value="approval">Approval</option>
                            <option value="rejection">Rejection</option>
                            <option value="modification">Modification</option>
                            <option value="deletion">Deletion</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info mb-3">
                        <i class="bi bi-info-circle"></i>
                        <strong>Note:</strong> The export will include all audit log records matching the selected filters. 
                        CSV file will be downloaded to your computer automatically.
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="exportConfirmBtn">
                    <i class="bi bi-download"></i> Download CSV
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const exportForm = document.getElementById('exportForm');
    const exportConfirmBtn = document.getElementById('exportConfirmBtn');
    const exportModal = document.getElementById('exportModal');
    
    if (exportConfirmBtn) {
        exportConfirmBtn.addEventListener('click', function() {
            handleAuditLogExport();
        });
    }
    
    /**
     * Handle audit log export to CSV
     */
    function handleAuditLogExport() {
        const dateFrom = document.getElementById('exportDateFrom').value;
        const dateTo = document.getElementById('exportDateTo').value;
        const adminId = document.getElementById('exportAdminFilter').value;
        const actionType = document.getElementById('exportActionFilter').value;
        
        // Validate date range
        if (dateFrom && dateTo && dateFrom > dateTo) {
            showToast('Date "From" cannot be after date "To"', 'danger');
            return;
        }
        
        // Build export parameters
        const params = new URLSearchParams();
        params.append('export', '1');
        
        // Apply current filters
        <?php if (!empty($adminId)): ?>
            params.append('admin_id', '<?php echo e($adminId); ?>');
        <?php endif; ?>
        
        <?php if (!empty($actionType)): ?>
            params.append('action_type', '<?php echo e($actionType); ?>');
        <?php endif; ?>
        
        <?php if (!empty($search)): ?>
            params.append('search', '<?php echo e($search); ?>');
        <?php endif; ?>
        
        // Override with export modal filters if provided
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (adminId) params.append('admin_id', adminId);
        if (actionType) params.append('action_type', actionType);
        
        // Show loading spinner
        LoadingIndicator.showWithMessage('Preparing CSV export...');
        
        // Trigger export by navigating to the export URL
        const exportUrl = '<?php echo url('admin/audit-log.php'); ?>?' + params.toString();
        
        // Use a hidden iframe to download the file without losing the page context
        const iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.src = exportUrl;
        document.body.appendChild(iframe);
        
        // Remove iframe after download starts
        setTimeout(() => {
            document.body.removeChild(iframe);
            LoadingIndicator.hide();
            
            // Close the modal
            const modal = bootstrap.Modal.getInstance(exportModal);
            if (modal) modal.hide();
            
            // Show success message
            showToast('CSV export completed! Check your Downloads folder.', 'success', 5000);
        }, 1000);
    }
});
</script>
<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
