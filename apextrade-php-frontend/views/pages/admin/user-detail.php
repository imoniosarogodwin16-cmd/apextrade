<?php
/**
 * Task 1.2 & 1.3: User Detail Page - Actions and History
 */
?>
<div class="container mt-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="page-title">User Details: <?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></h1>
        <a href="/admin/users" class="btn btn-secondary">← Back to Users</a>
    </div>

    <?php if (Session::hasFlash('success')): ?>
        <div class="alert alert-success mb-4"><?= Session::flash('success') ?></div>
    <?php endif; ?>
    
    <?php if (Session::hasFlash('error')): ?>
        <div class="alert alert-error mb-4"><?= Session::flash('error') ?></div>
    <?php endif; ?>

    <!-- User Info Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Basic Info -->
        <div class="auth-card">
            <h2 class="text-xl font-bold mb-4">User Information</h2>
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-600">ID</span>
                    <p class="font-mono"><?= e($user['id']) ?></p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Email</span>
                    <p><?= e($user['email']) ?></p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Username</span>
                    <p><?= e($user['username'] ?? 'N/A') ?></p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Phone</span>
                    <p><?= e($user['phone'] ?? 'N/A') ?></p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Country</span>
                    <p><?= e($user['country'] ?? 'N/A') ?></p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Role</span>
                    <p>
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?= ($user['is_admin'] ?? false) ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                            <?= ($user['is_admin'] ?? false) ? 'Administrator' : 'User' ?>
                        </span>
                    </p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-600">Joined</span>
                    <p><?= isset($user['created_at']) ? date('M d, Y H:i', strtotime($user['created_at'])) : 'N/A' ?></p>
                </div>
            </div>
        </div>

        <!-- Status Info -->
        <div class="auth-card">
            <h2 class="text-xl font-bold mb-4">Account Status</h2>
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-600">Status</span>
                    <p>
                        <span class="px-3 py-1 text-sm rounded-full font-semibold
                            <?php
                                $status = strtolower($user['status'] ?? 'active');
                                if ($status === 'active') echo 'bg-green-100 text-green-700';
                                elseif ($status === 'suspended') echo 'bg-yellow-100 text-yellow-700';
                                elseif ($status === 'banned') echo 'bg-red-100 text-red-700';
                                else echo 'bg-gray-100 text-gray-700';
                            ?>
                        ">
                            <?= ucfirst(e($status)) ?>
                        </span>
                    </p>
                </div>

                <?php if (!empty($user['suspension_reason'])): ?>
                    <div>
                        <span class="text-sm font-medium text-gray-600">Suspension Reason</span>
                        <p class="text-red-700"><?= e($user['suspension_reason']) ?></p>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-600">Suspended At</span>
                        <p><?= isset($user['suspended_at']) ? date('M d, Y H:i', strtotime($user['suspended_at'])) : 'N/A' ?></p>
                    </div>
                <?php endif; ?>

                <div>
                    <span class="text-sm font-medium text-gray-600">KYC Status</span>
                    <p>
                        <span class="px-2 py-1 text-xs rounded-full
                            <?php
                                $kyc = strtolower($user['kyc_status'] ?? 'pending');
                                if ($kyc === 'approved') echo 'bg-green-100 text-green-700';
                                elseif ($kyc === 'rejected') echo 'bg-red-100 text-red-700';
                                else echo 'bg-yellow-100 text-yellow-700';
                            ?>
                        ">
                            <?= ucfirst(e($kyc)) ?>
                        </span>
                    </p>
                </div>

                <div>
                    <span class="text-sm font-medium text-gray-600">Total Balance</span>
                    <p class="text-lg font-bold text-primary">$<?= number_format($user['balance'] ?? 0, 2) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons (Task 1.2) -->
    <div class="auth-card mb-6">
        <h2 class="text-xl font-bold mb-4">Account Actions</h2>
        <div class="flex flex-wrap gap-2">
            <?php if (($user['status'] ?? 'active') === 'active'): ?>
                <button class="btn btn-warning" onclick="openSuspendModal()">Suspend Account</button>
                <button class="btn btn-danger" onclick="openBanModal()">Ban Account</button>
            <?php else: ?>
                <form method="POST" action="/admin/users/<?= e($user['id']) ?>/reactivate" style="display:inline;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-success" onclick="return confirm('Reactivate this account?')">Reactivate Account</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Balance Adjustments (Task 4.1) -->
    <div class="auth-card mb-6">
        <h2 class="text-xl font-bold mb-4">Balance Adjustments</h2>
        <div class="flex gap-2 mb-4">
            <button class="btn btn-primary" onclick="openBalanceAdjustmentModal()">Adjust Balance</button>
        </div>

        <!-- Balance Adjustment History (Task 4.2) -->
        <div class="mt-6">
            <h3 class="font-semibold mb-3">Adjustment History</h3>
            <div id="balanceHistoryContainer" class="text-center text-gray-500 py-4">
                Loading adjustment history...
            </div>
        </div>
    </div>

    <!-- Transactions (Task 1.3) -->
    <div class="auth-card mb-6">
        <h2 class="text-xl font-bold mb-4">Transaction History</h2>
        <div id="transactionsContainer" class="text-center text-gray-500 py-4">
            Loading transactions...
        </div>
    </div>

    <!-- Trades (Task 1.3) -->
    <div class="auth-card">
        <h2 class="text-xl font-bold mb-4">Trade History</h2>
        <div id="tradesContainer" class="text-center text-gray-500 py-4">
            Loading trades...
        </div>
    </div>
