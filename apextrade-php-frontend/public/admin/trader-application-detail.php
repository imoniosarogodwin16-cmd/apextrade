<?php
/**
 * Trader Application Detail and Approval Page
 * 
 * Task 5.2: Trader Application Approval and Rejection
 * - Display full trader application details
 * - Show user info, trading history, and performance statistics
 * - Action buttons: Approve (with profit-share %), Reject (with reason)
 * - Display success toast on action
 * - Back button to trader-applications.php
 * 
 * Requirements: 9.1, 9.2, 9.3, 9.4, 9.5
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'trader-applications';
$pageTitle = 'Trader Application Details - ApexTrade Admin';

// Get trader application ID from query parameter
$applicationId = (int)($_GET['id'] ?? 0);

if ($applicationId <= 0) {
    Session::set('error', 'Invalid trader application ID');
    header('Location: ' . url('admin/trader-applications.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch trader application details
$applicationResponse = $api->getTraderApplication($applicationId);

if (!$applicationResponse || $api->hasError()) {
    Session::set('error', 'Failed to load trader application: ' . $api->getLastError());
    header('Location: ' . url('admin/trader-applications.php'));
    exit;
}

$application = $applicationResponse['data'] ?? $applicationResponse;

// Get counts for sidebar badges
$pendingApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
$pendingApplicationsCount = $pendingApps['meta']['total'] ?? 0;

$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/trader-applications.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
    <div>
        <h1 class="mb-0">Trader Application #<?php echo e($application['id']); ?></h1>
        <small class="text-muted">
            <?php echo e(ucfirst($application['status'] ?? 'pending')); ?> - 
            <?php echo e(date('M d, Y H:i', strtotime($application['submitted_at'] ?? date('Y-m-d')))); ?>
        </small>
    </div>
</div>

<!-- Status Badge -->
<div class="mb-4">
    <span class="badge 
        <?php 
            $status = $application['status'] ?? 'pending';
            if ($status === 'approved') echo 'bg-success';
            elseif ($status === 'rejected') echo 'bg-danger';
            else echo 'bg-warning text-dark';
        ?>
    " style="font-size: 1em;">
        <?php echo e(ucfirst($status)); ?>
    </span>
</div>

<div class="row mb-4">
    <!-- Application Information -->
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Application Information</h5>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-5">Application ID</dt>
                    <dd class="col-sm-7"><code><?php echo e($application['id']); ?></code></dd>
                    
                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7">
                        <span class="badge 
                            <?php 
                                $s = $application['status'] ?? 'pending';
                                if ($s === 'approved') echo 'bg-success';
                                elseif ($s === 'rejected') echo 'bg-danger';
                                else echo 'bg-warning text-dark';
                            ?>
                        ">
                            <?php echo e(ucfirst($s)); ?>
                        </span>
                    </dd>
                    
                    <dt class="col-sm-5">Submitted</dt>
                    <dd class="col-sm-7">
                        <?php echo e(date('M d, Y H:i:s', strtotime($application['submitted_at'] ?? date('Y-m-d')))); ?>
                    </dd>
                    
                    <?php if (($application['status'] ?? '') === 'approved' && isset($application['profit_share_percentage'])): ?>
                        <dt class="col-sm-5">Profit Share %</dt>
                        <dd class="col-sm-7">
                            <strong><?php echo e(number_format($application['profit_share_percentage'], 2)); ?>%</strong>
                        </dd>
                    <?php endif; ?>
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
                $user = $application['user'] ?? [];
                ?>
                <dl class="row">
                    <dt class="col-sm-5">User ID</dt>
                    <dd class="col-sm-7">#<?php echo e($user['id'] ?? $application['user_id'] ?? 'N/A'); ?></dd>
                    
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
                
                <a href="<?php echo url('admin/user-detail.php?id=' . ($user['id'] ?? $application['user_id'] ?? 0)); ?>" 
                   class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-arrow-right"></i> View User Details
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Trading History -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Trading History</h5>
            </div>
            <div class="card-body">
                <?php 
                $tradingHistory = $application['trading_history'] ?? [];
                if (is_array($tradingHistory) && !empty($tradingHistory)):
                ?>
                    <dl class="row">
                        <?php if (isset($tradingHistory['total_trades'])): ?>
                            <dt class="col-sm-4">Total Trades</dt>
                            <dd class="col-sm-8">
                                <strong><?php echo e((int)$tradingHistory['total_trades']); ?></strong>
                            </dd>
                        <?php endif; ?>
                        
                        <?php if (isset($tradingHistory['win_rate'])): ?>
                            <dt class="col-sm-4">Win Rate</dt>
                            <dd class="col-sm-8">
                                <span class="badge bg-info"><?php echo e(number_format($tradingHistory['win_rate'], 2)); ?>%</span>
                            </dd>
                        <?php endif; ?>
                        
                        <?php if (isset($tradingHistory['total_wins'])): ?>
                            <dt class="col-sm-4">Winning Trades</dt>
                            <dd class="col-sm-8">
                                <span class="badge bg-success"><?php echo e((int)$tradingHistory['total_wins']); ?></span>
                            </dd>
                        <?php endif; ?>
                        
                        <?php if (isset($tradingHistory['total_losses'])): ?>
                            <dt class="col-sm-4">Losing Trades</dt>
                            <dd class="col-sm-8">
                                <span class="badge bg-danger"><?php echo e((int)$tradingHistory['total_losses']); ?></span>
                            </dd>
                        <?php endif; ?>
                        
                        <?php if (isset($tradingHistory['average_trade_duration'])): ?>
                            <dt class="col-sm-4">Average Trade Duration</dt>
                            <dd class="col-sm-8">
                                <?php echo e($tradingHistory['average_trade_duration']); ?>
                            </dd>
                        <?php endif; ?>
                    </dl>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No trading history available
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Performance Statistics -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-speedometer2"></i> Performance Statistics</h5>
            </div>
            <div class="card-body">
                <?php 
                $perfStats = $application['performance_stats'] ?? [];
                if (is_array($perfStats) && !empty($perfStats)):
                ?>
                    <div class="row">
                        <?php if (isset($perfStats['total_profit'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Total Profit</small>
                                    <h5 class="
                                        <?php echo ($perfStats['total_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>
                                    ">
                                        $<?php echo e(number_format($perfStats['total_profit'], 2)); ?>
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($perfStats['avg_profit_per_trade'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Avg Profit per Trade</small>
                                    <h5 class="
                                        <?php echo ($perfStats['avg_profit_per_trade'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>
                                    ">
                                        <?php echo e(number_format($perfStats['avg_profit_per_trade'], 2)); ?>%
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($perfStats['largest_winning_trade'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Largest Winning Trade</small>
                                    <h5 class="text-success">
                                        $<?php echo e(number_format($perfStats['largest_winning_trade'], 2)); ?>
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($perfStats['largest_losing_trade'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Largest Losing Trade</small>
                                    <h5 class="text-danger">
                                        -$<?php echo e(number_format(abs($perfStats['largest_losing_trade']), 2)); ?>
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($perfStats['monthly_return'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Monthly Return</small>
                                    <h5 class="
                                        <?php echo ($perfStats['monthly_return'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>
                                    ">
                                        <?php echo e(number_format($perfStats['monthly_return'], 2)); ?>%
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($perfStats['drawdown'])): ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Max Drawdown</small>
                                    <h5 class="text-warning">
                                        <?php echo e(number_format($perfStats['drawdown'], 2)); ?>%
                                    </h5>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No performance statistics available
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Admin Review Information (if already processed) -->
<?php if (($application['status'] ?? '') !== 'pending'): ?>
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
                            <?php 
                            $reviewedBy = $application['reviewed_by_admin'] ?? [];
                            if (is_array($reviewedBy)):
                            ?>
                                <?php echo e($reviewedBy['first_name'] ?? 'System'); ?> 
                                <?php echo e($reviewedBy['last_name'] ?? ''); ?>
                                (<?php echo e($reviewedBy['email'] ?? 'N/A'); ?>)
                            <?php else: ?>
                                System
                            <?php endif; ?>
                        </dd>
                        
                        <dt class="col-sm-3">Reviewed At</dt>
                        <dd class="col-sm-9">
                            <?php echo e(date('M d, Y H:i:s', strtotime($application['reviewed_at'] ?? date('Y-m-d')))); ?>
                        </dd>
                        
                        <dt class="col-sm-3">Notes</dt>
                        <dd class="col-sm-9">
                            <?php echo e($application['admin_notes'] ?? 'No notes'); ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Action Buttons (if pending) -->
<?php if (($application['status'] ?? '') === 'pending'): ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#approveModal">
                            <i class="bi bi-check-circle"></i> Approve Application
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle"></i> Reject Application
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
            <form method="POST" action="<?php echo url('admin/trader-application-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check-circle"></i> Approve Trader Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="application_id" value="<?php echo e($applicationId); ?>">
                    
                    <div class="alert alert-success">
                        <strong>Approve Trader</strong><br>
                        User: <strong><?php echo e($user['first_name'] ?? 'N/A'); ?> <?php echo e($user['last_name'] ?? ''); ?></strong> (ID: #<?php echo e($user['id'] ?? $application['user_id'] ?? 'N/A'); ?>)
                    </div>
                    
                    <div class="mb-3">
                        <label for="profitSharePercentage" class="form-label">Profit Share Percentage <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="profitSharePercentage" 
                                   name="profit_share_percentage" 
                                   min="0" max="100" step="0.01" 
                                   placeholder="e.g., 20"
                                   required>
                            <span class="input-group-text">%</span>
                        </div>
                        <small class="text-muted">Set the profit share percentage (0-100) that this trader will earn</small>
                        <div class="invalid-feedback">Profit share percentage is required and must be between 0-100</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="approveNotes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="approveNotes" name="notes" rows="3" 
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/trader-application-actions.php'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-x-circle"></i> Reject Trader Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="application_id" value="<?php echo e($applicationId); ?>">
                    
                    <div class="alert alert-danger">
                        <strong>Warning!</strong> Rejecting this application will notify the user and prevent them from becoming a trader.
                    </div>
                    
                    <div class="mb-3">
                        <label for="rejectReason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectReason" name="reason" rows="3" 
                                  placeholder="Enter reason for rejecting this application..." required></textarea>
                        <small class="text-muted">This will be visible to the user.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Application</button>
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
