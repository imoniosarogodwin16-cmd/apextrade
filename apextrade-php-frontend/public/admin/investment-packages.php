<?php
/**
 * Investment Packages Management Page
 * 
 * Task 7.1: Create investment packages management page
 * - Display all investment packages in table format
 * - Show columns: Name, ROI %, Duration (days), Min Amount, Max Amount, Status
 * - Add "Create New Package" button
 * - Implement pagination for large package lists
 * - Use Bootstrap 5 for styling
 * 
 * Requirements: 11.1
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'investment-packages';
$pageTitle = 'Investment Packages - ApexTrade Admin';

$api = new AdminApiClient();

// Get pagination parameters
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;

// Build API filter params
$apiFilters = [
    'page' => $page,
    'per_page' => $perPage
];

// Fetch investment packages from API
$packagesResponse = $api->getInvestmentPackages($apiFilters);
$packages = $packagesResponse['data'] ?? [];
$pagination = $packagesResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load investment packages: ' . $api->getLastError());
}

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-piggy-bank"></i> Investment Packages</h1>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createPackageModal">
        <i class="bi bi-plus-circle"></i> Create New Package
    </button>
</div>

<!-- Packages Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($packages)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No investment packages found. 
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createPackageModal">
                    Create one now
                </button>
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>ROI %</th>
                        <th>Duration (days)</th>
                        <th>Min Amount</th>
                        <th>Max Amount</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($package['name']); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo e($package['roi_percentage']); ?>%</span>
                            </td>
                            <td><?php echo e($package['duration_days']); ?> days</td>
                            <td>$<?php echo e(number_format($package['min_amount'] ?? 0, 2)); ?></td>
                            <td>$<?php echo e(number_format($package['max_amount'] ?? 0, 2)); ?></td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" 
                                           id="switch<?php echo $package['id']; ?>"
                                           <?php echo $package['is_active'] ? 'checked' : ''; ?>
                                           onchange="togglePackageStatus(<?php echo $package['id']; ?>)">
                                    <label class="form-check-label" for="switch<?php echo $package['id']; ?>">
                                        <?php echo $package['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </label>
                                </div>
                            </td>
                            <td><?php echo e(date('M d, Y', strtotime($package['created_at'] ?? date('Y-m-d')))); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editPackageModal"
                                            onclick="editPackage(<?php echo $package['id']; ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-outline-danger"
                                            onclick="deletePackage(<?php echo $package['id']; ?>, '<?php echo e($package['name']); ?>')">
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
                    <a class="page-link" href="<?php echo url('admin/investment-packages.php?page=1'); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/investment-packages.php?page=' . ($pagination['current_page'] - 1)); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/investment-packages.php?page=' . ($pagination['current_page'] + 1)); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/investment-packages.php?page=' . $pagination['last_page']); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Create Package Modal -->
<div class="modal fade" id="createPackageModal" tabindex="-1" backdrop="static" keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Create New Investment Package</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="createPackageForm">
                    <div class="mb-3">
                        <label for="packageName" class="form-label">Package Name</label>
                        <input type="text" class="form-control" id="packageName" name="name" 
                               placeholder="e.g., Gold Plan" required>
                        <div class="invalid-feedback">Package name is required</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="roiPercentage" class="form-label">ROI % (Return)</label>
                                <input type="number" class="form-control" id="roiPercentage" name="roi_percentage" 
                                       step="0.01" min="0" max="100" placeholder="e.g., 15" required>
                                <small class="text-muted">Annual percentage return</small>
                                <div class="invalid-feedback">ROI percentage is required and must be between 0-100</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="durationDays" class="form-label">Duration (Days)</label>
                                <input type="number" class="form-control" id="durationDays" name="duration_days" 
                                       min="1" placeholder="e.g., 30" required>
                                <small class="text-muted">Investment period in days</small>
                                <div class="invalid-feedback">Duration is required and must be at least 1 day</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="minAmount" class="form-label">Min Amount ($)</label>
                                <input type="number" class="form-control" id="minAmount" name="min_amount" 
                                       step="0.01" min="0" placeholder="e.g., 100" required>
                                <div class="invalid-feedback">Minimum amount is required</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="maxAmount" class="form-label">Max Amount ($)</label>
                                <input type="number" class="form-control" id="maxAmount" name="max_amount" 
                                       step="0.01" min="0" placeholder="e.g., 10000" required>
                                <div class="invalid-feedback">Maximum amount is required</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info alert-sm" id="validationMessage" style="display: none;">
                        <small id="validationText"></small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createPackage()">
                    <i class="bi bi-check-circle"></i> Create Package
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Package Modal -->
<div class="modal fade" id="editPackageModal" tabindex="-1" backdrop="static" keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Investment Package</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editPackageForm">
                    <input type="hidden" id="editPackageId" name="id">
                    
                    <div class="mb-3">
                        <label for="editPackageName" class="form-label">Package Name</label>
                        <input type="text" class="form-control" id="editPackageName" name="name" required>
                        <div class="invalid-feedback">Package name is required</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editRoiPercentage" class="form-label">ROI % (Return)</label>
                                <input type="number" class="form-control" id="editRoiPercentage" name="roi_percentage" 
                                       step="0.01" min="0" max="100" required>
                                <small class="text-muted">Annual percentage return</small>
                                <div class="invalid-feedback">ROI percentage must be between 0-100</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editDurationDays" class="form-label">Duration (Days)</label>
                                <input type="number" class="form-control" id="editDurationDays" name="duration_days" 
                                       min="1" required>
                                <small class="text-muted">Investment period in days</small>
                                <div class="invalid-feedback">Duration must be at least 1 day</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editMinAmount" class="form-label">Min Amount ($)</label>
                                <input type="number" class="form-control" id="editMinAmount" name="min_amount" 
                                       step="0.01" min="0" required>
                                <div class="invalid-feedback">Minimum amount is required</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editMaxAmount" class="form-label">Max Amount ($)</label>
                                <input type="number" class="form-control" id="editMaxAmount" name="max_amount" 
                                       step="0.01" min="0" required>
                                <div class="invalid-feedback">Maximum amount is required</div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updatePackage()">
                    <i class="bi bi-check-circle"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>

<script>
    // Create new package
    async function createPackage() {
        const form = document.getElementById('createPackageForm');
        
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        // Validate max >= min
        if (parseFloat(data.max_amount) < parseFloat(data.min_amount)) {
            showValidationMessage('Max amount must be greater than or equal to min amount');
            return;
        }

        // Show loading state
        const submitBtn = event.target;
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';

        try {
            const response = await fetch('<?php echo url('admin/api/investment-packages.php'); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (response.ok) {
                showToast('Investment package created successfully', 'success');
                // Close modal and reload page
                bootstrap.Modal.getInstance(document.getElementById('createPackageModal')).hide();
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(result.message || 'Failed to create package', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('An error occurred while creating the package', 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }

    // Load package data for editing
    async function editPackage(packageId) {
        try {
            const response = await fetch(`<?php echo url('admin/api/investment-packages.php'); ?>?id=${packageId}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
                }
            });

            const result = await response.json();

            if (response.ok && result.data) {
                const pkg = result.data;
                document.getElementById('editPackageId').value = pkg.id;
                document.getElementById('editPackageName').value = pkg.name;
                document.getElementById('editRoiPercentage').value = pkg.roi_percentage;
                document.getElementById('editDurationDays').value = pkg.duration_days;
                document.getElementById('editMinAmount').value = pkg.min_amount;
                document.getElementById('editMaxAmount').value = pkg.max_amount;
            }
        } catch (error) {
            console.error('Error loading package:', error);
            showToast('Failed to load package details', 'danger');
        }
    }

    // Update package
    async function updatePackage() {
        const form = document.getElementById('editPackageForm');
        
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        const formData = new FormData(form);
        const packageId = formData.get('id');
        const data = Object.fromEntries(formData);
        delete data.id; // Remove id from data object

        // Validate max >= min
        if (parseFloat(data.max_amount) < parseFloat(data.min_amount)) {
            showToast('Max amount must be greater than or equal to min amount', 'danger');
            return;
        }

        // Show loading state
        const submitBtn = event.target;
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Updating...';

        try {
            const response = await fetch(`<?php echo url('admin/api/investment-packages.php'); ?>?id=${packageId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (response.ok) {
                showToast('Investment package updated successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('editPackageModal')).hide();
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(result.message || 'Failed to update package', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('An error occurred while updating the package', 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }

    // Delete package - checks for active investments first
    function deletePackage(packageId, packageName) {
        // Get the button element for loading state
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        // First, check if package has active investments
        fetch(`<?php echo url('admin/api/investment-packages.php'); ?>?id=${packageId}&action=check-active-investments`, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
            }
        })
        .then(response => response.json())
        .then(result => {
            // Check if package has active investments
            if (result.data && result.data.has_active_investments) {
                showToast('Cannot delete package: It has active investments. Please cancel or complete existing investments first.', 'danger');
                btn.disabled = false;
                btn.innerHTML = originalText;
                return;
            }

            // No active investments - show confirmation dialog
            if (!confirm(`Are you sure you want to permanently delete the "${packageName}" package? This action cannot be undone.`)) {
                btn.disabled = false;
                btn.innerHTML = originalText;
                return;
            }

            // Proceed with deletion
            fetch(`<?php echo url('admin/api/investment-packages.php'); ?>?id=${packageId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.success || result.data) {
                    showToast('Investment package deleted successfully', 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showToast(result.message || 'Failed to delete package', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while deleting the package', 'danger');
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        })
        .catch(error => {
            console.error('Error checking active investments:', error);
            showToast('An error occurred while checking active investments', 'danger');
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    // Toggle package status (enable/disable)
    function togglePackageStatus(packageId) {
        const switchElement = document.getElementById(`switch${packageId}`);
        const isActive = switchElement.checked;
        const labelElement = switchElement.parentElement.querySelector('label');

        // Show loading state
        switchElement.disabled = true;

        fetch(`<?php echo url('admin/api/investment-packages.php'); ?>?id=${packageId}&action=toggle-status`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?php echo Session::get('csrf_token', ''); ?>'
            },
            body: JSON.stringify({ is_active: isActive })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success || result.data) {
                const statusText = isActive ? 'Active' : 'Inactive';
                labelElement.textContent = statusText;
                showToast(`Package is now ${statusText.toLowerCase()}`, 'success');
            } else {
                // Revert toggle
                switchElement.checked = !isActive;
                showToast(result.message || 'Failed to update package status', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Revert toggle
            switchElement.checked = !isActive;
            showToast('An error occurred while updating the package status', 'danger');
        })
        .finally(() => {
            switchElement.disabled = false;
        });
    }

    // Show validation message
    function showValidationMessage(message) {
        const msgDiv = document.getElementById('validationMessage');
        const msgText = document.getElementById('validationText');
        msgText.textContent = message;
        msgDiv.style.display = 'block';
        setTimeout(() => {
            msgDiv.style.display = 'none';
        }, 3000);
    }

    // Show toast notification
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toastContainer');
        const toastId = 'toast-' + Date.now();
        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `toast align-items-center border-0 bg-${type} text-white`;
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        toastContainer.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    }

    // Validate on input change
    document.getElementById('createPackageForm')?.addEventListener('change', function(e) {
        if (e.target.name === 'min_amount' || e.target.name === 'max_amount') {
            const min = parseFloat(document.getElementById('minAmount').value) || 0;
            const max = parseFloat(document.getElementById('maxAmount').value) || 0;
            if (max > 0 && min > 0 && max < min) {
                showValidationMessage('Max amount must be greater than or equal to min amount');
            }
        }
    });

    document.getElementById('editPackageForm')?.addEventListener('change', function(e) {
        if (e.target.name === 'min_amount' || e.target.name === 'max_amount') {
            const min = parseFloat(document.getElementById('editMinAmount').value) || 0;
            const max = parseFloat(document.getElementById('editMaxAmount').value) || 0;
            if (max > 0 && min > 0 && max < min) {
                showToast('Max amount must be greater than or equal to min amount', 'warning');
            }
        }
    });
</script>