</div>

<!-- Suspend Modal (Task 1.2) -->
<div id="suspendModal" class="modal hidden">
    <div class="modal-backdrop" onclick="closeSuspendModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Suspend Account</h3>
            <button class="modal-close" onclick="closeSuspendModal()">×</button>
        </div>
        <form method="POST" action="/admin/users/<?= e($user['id']) ?>/suspend">
            <?= Csrf::field() ?>
            <div class="modal-body">
                <p class="mb-4 text-gray-600">Please provide a reason for suspending this account.</p>
                <div>
                    <label class="block text-sm font-medium mb-2" for="suspendReason">Reason</label>
                    <textarea id="suspendReason" name="reason" required 
                              class="w-full p-2 border border-gray-300 rounded-lg" 
                              rows="4" placeholder="Enter suspension reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeSuspendModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Suspend</button>
            </div>
        </form>
    </div>
</div>

<!-- Ban Modal (Task 1.2) -->
<div id="banModal" class="modal hidden">
    <div class="modal-backdrop" onclick="closeBanModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Ban Account</h3>
            <button class="modal-close" onclick="closeBanModal()">×</button>
        </div>
        <form method="POST" action="/admin/users/<?= e($user['id']) ?>/ban">
            <?= Csrf::field() ?>
            <div class="modal-body">
                <p class="mb-4 text-gray-600 font-semibold text-red-700">⚠ This action is permanent. Please provide a detailed reason.</p>
                <div>
                    <label class="block text-sm font-medium mb-2" for="banReason">Reason</label>
                    <textarea id="banReason" name="reason" required 
                              class="w-full p-2 border border-gray-300 rounded-lg" 
                              rows="4" placeholder="Enter ban reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeBanModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Ban Permanently</button>
            </div>
        </form>
    </div>
</div>

<!-- Balance Adjustment Modal (Task 4.1) -->
<div id="balanceAdjustmentModal" class="modal hidden">
    <div class="modal-backdrop" onclick="closeBalanceAdjustmentModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Adjust Balance</h3>
            <button class="modal-close" onclick="closeBalanceAdjustmentModal()">×</button>
        </div>
        <form id="balanceAdjustmentForm">
            <div class="modal-body">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2" for="adjCrypto">Cryptocurrency</label>
                        <select id="adjCrypto" required class="w-full p-2 border border-gray-300 rounded-lg">
                            <option value="">Select cryptocurrency...</option>
                            <option value="BTC">Bitcoin (BTC)</option>
                            <option value="ETH">Ethereum (ETH)</option>
                            <option value="USDT">Tether (USDT)</option>
                            <option value="USDC">USD Coin (USDC)</option>
                            <option value="BNB">BNB</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2" for="adjAmount">Amount (+ or -)</label>
                        <input type="number" id="adjAmount" name="amount" step="0.01" required 
                               class="w-full p-2 border border-gray-300 rounded-lg" 
                               placeholder="e.g., 100 or -50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2" for="adjReason">Reason</label>
                        <textarea id="adjReason" name="reason" required 
                                  class="w-full p-2 border border-gray-300 rounded-lg" 
                                  rows="3" placeholder="Mandatory reason for adjustment..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeBalanceAdjustmentModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" onclick="submitBalanceAdjustment(event)">Adjust Balance</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal {
    @apply fixed inset-0 z-50 flex items-center justify-center;
}

.modal.hidden {
    @apply hidden;
}

