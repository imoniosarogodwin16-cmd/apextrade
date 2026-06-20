<?php
/**
 * Investment Detail and Management Page
 * 
 * Task 8.2: Investment detail and payout management
 * Task 8.3: Investment cancellation
 * - Display complete investment details
 * - Show payout schedule
 * - Action buttons: Trigger Manual Payout, Override Payout Amount, Cancel Investment
 * - Modals with warnings and confirmation
 * - Display success toast on action
 * - Back button to active-investments.php
 * 
 * Requirements: 12.5, 12.6, 12.7, 12.8
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'investments';
$pageTitle = 'Investment Details - ApexTrade Admin';

// Get investment ID from query parameter
$investmentId = (int)($_GET['id'] ?? 0);

if ($investmentId <= 0) {
    Session::set('error', 'Invalid investment ID');
    header('Location: ' . url('admin/active-investments.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch investment details
$investment = $api->getInvestment($investmentId);

if (!$investment || $api->hasError()) {
    Session::set('error', 'Failed to load investment: ' . $api->getLastError());
    header('Location: ' . url('admin/active-investments.php'));
    exit;
}

$investmentData = $investment['data'] ?? $investment;

// Get counts for sidebar badges
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/active-investments.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
    <div>
        <h1 class="mb-0">Investment #<?php echo e($investmentData['id']); ?></h1>
        <small class="text-muted">
            <?php echo e(ucfirst($investmentData['status'] ?? 'active')); ?> - 
            <?php echo e(date('M d, Y H:i', strtotime($investmentData['start_date'] ?? date('Y-m-d')))); ?>
        </small>
    </div>
</div>

<!-- Status Badge -->
<div class="mb-4">
    <span class="badge 
        <?php 
            $status = $investmentData['status'] ?? 'active';
            if ($status === 'cancelled') echo 'bg-danger';
            elseif ($status === 'completed') echo 'bg-secondary';
            else echo 'bg-success';
        ?>
    " style="font-size: 1em;">
        <?php echo e(ucfirst($status)); ?>
    </span>
</div>

<div class="row mb-4">
    <!-- Investment Information -->
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Investment Information</h5>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-5">Investment ID</dt>
                    <dd class="col-sm-7"><code><?php echo e($investmentData['id']); ?></code></dd>
                    
                    <dt class="col-sm-5">Package</dt>
                    <dd class="col-sm-7">
                        <strong><?php echo e($investmentData['package']['name'] ?? 'N/A'); ?></strong>
                    </dd>
                    
                    <dt class="col-sm-5">Amount</dt>
                    <dd class="col-sm-7"><strong>$<?php echo e(number_format($investmentData['amount'] ?? 0, 2)); ?></strong></dd>
                    
                    <dt class="col-sm-5">ROI Percentage</dt>
                    <dd class="col-sm-7">
                        <span class="badge bg-info"><?php echo e(number_format($investmentData['package']['roi_percentage'] ?? 0, 2)); ?>%</span>
                    </dd>
                    
                    <dt class="col-sm-5">Duration</dt>
                    <dd class="col-sm-7">
                        <?php echo e($investmentData['package']['duration_days'] ?? 0); ?> days
                    </dd>
                    
                    <dt class="col-sm-5">Start Date</dt>
                    <dd class="col-sm-7">
                        <?php echo e(date('M d, Y H:i', strtotime($investmentData['start_date'] ?? date('Y-m-d')))); ?>
                    </dd>
                    
                    <dt class="col-sm-5">End Date</dt>
                    <dd class="col-sm-7">
                        <?php echo e(date('M d, Y H:i', strtotime($investmentData['end_date'] ?? date('Y-m-d')))); ?>
                    </dd>
                    
                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7">
                        <span class="badge 
                            <?php 
                                $s = $investmentData['status'] ?? 'active';
                                if ($s === 'cancelled') echo 'bg-danger';
                                elseif ($s === 'completed') echo 'bg-secondary';
                                else echo 'bg-success';
                            ?>
                        ">
                            <?php echo e(ucfirst($s)); ?>
                        </span>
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
                $user = $investmentData['user'] ?? [];
                ?>
                <dl class="row">
                    <dt class="col-sm-5">User ID</dt>
                    <dd class="col-sm-7">#<?php echo e($user['id'] ?? $investmentData['user_id'] ?? 'N/A'); ?></dd>
                    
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
                
                <a href="<?php echo url('admin/user-detail.php?id=' . ($user['id'] ?? $investmentData['user_id'] ?? 0)); ?>" 
                   class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-arrow-right"></i> View User Details
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Payout Information -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Payout Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted">Total Paid Out</small>
                            <h5 class="mb-0 text-success">
                                $<?php echo e(number_format($investmentData['total_paid_out'] ?? 0, 2)); ?>
                            </h5>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted">Expected Total Return</small>
                            <h5 class="mb-0">
                                $<?php echo e(number_format(($investmentData['amount'] ?? 0) * (1 + ($investmentData['package']['roi_percentage'] ?? 0) / 100), 2)); ?>
                            </h5>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted">Expected Remaining</small>
                            <h5 class="mb-0">
                                $<?php echo e(number_format(
                                    (($investmentData['amount'] ?? 0) * (1 + ($investmentData['package']['roi_percentage'] ?? 0) / 100)) - ($investmentData['total_paid_out'] ?? 0),
                                    2
                                )); ?>
                            </h5>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted">Next Payout</small>
                            <h5 class="mb-0">
                                <?php if ($investmentData['next_payout_date']): ?>
                                    $<?php echo e(number_format($investmentData['next_payout_amount'] ?? 0, 2)); ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo e(date('M d, Y', strtotime($investmentData['next_payout_date']))); ?>
                                    </small>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payout Schedule -->
<?php if (isset($investmentData['payout_schedule']) && is_array($investmentData['payout_schedule']) && !empty($investmentData['payout_schedule'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-calendar3"></i> Payout Schedule</h5>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($investmentData['payout_schedule'] as $payout): ?>
                                <tr>
                                    <td>
                                        <small><?php echo e(date('M d, Y', strtotime($payout['date'] ?? date('Y-m-d')))); ?></small>
                                    </td>
                                    <td>
                                        <strong>$<?php echo e(number_format($payout['amount'] ?? 0, 2)); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge 
                                            <?php 
                                                $ps = $payout['status'] ?? 'pending';
                                                if ($ps === 'paid') echo 'bg-success';
                                                elseif ($ps === 'pending') echo 'bg-warning text-dark';
                                                else echo 'bg-secondary';
                                            ?>
                                        ">
                                            <?php echo e(ucfirst($ps)); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Cancellation Reason (if cancelled) -->
<?php if (($investmentData['status'] ?? '') === 'cancelled' && isset($investmentData['cancel_reason'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-exclamation-circle"></i> Cancellation Information</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-3">Cancelled Date</dt>
                        <dd class="col-sm-9">
                            <?php echo e(date('M d, Y H:i:s', strtotime($investmentData['cancelled_at'] ?? date('Y-m-d')))); ?>
                        </dd>
                        
                        <dt class="col-sm-3">Cancellation Reason</dt>
                        <dd class="col-sm-9">
                            <?php echo e($investmentData['cancel_reason']); ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Action Buttons (if active) -->
<?php if (($investmentData['status'] ?? '') === 'active'): ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-info btn-lg" data-bs-toggle="modal" data-bs-target="#manualPayoutModal">
                            <i class="bi bi-credit-card"></i> Trigger Manual Payout
                        </button>
                        <button type="button" class="btn btn-warning btn-lg" data-bs-toggle="modal" data-bs-target="#overridePayoutModal">
                            <i class="bi bi-pencil-square"></i> Override Payout Amount
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" data-bs-toggle="modal" data-bs-target="#cancelModal">
                            <i class="bi bi-x-circle"></i> Cancel Investment
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Manual Payout Modal -->
<div class="modal fade" id="manualPayoutModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/investment-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="bi bi-credit-card"></i> Trigger Manual Payout</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="manual_payout">
                    <input type="hidden" name="investment_id" value="<?php echo e($investmentId); ?>">
                    
                    <div class="alert alert-info">
                        <strong>Trigger Manual Payout</strong><br>
                        Investment: <strong>#<?php echo e($investmentData['id']); ?></strong><br>
                        Next Payout: <strong>$<?php echo e(number_format($investmentData['next_payout_amount'] ?? 0, 2)); ?></strong>
                    </div>
                    
                    <p>
                        Are you sure you want to trigger the next scheduled payout for this investment? 
                        The funds will be transferred to the user's wallet immediately.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">Trigger Payout</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Override Payout Modal -->
<div class="modal fade" id="overridePayoutModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/investment-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Override Payout Amount</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="override_payout">
                    <input type="hidden" name="investment_id" value="<?php echo e($investmentId); ?>">
                    
                    <div class="alert alert-warning">
                        <strong>Caution!</strong> Overriding the payout amount should only be done in exceptional circumstances.
                    </div>
                    
                    <div class="mb-3">
                        <label for="overridePayout Amount" class="form-label">New Payout Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="overridePayoutAmount" 
                                   name="amount" 
                                   step="0.01" 
                                   placeholder="e.g., 100.00"
                                   required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="overrideReason" class="form-label">Reason for Override <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="overrideReason" name="reason" rows="3" 
                                  placeholder="Enter reason for overriding the payout amount..." required></textarea>
                        <small class="text-muted">This will be recorded in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Override Amount</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Investment Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/investment-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-x-circle"></i> Cancel Investment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="investment_id" value="<?php echo e($investmentId); ?>">
                    
                    <div class="alert alert-danger">
                        <strong><i class="bi bi-exclamation-triangle"></i> Warning!</strong><br>
                        Cancelling this investment will:
                        <ul class="mb-0 mt-2">
                            <li>Terminate the investment agreement</li>
                            <li>Cease all future payout payments</li>
                            <li>Process a partial refund based on the refund policy</li>
                            <li>Create an immutable audit trail</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-info mb-3">
                        <strong>Refund Policy Information:</strong><br>
                        Please note: Refund eligibility and amounts are determined by the platform's refund policy and investment terms.
                    </div>
                    
                    <div class="mb-3">
                        <label for="cancelReason" class="form-label">Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="cancelReason" name="reason" rows="4" 
                                  placeholder="Enter reason for cancelling this investment..." required></textarea>
                        <small class="text-muted">This reason will be visible to the user and recorded in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Cancel Investment</button>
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
