<?php
/**
 * Announcements Management Page
 * 
 * Task 9.1: Create announcements management page (announcements.php)
 * - Fetch all announcements via API endpoint /admin/announcements
 * - Display announcements in table: ID, Title, Type, Priority, Status, Start Date, End Date
 * - Add "Create New Announcement" button
 * - Display announcements in table format with Type and priority support
 * - Use Bootstrap 5 for styling
 * - Implement pagination for announcements list
 * - Requirements: 13.1
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'announcements';
$pageTitle = 'Announcements - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'type' => $type ?: null,
    'status' => $status ?: null,
    'page' => $page,
    'per_page' => 20
];

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Fetch announcements from API
$announcementsResponse = $api->getAnnouncements($apiFilters);
$announcements = $announcementsResponse['data'] ?? [];
$pagination = $announcementsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load announcements: ' . $api->getLastError());
}

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-megaphone"></i> Announcements Management</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
        <i class="bi bi-plus-lg"></i> Create New Announcement
    </button>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="typeSelect" class="form-label">Type</label>
                <select class="form-select" id="typeSelect" name="type">
                    <option value="">All Types</option>
                    <option value="info" <?php echo $type === 'info' ? 'selected' : ''; ?>>
                        <i class="bi bi-info-circle"></i> Info
                    </option>
                    <option value="warning" <?php echo $type === 'warning' ? 'selected' : ''; ?>>
                        <i class="bi bi-exclamation-triangle"></i> Warning
                    </option>
                    <option value="success" <?php echo $type === 'success' ? 'selected' : ''; ?>>
                        <i class="bi bi-check-circle"></i> Success
                    </option>
                    <option value="danger" <?php echo $type === 'danger' ? 'selected' : ''; ?>>
                        <i class="bi bi-x-circle"></i> Danger
                    </option>
                </select>
            </div>
            
            <div class="col-md-4">
                <label for="statusSelect" class="form-label">Status</label>
                <select class="form-select" id="statusSelect" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="col-md-4 d-flex gap-2 align-items-end">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-search"></i> Apply Filters
                </button>
                <a href="<?php echo url('admin/announcements.php'); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Announcements Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($announcements)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No announcements found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($announcements as $announcement): ?>
                        <tr>
                            <td><code><?php echo e($announcement['id']); ?></code></td>
                            <td>
                                <strong><?php echo e(substr($announcement['title'] ?? 'N/A', 0, 50)); ?></strong>
                                <?php if (strlen($announcement['title'] ?? '') > 50): ?>
                                    <span>...</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $type = $announcement['type'] ?? 'info';
                                $typeIcons = [
                                    'info' => 'bi-info-circle',
                                    'warning' => 'bi-exclamation-triangle',
                                    'success' => 'bi-check-circle',
                                    'danger' => 'bi-x-circle'
                                ];
                                $typeClasses = [
                                    'info' => 'bg-info',
                                    'warning' => 'bg-warning text-dark',
                                    'success' => 'bg-success',
                                    'danger' => 'bg-danger'
                                ];
                                ?>
                                <span class="badge <?php echo $typeClasses[$type] ?? 'bg-secondary'; ?>">
                                    <i class="bi <?php echo $typeIcons[$type] ?? 'bi-question-circle'; ?>"></i>
                                    <?php echo e(ucfirst($type)); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo (int)($announcement['priority'] ?? 0); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo ($announcement['is_active'] ?? false) ? 'bg-success' : 'bg-secondary'; ?>">
                                    <?php echo ($announcement['is_active'] ?? false) ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo e($announcement['start_date'] ? date('M d, Y', strtotime($announcement['start_date'])) : 'N/A'); ?>
                            </td>
                            <td>
                                <?php echo e($announcement['end_date'] ? date('M d, Y', strtotime($announcement['end_date'])) : 'N/A'); ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editAnnouncementModal"
                                            onclick="loadAnnouncementForEdit(<?php echo (int)$announcement['id']; ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button type="button" 
                                            class="btn <?php echo ($announcement['is_active'] ?? false) ? 'btn-outline-warning' : 'btn-outline-success'; ?>"
                                            title="<?php echo ($announcement['is_active'] ?? false) ? 'Disable announcement' : 'Enable announcement'; ?>"
                                            onclick="toggleAnnouncementStatus(<?php echo (int)$announcement['id']; ?>, <?php echo ($announcement['is_active'] ?? false) ? 'false' : 'true'; ?>)">
                                        <i class="bi <?php echo ($announcement['is_active'] ?? false) ? 'bi-eye-slash' : 'bi-eye'; ?>"></i>
                                        <?php echo ($announcement['is_active'] ?? false) ? 'Disable' : 'Enable'; ?>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            onclick="deleteAnnouncement(<?php echo (int)$announcement['id']; ?>)">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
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
                    <a class="page-link" href="<?php echo url('admin/announcements.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/announcements.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/announcements.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/announcements.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Create Announcement Modal -->
<div class="modal fade" id="createAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-lg"></i> Create New Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createAnnouncementForm" method="POST" action="<?php echo url('admin/announcement-actions.php'); ?>">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token'] ?? ''); ?>">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="createTitle" class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="createTitle" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="createContent" class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="createContent" name="content" rows="5" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="createType" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="createType" name="type" required>
                            <option value="">Select Type</option>
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="success">Success</option>
                            <option value="danger">Danger</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="createPriority" class="form-label">Priority (Display Order) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="createPriority" name="priority" value="0" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="createStartDate" class="form-label">Start Date</label>
                            <input type="datetime-local" class="form-control" id="createStartDate" name="start_date">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="createEndDate" class="form-label">End Date</label>
                            <input type="datetime-local" class="form-control" id="createEndDate" name="end_date">
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Announcement Modal -->
<div class="modal fade" id="editAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editAnnouncementForm" method="POST" action="<?php echo url('admin/announcement-actions.php'); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token'] ?? ''); ?>">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editTitle" class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editTitle" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editContent" class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="editContent" name="content" rows="5" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editType" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="editType" name="type" required>
                            <option value="">Select Type</option>
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="success">Success</option>
                            <option value="danger">Danger</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editPriority" class="form-label">Priority (Display Order) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="editPriority" name="priority" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editStartDate" class="form-label">Start Date</label>
                            <input type="datetime-local" class="form-control" id="editStartDate" name="start_date">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="editEndDate" class="form-label">End Date</label>
                            <input type="datetime-local" class="form-control" id="editEndDate" name="end_date">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="editIsActive" name="is_active" value="1">
                            <label class="form-check-label" for="editIsActive">
                                Active (Visible to users)
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmationModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this announcement?</p>
                <p class="text-muted mb-0"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDelete()">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let deleteAnnouncementId = null;

function loadAnnouncementForEdit(announcementId) {
    // Fetch announcement data
    fetch('<?php echo url('admin/api/announcement.php'); ?>?id=' + announcementId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                const ann = data.data;
                document.getElementById('editId').value = ann.id;
                document.getElementById('editTitle').value = ann.title || '';
                document.getElementById('editContent').value = ann.content || '';
                document.getElementById('editType').value = ann.type || 'info';
                document.getElementById('editPriority').value = ann.priority || 0;
                document.getElementById('editIsActive').checked = ann.is_active || false;
                
                // Format datetime-local for datetime inputs
                if (ann.start_date) {
                    document.getElementById('editStartDate').value = formatDateTimeLocal(ann.start_date);
                }
                if (ann.end_date) {
                    document.getElementById('editEndDate').value = formatDateTimeLocal(ann.end_date);
                }
            }
        })
        .catch(error => {
            console.error('Error loading announcement:', error);
            showToast('Error loading announcement data', 'error');
        });
}

function toggleAnnouncementStatus(announcementId, isEnabling) {
    const action = isEnabling ? 'enable' : 'disable';
    
    // Show loading state
    showToast(`${isEnabling ? 'Enabling' : 'Disabling'} announcement...`, 'info');
    
    // Create and submit form
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?php echo url('admin/announcement-actions.php'); ?>';
    
    form.innerHTML = `
        <input type="hidden" name="action" value="toggle-status">
        <input type="hidden" name="id" value="${announcementId}">
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token'] ?? ''); ?>">
    `;
    
    document.body.appendChild(form);
    form.submit();
}

function deleteAnnouncement(announcementId) {
    deleteAnnouncementId = announcementId;
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmationModal'));
    deleteModal.show();
}

function confirmDelete() {
    if (!deleteAnnouncementId) return;
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?php echo url('admin/announcement-actions.php'); ?>';
    
    form.innerHTML = `
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="${deleteAnnouncementId}">
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token'] ?? ''); ?>">
    `;
    
    document.body.appendChild(form);
    form.submit();
}

function formatDateTimeLocal(dateStr) {
    const date = new Date(dateStr);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center border-0 bg-${type} text-white`;
    toast.innerHTML = `<div class="d-flex"><div class="toast-body">${message}</div></div>`;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
