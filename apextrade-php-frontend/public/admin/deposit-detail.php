<?php
/**
 * Deposit Detail and Approval Page
 * 
 * Task 2.2: Deposit Approval Actions
 * - Display full deposit details
 * - Action buttons: Approve, Reject
 * - Show admin review info
 * - Success toast on action
 * - Back button to deposits.php
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'deposits';
$pageTitle = 'Deposit Details - ApexTrade Admin';

// Get deposit ID from query parameter
$depositId = (int)($_GET['id'] ?? 0);

if ($depositId <= 0) {
    Session::set('error', 'Invalid deposit ID');
    header('Location: ' . url('admin/deposits.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch deposit details
$deposit = $api->getDeposit($depositId);

if (!$deposit || $api->hasError()) {
    Session::set('error', 'Failed to load deposit: ' . $api->getLastError());
    header('Location: ' . url('admin/deposits.php'));
    exit;
}

$depositData = $deposit['data'] ?? $deposit;

// Get counts for sidebar badges
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/deposits.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
    <div>
        <h1 class="mb-0">Deposit #<?php echo e($depositData['id']); ?></h1>
        <small class="text-muted">
            <?php echo e(ucfirst($depositData['status'] ?? 'pending')); ?> - 
            <?php echo e(date('M d, Y H:i', strtotime($depositData['submitted_at'] ?? date('Y-m-d')))); ?>
        </small>
    </div>
</div>

<!-- Status Badge -->
<div class="mb-4">
    <span class="badge 
        <?php 
            $status = $depositData['status'] ?? 'pending';
            if ($status === 'approved') echo 'bg-success';
            elseif ($status === 'rejected') echo 'bg-danger';
            else echo 'bg-warning text-dark';
        ?>
    " style="font-size: 1em;">
        <?php echo e(ucfirst($status)); ?>
    </span>
</div>

<div class="row mb-4">
    <!-- Deposit Information -->
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Deposit Information</h5>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-5">Deposit ID</dt>
                    <dd class="col-sm-7"><code><?php echo e($depositData['id']); ?></code></dd>
                    
                    <dt class="col-sm-5">Amount</dt>
                    <dd class="col-sm-7"><strong><?php echo e(number_format($depositData['amount'] ?? 0, 8)); ?></strong></dd>
                    
                    <dt class="col-sm-5">Cryptocurrency</dt>
                    <dd class="col-sm-7"><code><?php echo e($depositData['cryptocurrency'] ?? 'N/A'); ?></code></dd>
                    
                    <dt class="col-sm-5">Network</dt>
                    <dd class="col-sm-7"><?php echo e($depositData['network'] ?? 'N/A'); ?></dd>
                    
                    <dt class="col-sm-5">Address</dt>
                    <dd class="col-sm-7">
                        <code style="word-break: break-all;">
                            <?php echo e($depositData['address'] ?? 'N/A'); ?>
                        </code>
                    </dd>
                    
                    <dt class="col-sm-5">Transaction ID</dt>
                    <dd class="col-sm-7">
                        <?php if (isset($depositData['txid']) && $depositData['txid']): ?>
                            <code style="word-break: break-all;">
                                <?php echo e($depositData['txid']); ?>
                            </code>
                        <?php else: ?>
                            <span class="text-muted">Pending...</span>
                        <?php endif; ?>
                    </dd>
                    
                    <dt class="col-sm-5">Submitted</dt>
                    <dd class="col-sm-7">
                        <?php echo e(date('M d, Y H:i:s', strtotime($depositData['submitted_at'] ?? date('Y-m-d')))); ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
    
    <!-- User Information -->
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person"></i> User Information</h5>
            </div>
            <div class="card-body">
                <?php 
                $user = $depositData['user'] ?? [];
                ?>
                <dl class="row">
                    <dt class="col-sm-5">User ID</dt>
                    <dd class="col-sm-7">#<?php echo e($user['id'] ?? $depositData['user_id'] ?? 'N/A'); ?></dd>
                    
                    <dt class="col-sm-5">Name</dt>
                    <dd class="col-sm-7">
                        <?php echo e($user['first_name'] ?? 'N/A'); ?> 
                        <?php echo e($user['last_name'] ?? ''); ?>
                    </dd>
                    
                    <dt class="col-sm-5">Email</dt>
                    <dd class="col-sm-7"><code><?php echo e($user['email'] ?? 'N/A'); ?></code></dd>
                    
                    <dt class="col-sm-5">Username</dt>
                    <dd class="col-sm-7"><code><?php echo e($user['username'] ?? 'N/A'); ?></code></dd>
                </dl>
                
                <a href="<?php echo url('admin/user-detail.php?id=' . ($user['id'] ?? $depositData['user_id'] ?? 0)); ?>" 
                   class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-arrow-right"></i> View User Details
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Admin Review Information (if already processed) -->
<?php if (($depositData['status'] ?? '') !== 'pending'): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Admin Review</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-3">Reviewed By</dt>
                        <dd class="col-sm-9">
                            <?php echo e($depositData['reviewed_by_admin']['first_name'] ?? 'System'); ?> 
                            <?php echo e($depositData['reviewed_by_admin']['last_name'] ?? ''); ?>
                            (<?php echo e($depositData['reviewed_by_admin']['email'] ?? 'N/A'); ?>)
                        </dd>
                        
                        <dt class="col-sm-3">Reviewed At</dt>
                        <dd class="col-sm-9">
                            <?php echo e(date('M d, Y H:i:s', strtotime($depositData['reviewed_at'] ?? date('Y-m-d')))); ?>
                        </dd>
                        
                        <dt class="col-sm-3">Notes</dt>
                        <dd class="col-sm-9">
                            <?php echo e($depositData['admin_notes'] ?? 'No notes'); ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Action Buttons (if pending) -->
<?php if (($depositData['status'] ?? '') === 'pending'): ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#approveModal">
                            <i class="bi bi-check-circle"></i> Approve Deposit
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle"></i> Reject Deposit
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/deposit-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check-circle"></i> Approve Deposit</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="deposit_id" value="<?php echo e($depositId); ?>">
                    
                    <div class="alert alert-success">
                        <strong>Confirm Approval</strong><br>
                        Amount: <strong><?php echo e(number_format($depositData['amount'] ?? 0, 8)); ?> <?php echo e($depositData['cryptocurrency'] ?? 'N/A'); ?></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label for="approveNotes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="approveNotes" name="notes" rows="3" 
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Deposit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/deposit-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-x-circle"></i> Reject Deposit</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="deposit_id" value="<?php echo e($depositId); ?>">
                    
                    <div class="alert alert-danger">
                        <strong>Warning!</strong> Rejecting this deposit will send funds back and create an audit trail.
                    </div>
                    
                    <div class="mb-3">
                        <label for="rejectReason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectReason" name="reason" rows="3" 
                                  placeholder="Enter reason for rejecting this deposit..." required></textarea>
                        <small class="text-muted">This will be visible to the user.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Deposit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
