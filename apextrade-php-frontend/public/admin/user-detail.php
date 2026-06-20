<?php
/**
 * User Detail Page
 * 
 * Task 1.2: User Account Actions (suspend/ban/reactivate)
 * Task 1.3: Transaction & Trade History
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'users';
$pageTitle = 'User Details - ApexTrade Admin';

// Get user ID from query parameter
$userId = (int)($_GET['id'] ?? 0);

if ($userId <= 0) {
    Session::set('error', 'Invalid user ID');
    header('Location: ' . url('admin/users.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch user details
$user = $api->getUser($userId);

if (!$user || $api->hasError()) {
    Session::set('error', 'Failed to load user: ' . $api->getLastError());
    header('Location: ' . url('admin/users.php'));
    exit;
}

$userData = $user['data'] ?? $user;

// Fetch transaction history (page 1, 10 per page)
$transactionsPage = (int)($_GET['transactions_page'] ?? 1);
$transactionsResponse = $api->getUserTransactions($userId, $transactionsPage, 10);
$transactions = $transactionsResponse['data'] ?? [];
$transactionsPagination = $transactionsResponse['meta'] ?? [];

// Fetch trade history (page 1, 10 per page)
$tradesPage = (int)($_GET['trades_page'] ?? 1);
$tradesResponse = $api->getUserTrades($userId, $tradesPage, 10);
$trades = $tradesResponse['data'] ?? [];
$tradesPagination = $tradesResponse['meta'] ?? [];

// Get counts for sidebar badges
$deposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingDepositsCount = $deposits['meta']['total'] ?? 0;
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
    <div>
        <h1 class="mb-0">
            <?php echo e($userData['first_name'] ?? 'N/A'); ?> 
            <?php echo e($userData['last_name'] ?? ''); ?>
        </h1>
        <small class="text-muted">#<?php echo e($userData['id']); ?></small>
    </div>
</div>

<!-- User Info Cards -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Account Information</h5>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><code><?php echo e($userData['email']); ?></code></dd>
                    
                    <dt class="col-sm-4">Username</dt>
                    <dd class="col-sm-8"><code><?php echo e($userData['username'] ?? 'N/A'); ?></code></dd>
                    
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8"><?php echo e($userData['phone'] ?? 'Not set'); ?></dd>
                    
                    <dt class="col-sm-4">Country</dt>
                    <dd class="col-sm-8"><?php echo e($userData['country'] ?? 'Not set'); ?></dd>
                    
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge 
                            <?php 
                                if (($userData['status'] ?? 'active') === 'banned') echo 'bg-danger';
                                elseif (($userData['status'] ?? 'active') === 'suspended') echo 'bg-warning text-dark';
                                else echo 'bg-success';
                            ?>
                        ">
                            <?php echo e(ucfirst($userData['status'] ?? 'active')); ?>
                        </span>
                    </dd>
                    
                    <dt class="col-sm-4">Balance</dt>
                    <dd class="col-sm-8"><strong>$<?php echo e(number_format($userData['balance'] ?? 0, 2)); ?></strong></dd>
                    
                    <dt class="col-sm-4">Joined</dt>
                    <dd class="col-sm-8"><?php echo e(date('M d, Y H:i', strtotime($userData['created_at'] ?? date('Y-m-d')))); ?></dd>
                </dl>
            </div>
        </div>
    </div>
    
    <!-- Account Actions -->
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Account Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-2">
                    <?php if (($userData['status'] ?? 'active') === 'active'): ?>
                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#suspendModal">
                            <i class="bi bi-pause-circle"></i> Suspend Account
                        </button>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#banModal">
                            <i class="bi bi-x-circle"></i> Ban Account
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#reactivateModal">
                            <i class="bi bi-check-circle"></i> Reactivate Account
                        </button>
                    <?php endif; ?>
                    
                    <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Users
                    </a>
                </div>
                
                <?php if (($userData['status'] ?? 'active') !== 'active'): ?>
                    <hr class="my-3">
                    <small class="text-muted">
                        <strong>Suspension Reason:</strong><br>
                        <?php echo e($userData['suspension_reason'] ?? 'N/A'); ?><br><br>
                        <strong>Suspended Since:</strong><br>
                        <?php echo e(isset($userData['suspended_at']) ? date('M d, Y H:i', strtotime($userData['suspended_at'])) : 'N/A'); ?>
                    </small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<!-- Transactions Section -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-arrow-left-right"></i> Transaction History</h5>
    </div>
    <div class="card-body table-responsive">
        <?php if (empty($transactions)): ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No transactions found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Cryptocurrency</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><code><?php echo e($txn['id']); ?></code></td>
                            <td>
                                <span class="badge <?php echo ($txn['type'] ?? '') === 'deposit' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo e(ucfirst($txn['type'] ?? 'N/A')); ?>
                                </span>
                            </td>
                            <td><?php echo e($txn['amount'] ?? 0); ?></td>
                            <td><code><?php echo e($txn['cryptocurrency'] ?? $txn['crypto_asset'] ?? 'N/A'); ?></code></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        $status = $txn['status'] ?? 'pending';
                                        if ($status === 'approved') echo 'bg-success';
                                        elseif ($status === 'rejected') echo 'bg-danger';
                                        else echo 'bg-warning text-dark';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($status)); ?>
                                </span>
                            </td>
                            <td><?php echo e(date('M d, Y H:i', strtotime($txn['created_at'] ?? date('Y-m-d')))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <!-- Transactions Pagination -->
    <?php if (isset($transactionsPagination['last_page']) && $transactionsPagination['last_page'] > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination pagination-sm mb-0 justify-content-center">
                    <?php if ($transactionsPagination['current_page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo url('admin/user-detail.php?id=' . $userId . '&transactions_page=' . ($transactionsPagination['current_page'] - 1)); ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="page-item active">
                        <span class="page-link"><?php echo $transactionsPagination['current_page']; ?> / <?php echo $transactionsPagination['last_page']; ?></span>
                    </li>
                    
                    <?php if ($transactionsPagination['current_page'] < $transactionsPagination['last_page']): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo url('admin/user-detail.php?id=' . $userId . '&transactions_page=' . ($transactionsPagination['current_page'] + 1)); ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Trades Section -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Trade History</h5>
    </div>
    <div class="card-body table-responsive">
        <?php if (empty($trades)): ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No trades found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pair</th>
                        <th>Side</th>
                        <th>Volume</th>
                        <th>Price</th>
                        <th>Profit/Loss</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trades as $trade): ?>
                        <tr>
                            <td><code><?php echo e($trade['pair'] ?? 'N/A'); ?></code></td>
                            <td>
                                <span class="badge <?php echo ($trade['side'] ?? '') === 'buy' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo e(ucfirst($trade['side'] ?? 'N/A')); ?>
                                </span>
                            </td>
                            <td><?php echo e(number_format($trade['volume'] ?? 0, 4)); ?></td>
                            <td>$<?php echo e(number_format($trade['price'] ?? 0, 2)); ?></td>
                            <td>
                                <strong class="<?php echo (($trade['profit_loss'] ?? 0) >= 0) ? 'text-success' : 'text-danger'; ?>">
                                    $<?php echo e(number_format($trade['profit_loss'] ?? 0, 2)); ?>
                                </strong>
                            </td>
                            <td><?php echo e(date('M d, Y H:i', strtotime($trade['created_at'] ?? date('Y-m-d')))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <!-- Trades Pagination -->
    <?php if (isset($tradesPagination['last_page']) && $tradesPagination['last_page'] > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination pagination-sm mb-0 justify-content-center">
                    <?php if ($tradesPagination['current_page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo url('admin/user-detail.php?id=' . $userId . '&trades_page=' . ($tradesPagination['current_page'] - 1)); ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="page-item active">
                        <span class="page-link"><?php echo $tradesPagination['current_page']; ?> / <?php echo $tradesPagination['last_page']; ?></span>
                    </li>
                    
                    <?php if ($tradesPagination['current_page'] < $tradesPagination['last_page']): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo url('admin/user-detail.php?id=' . $userId . '&trades_page=' . ($tradesPagination['current_page'] + 1)); ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>


<!-- Balance Adjustments Card (Task 4.1) -->
<div class="card mb-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Balance Adjustments</h5>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#balanceAdjustmentModal">
                <i class="bi bi-plus-circle"></i> Adjust Balance
            </button>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Manually adjust user balance for error corrections or special cases. All adjustments are logged for audit purposes.</p>
        
        <div id="balanceAdjustmentHistory">
            <!-- Balance adjustment history will be loaded here via JavaScript -->
            <div class="text-center text-muted py-4">
                <small>No balance adjustments found.</small>
            </div>
        </div>
    </div>
</div>


<!-- Modals for Actions -->

<!-- Suspend Modal -->
<div class="modal fade" id="suspendModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/user-actions.php'); ?>" class="user-action-form">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-pause-circle"></i> Suspend Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="suspend">
                    <input type="hidden" name="user_id" value="<?php echo e($userId); ?>">
                    
                    <div class="mb-3">
                        <label for="suspendReason" class="form-label">Reason for Suspension <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="suspendReason" name="reason" rows="4" 
                                  placeholder="Enter the reason for suspending this account..." required></textarea>
                        <small class="text-muted">This reason will be recorded in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <span class="submit-text">Suspend Account</span>
                        <span class="spinner-border spinner-border-sm ms-2" style="display: none;"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Ban Modal -->
<div class="modal fade" id="banModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/user-actions.php'); ?>" class="user-action-form">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-x-circle"></i> Ban Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="ban">
                    <input type="hidden" name="user_id" value="<?php echo e($userId); ?>">
                    
                    <div class="alert alert-danger">
                        <strong>Warning!</strong> Banning this account will prevent them from logging in and performing any platform activities.
                    </div>
                    
                    <div class="mb-3">
                        <label for="banReason" class="form-label">Reason for Ban <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="banReason" name="reason" rows="4" 
                                  placeholder="Enter the reason for banning this account..." required></textarea>
                        <small class="text-muted">This reason will be recorded in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <span class="submit-text">Ban Account</span>
                        <span class="spinner-border spinner-border-sm ms-2" style="display: none;"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reactivate Modal -->
<div class="modal fade" id="reactivateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('admin/user-actions.php'); ?>" class="user-action-form">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check-circle"></i> Reactivate Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reactivate">
                    <input type="hidden" name="user_id" value="<?php echo e($userId); ?>">
                    
                    <p>Are you sure you want to reactivate this account? The user will be able to log in and access their account again.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <span class="submit-text">Reactivate Account</span>
                        <span class="spinner-border spinner-border-sm ms-2" style="display: none;"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Balance Adjustment Modal (Task 4.1) -->
<div class="modal fade" id="balanceAdjustmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="balanceAdjustmentForm">
                <?php echo csrf_field(); ?>
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="bi bi-cash-coin"></i> Adjust Balance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?php echo e($userId); ?>">
                    
                    <div class="mb-3">
                        <label for="balanceAdjCrypto" class="form-label">Cryptocurrency <span class="text-danger">*</span></label>
                        <select class="form-select" id="balanceAdjCrypto" name="cryptocurrency" required>
                            <option value="">Select cryptocurrency...</option>
                            <option value="BTC">Bitcoin (BTC)</option>
                            <option value="ETH">Ethereum (ETH)</option>
                            <option value="USDT">Tether (USDT)</option>
                            <option value="USDC">USD Coin (USDC)</option>
                            <option value="BNB">Binance Coin (BNB)</option>
                            <option value="XRP">Ripple (XRP)</option>
                            <option value="SOL">Solana (SOL)</option>
                            <option value="ADA">Cardano (ADA)</option>
                        </select>
                        <small class="text-muted">Choose the cryptocurrency to adjust.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="balanceAdjAmount" class="form-label">Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">+/-</span>
                            <input type="number" step="0.00000001" class="form-control" id="balanceAdjAmount" 
                                   name="amount" placeholder="e.g., 100 or -50" required>
                        </div>
                        <small class="text-muted">Use positive for credit (+) or negative for debit (-).</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="balanceAdjReason" class="form-label">Reason for Adjustment <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="balanceAdjReason" name="reason" rows="4" 
                                  placeholder="Explain why this adjustment is necessary..." required></textarea>
                        <small class="text-muted">Mandatory. This will be recorded in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-info" onclick="confirmBalanceAdjustment(event)">
                        <span class="submit-text">Adjust Balance</span>
                        <span class="spinner-border spinner-border-sm ms-2" style="display: none;"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle user action form submissions
document.querySelectorAll('.user-action-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const submitText = submitBtn.querySelector('.submit-text');
        const spinner = submitBtn.querySelector('.spinner-border');
        
        // Disable button and show spinner
        submitBtn.disabled = true;
        submitText.style.display = 'none';
        spinner.style.display = 'inline-block';
        
        // Form will submit normally after a brief delay to show the spinner
    });
});

// Balance Adjustment (Task 4.1)
function confirmBalanceAdjustment(event) {
    event.preventDefault();
    
    const form = document.getElementById('balanceAdjustmentForm');
    const cryptocurrency = document.getElementById('balanceAdjCrypto').value;
    const amount = parseFloat(document.getElementById('balanceAdjAmount').value);
    const reason = document.getElementById('balanceAdjReason').value;
    
    // Validate inputs
    if (!cryptocurrency || !amount || !reason) {
        alert('Please fill in all required fields.');
        return;
    }
    
    // Show confirmation dialog
    const action = amount > 0 ? 'credit' : 'debit';
    const message = `Are you sure you want to ${action} ${Math.abs(amount)} ${cryptocurrency} to this user's account?\\n\\nReason: ${reason}`;
    
    if (confirm(message)) {
        submitBalanceAdjustment();
    }
}

async function submitBalanceAdjustment() {
    const form = document.getElementById('balanceAdjustmentForm');
    const submitBtn = form.querySelector('button[type="button"]');
    const submitText = submitBtn.querySelector('.submit-text');
    const spinner = submitBtn.querySelector('.spinner-border');
    const userId = <?php echo $userId; ?>;
    
    const cryptocurrency = document.getElementById('balanceAdjCrypto').value;
    const amount = parseFloat(document.getElementById('balanceAdjAmount').value);
    const reason = document.getElementById('balanceAdjReason').value;
    
    // Show loading state
    submitBtn.disabled = true;
    submitText.style.display = 'none';
    spinner.style.display = 'inline-block';
    
    try {
        const response = await fetch(`/api/v1/admin/users/${userId}/adjust-balance`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('input[name="<?php echo csrf_token_name(); ?>"]')?.value || ''
            },
            body: JSON.stringify({
                cryptocurrency: cryptocurrency,
                amount: amount,
                reason: reason
            })
        });
        
        if (!response.ok) {
            throw new Error('Failed to adjust balance');
        }
        
        const data = await response.json();
        
        // Close modal and show success message
        const modal = bootstrap.Modal.getInstance(document.getElementById('balanceAdjustmentModal'));
        modal.hide();
        
        // Reset form
        form.reset();
        
        // Show success toast
        showToast('Balance adjusted successfully', 'success');
        
        // Reload page to show updated balance
        setTimeout(() => {
            location.reload();
        }, 1500);
        
    } catch (error) {
        console.error('Error:', error);
        showToast('Failed to adjust balance: ' + error.message, 'danger');
    } finally {
        // Restore button state
        submitBtn.disabled = false;
        submitText.style.display = 'inline';
        spinner.style.display = 'none';
    }
}

// Show toast notification
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center border-0 text-white bg-${type}`;
    toast.role = 'alert';
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove toast after it's hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    document.body.appendChild(container);
    return container;
}
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