.modal-backdrop {
    @apply fixed inset-0 bg-black bg-opacity-50;
}

.modal-content {
    @apply relative bg-white rounded-lg shadow-lg max-w-md w-full mx-4;
}

.modal-header {
    @apply flex items-center justify-between p-4 border-b;
}

.modal-title {
    @apply text-lg font-bold;
}

.modal-close {
    @apply text-2xl font-bold text-gray-500 hover:text-gray-700;
}

.modal-body {
    @apply p-4;
}

.modal-footer {
    @apply flex gap-2 justify-end p-4 border-t;
}

.btn {
    @apply inline-flex items-center gap-2 px-4 py-2 rounded-lg font-medium transition;
}

.btn-primary {
    @apply bg-blue-600 text-white hover:bg-blue-700;
}

.btn-secondary {
    @apply bg-gray-200 text-gray-800 hover:bg-gray-300;
}

.btn-warning {
    @apply bg-yellow-600 text-white hover:bg-yellow-700;
}

.btn-danger {
    @apply bg-red-600 text-white hover:bg-red-700;
}

.btn-success {
    @apply bg-green-600 text-white hover:bg-green-700;
}

.alert {
    @apply px-4 py-3 rounded-lg;
}

.alert-success {
    @apply bg-green-100 text-green-700;
}

.alert-error {
    @apply bg-red-100 text-red-700;
}
</style>

<script>
const userId = <?= json_encode($user['id']) ?>;

// Modal Control Functions
function openSuspendModal() {
    document.getElementById('suspendModal').classList.remove('hidden');
}

function closeSuspendModal() {
    document.getElementById('suspendModal').classList.add('hidden');
}

function openBanModal() {
    document.getElementById('banModal').classList.remove('hidden');
}

function closeBanModal() {
    document.getElementById('banModal').classList.add('hidden');
}

function openBalanceAdjustmentModal() {
    document.getElementById('balanceAdjustmentModal').classList.remove('hidden');
}

function closeBalanceAdjustmentModal() {
    document.getElementById('balanceAdjustmentModal').classList.add('hidden');
    document.getElementById('balanceAdjustmentForm').reset();
}

