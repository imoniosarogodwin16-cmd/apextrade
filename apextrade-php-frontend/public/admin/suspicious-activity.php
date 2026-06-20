<?php
/**
 * Suspicious Activity Dashboard Page
 * 
 * Task 14.1: Suspicious Activity Detection Dashboard
 * - Display suspicious activity flags from API endpoint /admin/reports/suspicious-activity
 * - Show flag type badges for different fraud detection types
 * - Display risk scores color-coded (high=red, medium=yellow, low=green)
 * - Status tabs: Pending | Dismissed | Escalated | All
 * - Sort by risk score descending by default
 * - View Details button → suspicious-activity-detail.php
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'suspicious-activity';
$pageTitle = 'Suspicious Activity - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$status = $_GET['status'] ?? 'pending';
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'status' => $status ?: null,
    'page' => $page,
    'per_page' => 20,
    'sort_by' => 'risk_score',
    'sort_direction' => 'desc'
];

$apiFilters = array_filter($apiFilters, fn($v) => $v !== null);

// Fetch suspicious activity flags from API
$flagsResponse = $api->getSuspiciousActivityFlags($apiFilters);
$flags = $flagsResponse['data'] ?? [];
$pagination = $flagsResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load suspicious activity flags: ' . $api->getLastError());
}

// Helper function to determine risk level color and label
function getRiskLevelBadge($riskScore) {
    if ($riskScore >= 70) {
        return '<span class="badge bg-danger"><i class="bi bi-exclamation-circle-fill"></i> High Risk</span>';
    } elseif ($riskScore >= 40) {
        return '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill"></i> Medium Risk</span>';
    } else {
        return '<span class="badge bg-info"><i class="bi bi-info-circle-fill"></i> Low Risk</span>';
    }
}

// Helper function to get risk score color
function getRiskScoreColor($riskScore) {
    if ($riskScore >= 70) {
        return '#dc3545'; // Red
    } elseif ($riskScore >= 40) {
        return '#ffc107'; // Yellow
    } else {
        return '#0dcaf0'; // Cyan
    }
}

// Helper function to get flag type badge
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

// Helper function to get detailed flag information based on flag type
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
            $html .= '<div class="alert alert-danger mb-2"><strong>Rapid Withdrawal Alert</strong></div>';
            $html .= '<dl class="row small">';
            $html .= '<dt class="col-sm-4">Withdrawals Count:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['withdrawal_count'] ?? 'N/A') . ' in short timeframe</dd>';
            $html .= '<dt class="col-sm-4">Time Window:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['time_window'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Total Amount:</dt>';
            $html .= '<dd class="col-sm-8">$' . number_format($details['total_amount'] ?? 0, 2) . '</dd>';
            $html .= '<dt class="col-sm-4">Avg Withdrawal:</dt>';
            $html .= '<dd class="col-sm-8">$' . number_format($details['average_amount'] ?? 0, 2) . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'multiple_accounts_same_ip':
            $html .= '<div class="alert alert-warning mb-2"><strong>Multiple Accounts from Same IP</strong></div>';
            $html .= '<dl class="row small">';
            $html .= '<dt class="col-sm-4">IP Address:</dt>';
            $html .= '<dd class="col-sm-8"><code>' . e($details['ip_address'] ?? 'N/A') . '</code></dd>';
            $html .= '<dt class="col-sm-4">Account Count:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['account_count'] ?? 'N/A') . ' accounts</dd>';
            $html .= '<dt class="col-sm-4">First Signup:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['first_signup'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Last Signup:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['last_signup'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Location:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['location'] ?? 'N/A') . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'unusual_trading_pattern':
            $html .= '<div class="alert alert-secondary mb-2"><strong>Unusual Trading Pattern Detected</strong></div>';
            $html .= '<dl class="row small">';
            $html .= '<dt class="col-sm-4">Pattern Type:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['pattern_type'] ?? 'N/A') . '</dd>';
            $html .= '<dt class="col-sm-4">Volume Spike:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['volume_spike'] ?? 'N/A') . '%</dd>';
            $html .= '<dt class="col-sm-4">Win Rate:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['win_rate'] ?? 'N/A') . '%</dd>';
            $html .= '<dt class="col-sm-4">ROI:</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['roi'] ?? 'N/A') . '%</dd>';
            $html .= '<dt class="col-sm-4">Trades (Last 24h):</dt>';
            $html .= '<dd class="col-sm-8">' . e($details['trades_count'] ?? 'N/A') . '</dd>';
            $html .= '</dl>';
            break;
            
        case 'balance_adjustment_alert':
            $html .= '<div class="alert alert-info mb-2"><strong>Balance Adjustment Alert</strong></div>';
            $html .= '<dl class="row small">';
            $html .= '<dt class="col-sm-4">Adjustment Amount:</dt>';
            $html .= '<dd class="col-sm-8">$' . number_format($details['adjustment_amount'] ?? 0, 2) . '</dd>';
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

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Suspicious Activity Dashboard</h1>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card border-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-muted">Pending Flags</h6>
                        <h3 class="mb-0">
                            <?php 
                                $pendingResp = $api->getSuspiciousActivityFlags(['status' => 'pending', 'per_page' => 1]);
                                echo isset($pendingResp['meta']['total']) ? $pendingResp['meta']['total'] : 0;
                            ?>
                        </h3>
                    </div>
                    <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 2.5rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-muted">Escalated</h6>
                        <h3 class="mb-0">
                            <?php 
                                $escalatedResp = $api->getSuspiciousActivityFlags(['status' => 'escalated', 'per_page' => 1]);
                                echo isset($escalatedResp['meta']['total']) ? $escalatedResp['meta']['total'] : 0;
                            ?>
                        </h3>
                    </div>
                    <i class="bi bi-arrow-up-circle-fill text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-muted">Dismissed</h6>
                        <h3 class="mb-0">
                            <?php 
                                $dismissedResp = $api->getSuspiciousActivityFlags(['status' => 'dismissed', 'per_page' => 1]);
                                echo isset($dismissedResp['meta']['total']) ? $dismissedResp['meta']['total'] : 0;
                            ?>
                        </h3>
                    </div>
                    <i class="bi bi-check-circle-fill text-info" style="font-size: 2.5rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'pending' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/suspicious-activity.php?status=pending'); ?>">
            <i class="bi bi-hourglass-split"></i> Pending
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'escalated' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/suspicious-activity.php?status=escalated'); ?>">
            <i class="bi bi-arrow-up-circle"></i> Escalated
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === 'dismissed' ? 'active' : ''; ?>" 
           href="<?php echo url('admin/suspicious-activity.php?status=dismissed'); ?>">
            <i class="bi bi-check-circle"></i> Dismissed
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status === '' || ($status !== 'pending' && $status !== 'escalated' && $status !== 'dismissed') ? 'active' : ''; ?>" 
           href="<?php echo url('admin/suspicious-activity.php'); ?>">
            <i class="bi bi-list"></i> All
        </a>
    </li>
</ul>

<!-- Suspicious Activity Table -->
<div class="card">
    <div class="card-body table-responsive">
        <?php if (empty($flags)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No suspicious activity flags found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;"></th>
                        <th>User</th>
                        <th>Flag Type</th>
                        <th>Risk Score</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($flags as $flag): ?>
                        <tr class="expandable-row" data-flag-id="<?php echo e($flag['id']); ?>">
                            <td style="text-align: center;">
                                <button class="btn btn-sm btn-outline-secondary expand-toggle" type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#details-<?php echo e($flag['id']); ?>" 
                                        aria-expanded="false" 
                                        aria-controls="details-<?php echo e($flag['id']); ?>">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                            </td>
                            <td>
                                <strong><?php echo e($flag['user']['first_name'] ?? $flag['user']['email'] ?? 'N/A'); ?></strong>
                                <br><small class="text-muted">#<?php echo e($flag['user_id']); ?></small>
                            </td>
                            <td>
                                <?php echo getFlagTypeBadge($flag['flag_type'] ?? 'unknown'); ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div style="flex: 1; margin-right: 10px;">
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar" 
                                                 style="width: <?php echo ($flag['risk_score'] ?? 0); ?>%; background-color: <?php echo getRiskScoreColor($flag['risk_score'] ?? 0); ?>;" 
                                                 role="progressbar">
                                            </div>
                                        </div>
                                    </div>
                                    <strong><?php echo e($flag['risk_score'] ?? 0); ?></strong>
                                </div>
                                <?php echo getRiskLevelBadge($flag['risk_score'] ?? 0); ?>
                            </td>
                            <td>
                                <small class="text-muted" style="max-width: 200px; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?php echo e(substr($flag['details'] ?? '', 0, 100)); ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $s = $flag['status'] ?? 'pending';
                                        if ($s === 'escalated') echo 'bg-danger';
                                        elseif ($s === 'dismissed') echo 'bg-secondary';
                                        else echo 'bg-warning text-dark';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($flag['status'] ?? 'pending')); ?>
                                </span>
                            </td>
                            <td><?php echo e(date('M dd, Y H:i', strtotime($flag['created_at'] ?? date('Y-m-d')))); ?></td>
                            <td>
                                <a href="<?php echo url('admin/suspicious-activity-detail.php?id=' . $flag['id']); ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <!-- Expandable Details Row -->
                        <tr class="collapse-row">
                            <td colspan="8">
                                <div class="collapse" id="details-<?php echo e($flag['id']); ?>">
                                    <div class="card card-body bg-light border-0">
                                        <h6 class="mb-3">
                                            <i class="bi bi-info-circle"></i>
                                            Flag Details for <?php echo getFlagTypeBadge($flag['flag_type'] ?? 'unknown'); ?>
                                        </h6>
                                        <?php echo getFlagDetailedInfo($flag); ?>
                                    </div>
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
                    <a class="page-link" href="<?php echo url('admin/suspicious-activity.php?' . http_build_query(array_merge($_GET, ['page' => 1]))); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/suspicious-activity.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1]))); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/suspicious-activity.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1]))); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/suspicious-activity.php?' . http_build_query(array_merge($_GET, ['page' => $pagination['last_page']]))); ?>">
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
