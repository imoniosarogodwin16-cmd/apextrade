<?php
/**
 * Suspicious Activity Detail and Action Page
 * 
 * Task 14.3: Flag Dismissal and Escalation Actions
 * - Create detail page showing user info and complete flag details
 * - Add "Dismiss" button with mandatory reason textarea modal
 * - Add "Escalate" button with mandatory reason textarea modal
 * - Implement API client methods: dismissFlag(id, reason), escalateFlag(id, reason)
 * - Display flagged user's risk score prominently
 * - Show success toast after action
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'suspicious-activity';
$pageTitle = 'Suspicious Activity Detail - ApexTrade Admin';

// Get flag ID from query parameter
$flagId = (int)($_GET['id'] ?? 0);

if ($flagId <= 0) {
    Session::set('error', 'Invalid flag ID');
    header('Location: ' . url('admin/suspicious-activity.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch flag details
$flagResponse = $api->getSuspiciousActivityFlag($flagId);
$flag = $flagResponse['data'] ?? $flagResponse;

if (!$flag || $api->hasError()) {
    Session::set('error', 'Failed to load suspicious activity flag: ' . $api->getLastError());
    header('Location: ' . url('admin/suspicious-activity.php'));
    exit;
}

// Get user details
$user = $flag['user'] ?? [];
$userId = $user['id'] ?? $flag['user_id'] ?? 0;

// Get all sidebar counts
$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

$unreadTickets = $api->getSupportTickets(['status' => 'unread', 'per_page' => 1]);
$unreadTicketsCount = $unreadTickets['meta']['total'] ?? 0;

$pendingTraderApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
$pendingTraderAppsCount = $pendingTraderApps['meta']['total'] ?? 0;

// Helper functions for displaying flag information
function getRiskLevelBadge($riskScore) {
    if ($riskScore >= 70) {
        return '<span class="badge bg-danger"><i class="bi bi-exclamation-circle-fill"></i> High Risk</span>';
    } elseif ($riskScore >= 40) {
        return '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill"></i> Medium Risk</span>';
    } else {
        return '<span class="badge bg-info"><i class="bi bi-info-circle-fill"></i> Low Risk</span>';
    }
}

function getRiskScoreColor($riskScore) {
    if ($riskScore >= 70) {
        return '#dc3545'; // Red
    } elseif ($riskScore >= 40) {
        return '#ffc107'; // Yellow
    } else {
        return '#0dcaf0'; // Cyan
    }
}

function getFlagTypeBadge($flagType) {
    $badgeMap = [
        'rapid_withdrawal' => ['bg-danger', '<i class="bi bi-lightning-charge"></i> Rapid Withdrawal'],
        'multiple_accounts_same_ip' => ['bg-warning text-dark', '<i class="bi bi-diagram-3"></i> Multiple Accounts (Same IP)'],
        'unusual_trading_pattern' => ['bg-secondary', '<i class="bi bi-graph-up"></i> Unusual Trading Pattern'],
        'balance_adjustment_alert' => ['bg-info', '<i class="bi bi-cash-coin"></i> Balance Adjustment Alert']
    ];
    
    if (isset($badgeMap[$flagType])) {
        return sprintf(
            '<span class="badge %s">%s</span>',
            $badgeMap[$flagType][0],
            $badgeMap[$flagType][1]
        );
    }
    
    return '<span class="badge bg-secondary">' . e($flagType) . '</span>';
}

function getFlagDetailedInfo($flag) {
    $flagType = $flag['flag_type'] ?? 'unknown';
    $details = $flag['details'] ?? [];
    
    // Parse details if it's a JSON string
    if (is_string($details)) {
        $details = json_decode($details, true) ?? [];
    }
    
    $html = '<div class="flag-details-info">';
    
    switch ($flagType) {
        case 'rapid_withdrawal':
            $html .= '<div class="alert alert-danger mb-3"><strong><i class="bi bi-lightning-charge"></i> Rapid Withdrawal Alert</strong></div>';
            $html .= '<dl class="row">';
            $html .= '<dt class="col-sm-4">Withdrawals Count:</dt>';
            $html .= '<dd class="col-sm-8"><strong>' . e($details['withdrawal_count'] ?? 'N/A') . '</strong> withdrawals in short timeframe</dd>';
            $html .= '<dt class="col-sm-4">Time Window:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['time_window'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Total Amount:</dt>';
            $html .= '<dd class="col-sm-8"><strong>$' . number_format($details['total_amount'] ?? 0, 2) . '</strong></dd>';
            $html .= '<dt class="col-sm-4">Average Withdrawal:</dt>';
            $html .= '<dd class="col-sm-8">$' . number_format($details['average_amount'] ?? 0, 2) . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'multiple_accounts_same_ip':
            $html .= '<div class="alert alert-warning mb-3"><strong><i class="bi bi-diagram-3"></i> Multiple Accounts from Same IP</strong></div>';
            $html .= '<dl class="row">';
            $html .= '<dt class="col-sm-4">IP Address:</dt>';
            $html .= '<dd class="col-sm-8"><code>' . e($details['ip_address'] ?? 'N/A') . '</code></dd>';
            $html .= '<dt class="col-sm-4">Account Count:</dt>';
            $html .= '<dd class="col-sm-8"><strong>' . e($details['account_count'] ?? 'N/A') . '</strong> accounts</dd>';
            $html .= '<dt class="col-sm-4">First Signup:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['first_signup'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Last Signup:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['last_signup'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Location:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['location'] ?? 'N/A') . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'unusual_trading_pattern':
            $html .= '<div class="alert alert-secondary mb-3"><strong><i class="bi bi-graph-up"></i> Unusual Trading Pattern Detected</strong></div>';
            $html .= '<dl class="row">';
            $html .= '<dt class="col-sm-4">Pattern Type:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['pattern_type'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Volume Spike:</dt>';
            $html .= '<dd class="col-sm-8"><strong>' . e($details['volume_spike'] ?? 'N/A') . '%</strong></dd>';
            $html .= '<dt class="col-sm-4">Win Rate:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['win_rate'] ?? 'N/A') . '%</dd>';
            $html .= '<dt class="col-sm-4">ROI:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['roi'] ?? 'N/A') . '%</dd>';
            $html .= '<dt class="col-sm-4">Trades (Last 24h):</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['trades_count'] ?? 'N/A') . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'balance_adjustment_alert':
            $html .= '<div class="alert alert-info mb-3"><strong><i class="bi bi-cash-coin"></i> Balance Adjustment Alert</strong></div>';
            $html .= '<dl class="row">';
            $html .= '<dt class="col-sm-4">Adjustment Amount:</dt>';
            $html .= '<dd class="col-sm-8"><strong>$' . number_format($details['adjustment_amount'] ?? 0, 2) . '</strong></dd>';
            $html .= '<dt class="col-sm-4">Adjustment Type:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['adjustment_type'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Threshold Exceeded:</dt>';
            $html .= '<dd class="col-sm-8">$' . number_format($details['threshold'] ?? 0, 2) . '</dd>';
            $html .= '<dt class="col-sm-4">Reason Given:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['reason'] ?? 'N/A') . '</dd>';
            $html .= '</dl>';
            break;
            
        default:
            $html .= '<div class="alert alert-secondary mb-0">Additional details not available for this flag type.</div>';
    }
    
    $html .= '</div>';
    return $html;
}

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/suspicious-activity.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
    <div class="flex-grow-1">
        <h1 class="mb-0">Suspicious Activity Flag</h1>
        <small class="text-muted">#<?php echo e($flag['id']); ?></small>
    </div>
</div>

<div class="row mb-4">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- Flag Status and Risk Score Card -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Flag Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Flag Type</label>
                            <div><?php echo getFlagTypeBadge($flag['flag_type'] ?? 'unknown'); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Status</label>
                            <div>
                                <span class="badge 
                                    <?php 
                                        $s = $flag['status'] ?? 'pending';
                                        if ($s === 'escalated') echo 'bg-danger';
                                        elseif ($s === 'dismissed') echo 'bg-secondary';
                                        else echo 'bg-warning text-dark';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($s)); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Risk Score Display -->
                <div class="mb-4">
                    <label class="form-label text-muted small">Risk Score</label>
                    <div class="d-flex align-items-center gap-3">
                        <div style="flex: 1;">
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar" 
                                     style="width: <?php echo ($flag['risk_score'] ?? 0); ?>%; background-color: <?php echo getRiskScoreColor($flag['risk_score'] ?? 0); ?>; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;"
                                     role="progressbar">
                                    <?php echo e($flag['risk_score'] ?? 0); ?>/100
                                </div>
                            </div>
                        </div>
                        <div style="min-width: 200px;">
                            <?php echo getRiskLevelBadge($flag['risk_score'] ?? 0); ?>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Created</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($flag['created_at'] ?? date('Y-m-d')))); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Last Updated</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($flag['updated_at'] ?? $flag['created_at'] ?? date('Y-m-d')))); ?></div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($flag['reviewed_at'])): ?>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Reviewed By</label>
                            <div>
                                <?php echo e($flag['reviewed_by_admin']['first_name'] ?? 'Admin'); ?> 
                                <?php echo e($flag['reviewed_by_admin']['last_name'] ?? ''); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Reviewed At</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($flag['reviewed_at'] ?? date('Y-m-d')))); ?></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Flag Details Card -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-list-check"></i> Flag Details</h5>
            </div>
            <div class="card-body">
                <?php echo getFlagDetailedInfo($flag); ?>
            </div>
        </div>

        <!-- Action Buttons (if pending) -->
        <?php if (($flag['status'] ?? '') === 'pending'): ?>
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-warning btn-lg" data-bs-toggle="modal" data-bs-target="#dismissModal">
                        <i class="bi bi-check-circle"></i> Dismiss Flag
                    </button>
                    <button type="button" class="btn btn-danger btn-lg" data-bs-toggle="modal" data-bs-target="#escalateModal">
                        <i class="bi bi-arrow-up-circle"></i> Escalate Flag
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Flagged User Card -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-person-circle"></i> Flagged User</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label text-muted small">Name</label>
                    <div class="fw-bold">
                        <a href="<?php echo url('admin/user-detail.php?id=' . ($userId ?? 0)); ?>" 
                           class="text-decoration-none">
                            <?php echo e($user['first_name'] ?? 'N/A'); ?> 
                            <?php echo e($user['last_name'] ?? ''); ?>
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small">Email</label>
                    <div>
                        <a href="mailto:<?php echo e($user['email'] ?? ''); ?>">
                            <?php echo e($user['email'] ?? 'N/A'); ?>
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small">User ID</label>
                    <div>
                        <code>#<?php echo e($userId); ?></code>
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label text-muted small">Username</label>
                    <div>
                        <code><?php echo e($user['username'] ?? 'N/A'); ?></code>
                    </div>
                </div>
            </div>
            <div class="card-body border-top">
                <a href="<?php echo url('admin/user-detail.php?id=' . ($userId ?? 0)); ?>" 
                   class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-arrow-right"></i> View User Profile
                </a>
            </div>
        </div>

        <!-- Risk Overview Card -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-speedometer2"></i> Risk Overview</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label text-muted small mb-0">Current Risk Score</label>
                        <strong class="text-dark" style="font-size: 1.2em;"><?php echo e($flag['risk_score'] ?? 0); ?>/100</strong>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" 
                             style="width: <?php echo ($flag['risk_score'] ?? 0); ?>%; background-color: <?php echo getRiskScoreColor($flag['risk_score'] ?? 0); ?>;"
                             role="progressbar">
                        </div>
                    </div>
                </div>

                <div class="text-center p-3 rounded" 
                     style="background-color: <?php echo getRiskScoreColor($flag['risk_score'] ?? 0); ?>20;">
                    <?php echo getRiskLevelBadge($flag['risk_score'] ?? 0); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dismiss Modal -->
<div class="modal fade" id="dismissModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/api/suspicious-activity-actions.php'); ?>" id="dismissForm">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-check-circle"></i> Dismiss Flag</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="dismiss">
                    <input type="hidden" name="flag_id" value="<?php echo e($flagId); ?>">
                    
                    <div class="alert alert-warning">
                        <strong><i class="bi bi-info-circle"></i> Dismissing this flag</strong><br>
                        You're marking this suspicious activity flag as a false positive. This action will be logged in the audit trail.
                    </div>
                    
                    <div class="mb-3">
                        <label for="dismissReason" class="form-label">Dismissal Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="dismissReason" name="reason" rows="4" 
                                  placeholder="Explain why this flag is being dismissed (e.g., 'Legitimate business transaction', 'False positive - known pattern')..." 
                                  required></textarea>
                        <small class="text-muted">Be specific - this helps improve detection algorithms.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Dismiss Flag</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Escalate Modal -->
<div class="modal fade" id="escalateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/api/suspicious-activity-actions.php'); ?>" id="escalateForm">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-arrow-up-circle"></i> Escalate Flag</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="escalate">
                    <input type="hidden" name="flag_id" value="<?php echo e($flagId); ?>">
                    
                    <div class="alert alert-danger">
                        <strong><i class="bi bi-exclamation-circle-fill"></i> Critical Action</strong><br>
                        Escalating this flag will require immediate attention and investigation. Consider blocking the account.
                    </div>
                    
                    <div class="mb-3">
                        <label for="escalateReason" class="form-label">Escalation Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="escalateReason" name="reason" rows="4" 
                                  placeholder="Explain why this flag requires escalation (e.g., 'Confirmed fraudulent activity', 'Severe risk - recommend account suspension')..." 
                                  required></textarea>
                        <small class="text-muted">Provide detailed information for the investigation team.</small>
                    </div>

                    <div class="alert alert-light border">
                        <strong class="text-muted">Recommended Next Steps:</strong>
                        <ul class="mb-0 mt-2 small">
                            <li>Suspend the user account pending investigation</li>
                            <li>Freeze all pending withdrawals</li>
                            <li>Contact user for verification</li>
                            <li>Review transaction history</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Escalate Flag</button>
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