// Load Transactions (Task 1.3)
async function loadTransactions() {
    try {
        const response = await fetch(`/api/v1/admin/users/${userId}/transactions`);
        const data = await response.json();
        
        const container = document.getElementById('transactionsContainer');
        
        if (Array.isArray(data) && data.length > 0) {
            let html = '<div class="overflow-x-auto"><table class="w-full border-collapse">';
            html += '<thead><tr class="bg-gray-100">';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Type</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Amount</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Crypto</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Status</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Date</th>';
            html += '</tr></thead><tbody>';
            
            data.forEach(tx => {
                const type = tx.type || 'N/A';
                const amount = tx.amount || 0;
                const crypto = tx.cryptocurrency || 'N/A';
                const status = tx.status || 'pending';
                const date = tx.created_at ? new Date(tx.created_at).toLocaleDateString() : 'N/A';
                
                const statusClass = status === 'approved' ? 'bg-green-100 text-green-700' :
                                   status === 'rejected' ? 'bg-red-100 text-red-700' :
                                   'bg-yellow-100 text-yellow-700';
                
                html += '<tr class="border-b hover:bg-gray-50">';
                html += `<td class="px-4 py-3">${e(type)}</td>`;
                html += `<td class="px-4 py-3">$${parseFloat(amount).toFixed(2)}</td>`;
                html += `<td class="px-4 py-3">${e(crypto)}</td>`;
                html += `<td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full ${statusClass}">${capitalize(status)}</span></td>`;
                html += `<td class="px-4 py-3 text-sm">${date}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No transactions found</p>';
        }
    } catch (error) {
        document.getElementById('transactionsContainer').innerHTML = '<p class="text-red-700">Failed to load transactions</p>';
        console.error(error);
    }
}

// Load Trades (Task 1.3)
async function loadTrades() {
    try {
        const response = await fetch(`/api/v1/admin/users/${userId}/trades`);
        const data = await response.json();
        
        const container = document.getElementById('tradesContainer');
        
        if (Array.isArray(data) && data.length > 0) {
            let html = '<div class="overflow-x-auto"><table class="w-full border-collapse">';
            html += '<thead><tr class="bg-gray-100">';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Pair</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Side</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Volume</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Price</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">P/L</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Date</th>';
            html += '</tr></thead><tbody>';
            
            data.forEach(trade => {
                const pair = trade.pair || 'N/A';
                const side = trade.side || 'N/A';
                const volume = trade.volume || 0;
                const price = trade.price || 0;
                const pnl = trade.profit_loss || 0;
                const date = trade.created_at ? new Date(trade.created_at).toLocaleDateString() : 'N/A';
                
                const pnlClass = parseFloat(pnl) >= 0 ? 'text-green-700' : 'text-red-700';
                const sideClass = side.toLowerCase() === 'long' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                
                html += '<tr class="border-b hover:bg-gray-50">';
                html += `<td class="px-4 py-3 font-mono text-sm">${e(pair)}</td>`;
                html += `<td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full ${sideClass}">${capitalize(side)}</span></td>`;
                html += `<td class="px-4 py-3">${parseFloat(volume).toFixed(2)}</td>`;
                html += `<td class="px-4 py-3">$${parseFloat(price).toFixed(2)}</td>`;
                html += `<td class="px-4 py-3 ${pnlClass} font-semibold">${pnl >= 0 ? '+' : ''}${parseFloat(pnl).toFixed(2)}</td>`;
                html += `<td class="px-4 py-3 text-sm">${date}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No trades found</p>';
        }
    } catch (error) {
        document.getElementById('tradesContainer').innerHTML = '<p class="text-red-700">Failed to load trades</p>';
        console.error(error);
    }
}

// Load Balance Adjustment History (Task 4.2)
async function loadBalanceHistory() {
    try {
        const response = await fetch(`/api/v1/admin/users/${userId}/balance-adjustments`);
        const data = await response.json();
        
        const container = document.getElementById('balanceHistoryContainer');
        
        if (Array.isArray(data) && data.length > 0) {
            let html = '<div class="overflow-x-auto"><table class="w-full border-collapse">';
            html += '<thead><tr class="bg-gray-100">';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Date</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Admin</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Crypto</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Amount</th>';
            html += '<th class="px-4 py-2 text-left text-sm font-semibold border-b">Reason</th>';
            html += '</tr></thead><tbody>';
            
            data.forEach(adj => {
                const date = adj.created_at ? new Date(adj.created_at).toLocaleDateString() : 'N/A';
                const admin = adj.admin_name || 'Unknown';
                const crypto = adj.crypto || 'N/A';
                const amount = adj.amount || 0;
                const reason = adj.reason || '-';
                
                const amountClass = parseFloat(amount) >= 0 ? 'text-green-700 font-semibold' : 'text-red-700 font-semibold';
                
                html += '<tr class="border-b hover:bg-gray-50">';
                html += `<td class="px-4 py-3 text-sm">${date}</td>`;
                html += `<td class="px-4 py-3">${e(admin)}</td>`;
                html += `<td class="px-4 py-3">${e(crypto)}</td>`;
                html += `<td class="px-4 py-3 ${amountClass}">${amount >= 0 ? '+' : ''}${parseFloat(amount).toFixed(2)}</td>`;
                html += `<td class="px-4 py-3 text-sm">${e(reason)}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No balance adjustments</p>';
        }
    } catch (error) {
        document.getElementById('balanceHistoryContainer').innerHTML = '<p class="text-red-700">Failed to load balance history</p>';
        console.error(error);
    }
}

// Submit Balance Adjustment (Task 4.1)
async function submitBalanceAdjustment(event) {
    event.preventDefault();
    
    const crypto = document.getElementById('adjCrypto').value;
    const amount = parseFloat(document.getElementById('adjAmount').value);
    const reason = document.getElementById('adjReason').value;
    
    if (!crypto || !amount || !reason) {
        showToast('Please fill in all fields', 'warning');
        return;
    }
    
    try {
        const response = await fetch(`/api/v1/admin/users/${userId}/adjust-balance`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ crypto, amount, reason })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            closeBalanceAdjustmentModal();
            loadBalanceHistory();
            showToast('Balance adjusted successfully', 'success');
        } else {
            showToast(result.error || 'Failed to adjust balance', 'error');
        }
    } catch (error) {
        showToast('Error: ' + error.message, 'error');
        console.error(error);
    }
}

// Helper Functions
function e(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function capitalize(str) {
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
}

function showToast(message, type = 'info') {
    // Simple toast notification
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-4 py-3 rounded-lg text-white ${
        type === 'success' ? 'bg-green-600' : 'bg-red-600'
    }`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.remove(), 3000);
}

// Load data on page load
document.addEventListener('DOMContentLoaded', () => {
    loadTransactions();
    loadTrades();
    loadBalanceHistory();
});
</script>
