<?php
/**
 * Support Ticket Detail and Conversation View Page
 * 
 * Task 11.2: Implement ticket detail and conversation view
 * - Create ticket-detail.php page showing full ticket information
 * - Fetch ticket details via API endpoint /admin/support-tickets/{id}
 * - Display complete conversation history with timestamps and sender info
 * - Add reply textarea with submit button at bottom
 * - Implement API client method: replyToTicket(id, message)
 * - Show success toast after reply is sent
 * - Auto-scroll to bottom of conversation
 * 
 * Task 11.3: Implement ticket closure and assignment
 * - Add "Close Ticket" button on detail page with optional resolution note textarea
 * - Implement API client method: closeTicket(id, resolutionNote)
 * - Add "Assign To" dropdown showing all admin users
 * - Implement API client method: assignTicket(id, adminId)
 * - Display currently assigned admin on detail page
 * - Show closed status and resolution note for closed tickets
 * - Proper form validation and error handling with toast notifications
 * - Logging of admin actions via API audit trail
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'tickets';
$pageTitle = 'Support Ticket Detail - ApexTrade Admin';

// Get ticket ID from query parameter
$ticketId = (int)($_GET['id'] ?? 0);

if ($ticketId <= 0) {
    Session::set('error', 'Invalid ticket ID');
    header('Location: ' . url('admin/support-tickets.php'));
    exit;
}

$api = new AdminApiClient();

// Fetch ticket details
$ticketResponse = $api->getSupportTicket($ticketId);
$ticket = $ticketResponse['data'] ?? null;

if (!$ticket || $api->hasError()) {
    Session::set('error', 'Failed to load ticket: ' . $api->getLastError());
    header('Location: ' . url('admin/support-tickets.php'));
    exit;
}

// Get counts for sidebar badges
$unreadTickets = $api->getSupportTickets(['status' => 'unread', 'per_page' => 1]);
$unreadTicketsCount = $unreadTickets['meta']['total'] ?? 0;

$pendingDeposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
$pendingDepositsCount = $pendingDeposits['meta']['total'] ?? 0;

$pendingWithdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
$pendingWithdrawalsCount = $pendingWithdrawals['meta']['total'] ?? 0;

$kyc = $api->getPendingKyc(['per_page' => 1]);
$pendingKycCount = $kyc['meta']['total'] ?? 0;

// Get all sidebar counts
$pendingTraderApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
$pendingTraderAppsCount = $pendingTraderApps['meta']['total'] ?? 0;

// Get list of admin users for assignment dropdown
$adminUsersResponse = $api->getUsers(['per_page' => 100, 'is_admin' => true]);
$adminUsers = $adminUsersResponse['data'] ?? [];

// Common ticket categories
$categories = [
    'general' => 'General Inquiry',
    'account' => 'Account Issues',
    'trading' => 'Trading Help',
    'deposit' => 'Deposit Issues',
    'withdrawal' => 'Withdrawal Issues',
    'kyc' => 'KYC Verification',
    'technical' => 'Technical Support',
    'security' => 'Security Concerns',
    'other' => 'Other'
];

// Messages/conversation history
$messages = $ticket['messages'] ?? [];

// Build page content
ob_start();
?>

<!-- Header with Back Button -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?php echo url('admin/support-tickets.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Tickets
    </a>
    <div class="flex-grow-1">
        <h1 class="mb-0"><?php echo e($ticket['subject'] ?? 'Support Ticket'); ?></h1>
        <small class="text-muted">#<?php echo e($ticket['id']); ?></small>
    </div>
</div>

<!-- Ticket Info Card -->
<div class="row mb-4">
    <div class="col-md-8">
        <!-- Ticket Details -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Ticket Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Status</label>
                            <div>
                                <span class="badge 
                                    <?php 
                                        $s = $ticket['status'] ?? 'open';
                                        if ($s === 'closed') echo 'bg-success';
                                        elseif ($s === 'resolved') echo 'bg-info';
                                        elseif ($s === 'pending') echo 'bg-warning text-dark';
                                        else echo 'bg-primary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($s)); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Priority</label>
                            <div>
                                <span class="badge 
                                    <?php 
                                        $p = $ticket['priority'] ?? 'low';
                                        if ($p === 'urgent') echo 'bg-danger';
                                        elseif ($p === 'high') echo 'bg-warning text-dark';
                                        elseif ($p === 'medium') echo 'bg-info';
                                        else echo 'bg-secondary';
                                    ?>
                                ">
                                    <?php echo e(ucfirst($p)); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Category</label>
                            <div><?php echo e($categories[$ticket['category'] ?? 'other'] ?? ucfirst($ticket['category'] ?? 'Other')); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Created</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($ticket['created_at'] ?? date('Y-m-d')))); ?></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Last Updated</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($ticket['updated_at'] ?? $ticket['created_at'] ?? date('Y-m-d')))); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Assigned To</label>
                            <div>
                                <?php if (!empty($ticket['assigned_to']) && !empty($ticket['assigned_admin'])): ?>
                                    <i class="bi bi-person"></i>
                                    <?php echo e($ticket['assigned_admin']['first_name'] ?? 'Admin'); ?>
                                    <?php if (!empty($ticket['assigned_admin']['last_name'])): ?>
                                        <?php echo e($ticket['assigned_admin']['last_name']); ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Unassigned</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($ticket['closed_at'])): ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Closed At</label>
                            <div><?php echo e(date('M d, Y H:i', strtotime($ticket['closed_at'] ?? ''))); ?></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($ticket['resolution_note'])): ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="mb-0">
                            <label class="form-label text-muted small">Resolution Note</label>
                            <div>
                                <p class="text-break" style="background-color: #f8f9fa; padding: 10px; border-radius: 4px;">
                                    <?php echo nl2br(e($ticket['resolution_note'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Conversation -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-chat-left-text"></i> Conversation (<?php echo count($messages); ?> message<?php echo count($messages) !== 1 ? 's' : ''; ?>)</h5>
            </div>
            <div class="card-body" id="conversationContainer" style="max-height: 500px; overflow-y: auto; background-color: #f8f9fa;">
                <?php if (empty($messages)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No messages yet. Start a conversation by replying below.
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $message): ?>
                        <div class="mb-3 pb-3 border-bottom" style="last-of-type: { border-bottom: none; }">
                            <!-- Message Header -->
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong>
                                        <?php 
                                            $senderType = $message['sender_type'] ?? 'user';
                                            if ($senderType === 'admin') {
                                                echo '<i class="bi bi-shield-check text-danger"></i> ';
                                                echo e($message['admin']['first_name'] ?? 'Admin');
                                                echo ' (Admin)';
                                            } else {
                                                echo '<i class="bi bi-person"></i> ';
                                                echo e($message['user']['first_name'] ?? $message['user']['email'] ?? 'User');
                                            }
                                        ?>
                                    </strong>
                                </div>
                                <small class="text-muted"><?php echo e(date('M d, Y H:i', strtotime($message['created_at'] ?? date('Y-m-d H:i:s')))); ?></small>
                            </div>

                            <!-- Message Content -->
                            <div style="background-color: white; padding: 12px; border-radius: 6px; border-left: 3px solid <?php echo ($message['sender_type'] ?? 'user') === 'admin' ? '#dc3545' : '#0d6efd'; ?>;">
                                <?php echo nl2br(e($message['message'] ?? $message['content'] ?? '')); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reply Form -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Reply</h5>
            </div>
            <div class="card-body">
                <form id="replyForm" method="POST" action="" onsubmit="handleReply(event)">
                    <div class="mb-3">
                        <label for="replyMessage" class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="replyMessage" name="message" rows="5" 
                                  placeholder="Type your reply here..." required></textarea>
                        <small class="text-muted">Markdown formatting is supported.</small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="bi bi-send"></i> Send Reply
                        </button>
                        <button type="reset" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="col-md-4">
        <!-- User Card -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-person-circle"></i> User Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label text-muted small">Name</label>
                    <div class="fw-bold">
                        <a href="<?php echo url('admin/user-detail.php?id=' . ($ticket['user']['id'] ?? $ticket['user_id'])); ?>" 
                           class="text-decoration-none">
                            <?php echo e($ticket['user']['first_name'] ?? 'N/A'); ?> 
                            <?php echo e($ticket['user']['last_name'] ?? ''); ?>
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small">Email</label>
                    <div>
                        <a href="mailto:<?php echo e($ticket['user']['email'] ?? ''); ?>">
                            <?php echo e($ticket['user']['email'] ?? 'N/A'); ?>
                        </a>
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label text-muted small">User ID</label>
                    <div>
                        <code>#<?php echo e($ticket['user_id'] ?? $ticket['user']['id'] ?? 'N/A'); ?></code>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Card -->
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <button class="btn btn-sm btn-outline-success w-100 mb-2" id="resolveBtn" style="display: <?php echo ($ticket['status'] ?? 'open') === 'resolved' ? 'none' : 'block'; ?>">
                    <i class="bi bi-check-circle"></i> Mark as Resolved
                </button>
                <button class="btn btn-sm btn-outline-danger w-100 mb-2" id="closeBtn" style="display: <?php echo ($ticket['status'] ?? 'open') === 'closed' ? 'none' : 'block'; ?>">
                    <i class="bi bi-x-circle"></i> Close Ticket
                </button>
                <button class="btn btn-sm btn-outline-info w-100 mb-2" id="assignBtn" data-bs-toggle="modal" data-bs-target="#assignModal">
                    <i class="bi bi-person-plus"></i> Assign Ticket
                </button>
                <a href="<?php echo url('admin/support-tickets.php'); ?>" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <!-- Ticket Meta -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Timeline</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Created</small>
                    <div class="small">
                        <?php echo e(date('M d, Y H:i', strtotime($ticket['created_at'] ?? date('Y-m-d')))); ?>
                    </div>
                </div>
                <div class="mb-0">
                    <small class="text-muted">Last Message</small>
                    <div class="small">
                        <?php 
                            $lastMessage = end($messages);
                            if ($lastMessage) {
                                echo e(date('M d, Y H:i', strtotime($lastMessage['created_at'] ?? date('Y-m-d'))));
                            } else {
                                echo 'No messages yet';
                            }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<!-- Resolve Ticket Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-check-circle"></i> Mark as Resolved</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to mark this ticket as resolved? The customer will be notified.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="resolveTicket()">
                    <i class="bi bi-check-circle"></i> Mark as Resolved
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Close Ticket Modal -->
<div class="modal fade" id="closeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-x-circle"></i> Close Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to close this ticket? Closed tickets cannot be reopened by the customer.</p>
                <div class="mb-3">
                    <label for="resolutionNote" class="form-label">Optional Resolution Note</label>
                    <textarea class="form-control" id="resolutionNote" rows="3" 
                              placeholder="Add any final notes about this ticket..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="closeTicket()">
                    <i class="bi bi-x-circle"></i> Close Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Ticket Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Assign Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Select an admin user to assign this ticket to:</p>
                <div class="mb-3">
                    <label for="assignAdminSelect" class="form-label">Assign To <span class="text-danger">*</span></label>
                    <select class="form-select" id="assignAdminSelect" required>
                        <option value="">-- Select Admin --</option>
                        <?php foreach ($adminUsers as $admin): ?>
                            <option value="<?php echo e($admin['id']); ?>" 
                                <?php echo (!empty($ticket['assigned_to']) && $ticket['assigned_to'] == $admin['id']) ? 'selected' : ''; ?>>
                                <?php echo e($admin['first_name'] ?? 'Admin'); ?> 
                                <?php echo e($admin['last_name'] ?? ''); ?>
                                (<?php echo e($admin['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="assignTicket()">
                    <i class="bi bi-person-plus"></i> Assign
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for interactivity -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-scroll to bottom of conversation
    const conversationContainer = document.getElementById('conversationContainer');
    if (conversationContainer) {
        conversationContainer.scrollTop = conversationContainer.scrollHeight;
    }

    // Resolve button click handler
    document.getElementById('resolveBtn')?.addEventListener('click', function() {
        const resolveModal = new bootstrap.Modal(document.getElementById('resolveModal'));
        resolveModal.show();
    });

    // Close button click handler
    document.getElementById('closeBtn')?.addEventListener('click', function() {
        const closeModal = new bootstrap.Modal(document.getElementById('closeModal'));
        closeModal.show();
    });

    // Assign button click handler
    document.getElementById('assignBtn')?.addEventListener('click', function() {
        // Modal is already triggered via data-bs-toggle, but we can add additional logic here if needed
    });
});

// Handle form submission
function handleReply(event) {
    event.preventDefault();

    const message = document.getElementById('replyMessage').value.trim();
    const submitBtn = document.getElementById('submitBtn');
    
    if (!message) {
        showToast('Please enter a message', 'warning');
        return;
    }

    // Disable submit button while sending
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Sending...';

    // Send reply via AJAX
    fetch('<?php echo url('admin/api/support-tickets.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            action: 'reply',
            ticket_id: <?php echo $ticketId; ?>,
            message: message
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.status === 'success') {
            showToast('Reply sent successfully!', 'success');
            document.getElementById('replyForm').reset();
            
            // Reload page to show new message
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message || 'Failed to send reply', 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-send"></i> Send Reply';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="bi bi-send"></i> Send Reply';
    });
}

// Resolve ticket
function resolveTicket() {
    fetch('<?php echo url('admin/api/support-tickets.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            action: 'resolve',
            ticket_id: <?php echo $ticketId; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.status === 'success') {
            showToast('Ticket marked as resolved!', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('resolveModal'));
            modal.hide();
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message || 'Failed to resolve ticket', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'danger');
    });
}

// Close ticket
function closeTicket() {
    const resolutionNote = document.getElementById('resolutionNote').value.trim();
    
    fetch('<?php echo url('admin/api/support-tickets.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            action: 'close',
            ticket_id: <?php echo $ticketId; ?>,
            resolution_note: resolutionNote
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.status === 'success') {
            showToast('Ticket closed successfully!', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('closeModal'));
            modal.hide();
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message || 'Failed to close ticket', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'danger');
    });
}

// Assign ticket to admin
function assignTicket() {
    const adminId = document.getElementById('assignAdminSelect').value;
    
    if (!adminId) {
        showToast('Please select an admin user', 'warning');
        return;
    }
    
    fetch('<?php echo url('admin/api/support-tickets.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            action: 'assign',
            ticket_id: <?php echo $ticketId; ?>,
            admin_id: parseInt(adminId)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.status === 'success') {
            showToast('Ticket assigned successfully!', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('assignModal'));
            modal.hide();
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message || 'Failed to assign ticket', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'danger');
    });
}

// Show toast notification - fallback if global showToast not available
function showToastNotification(message, type = 'success') {
    // Use the global showToast from admin.js if available
    if (typeof showToast === 'function') {
        showToast(message, type);
        return;
    }
    
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) {
        console.warn('Toast container not found, using console fallback');
        console.log(message);
        return;
    }

    const toast = document.createElement('div');
    toast.className = `toast align-items-center bg-${type} text-${type === 'warning' ? 'dark' : 'white'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-${type === 'warning' ? 'dark' : 'white'}" data-bs-dismiss="toast"></button>
        </div>
    `;

    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();

    // Remove from DOM after hidden
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
