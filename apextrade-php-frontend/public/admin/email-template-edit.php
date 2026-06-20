<?php
/**
 * Email Template Editor Page
 * 
 * Task 10.2: Implement email template editor
 * - Template-edit.php page with form fields: subject and body (large textarea)
 * - Display available variables list with descriptions for the template type
 * - Add syntax highlighting or variable insertion buttons
 * - Implement API client method: updateEmailTemplate(id, data)
 * - Add "Preview" button that shows modal with sample data rendered
 * - Add "Reset to Default" button with confirmation
 * - Requirements: 14.2, 14.3, 14.4, 14.5
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'email-templates';
$pageTitle = 'Edit Email Template - ApexTrade Admin';

$api = new AdminApiClient();

// Get template ID from query parameter
$templateId = (int)($_GET['id'] ?? 0);

if ($templateId <= 0) {
    Session::set('error', 'Invalid template ID');
    header('Location: ' . url('admin/email-templates.php'));
    exit;
}

// Fetch template details
$templateResponse = $api->getEmailTemplate($templateId);

if (!$templateResponse || $api->hasError()) {
    Session::set('error', 'Failed to load template: ' . $api->getLastError());
    header('Location: ' . url('admin/email-templates.php'));
    exit;
}

$template = $templateResponse['data'] ?? $templateResponse;
$availableVariables = $template['available_variables'] ?? [];

// Handle form submission for updating template
$updateSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    // CSRF token validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== Session::get('csrf_token')) {
        Session::set('error', 'Invalid security token');
    } else {
        $updateData = [
            'subject' => $_POST['subject'] ?? '',
            'body' => $_POST['body'] ?? ''
        ];
        
        $updateResponse = $api->updateEmailTemplate($templateId, $updateData);
        
        if ($updateResponse && !$api->hasError()) {
            $updateSuccess = true;
            Session::set('success', 'Email template updated successfully');
            // Refresh template data
            $templateResponse = $api->getEmailTemplate($templateId);
            $template = $templateResponse['data'] ?? $templateResponse;
        } else {
            Session::set('error', 'Failed to update template: ' . $api->getLastError());
        }
    }
}

// Handle reset to default action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== Session::get('csrf_token')) {
        Session::set('error', 'Invalid security token');
    } else {
        $resetResponse = $api->resetEmailTemplate($templateId);
        
        if ($resetResponse && !$api->hasError()) {
            Session::set('success', 'Email template reset to default');
            // Refresh template data
            $templateResponse = $api->getEmailTemplate($templateId);
            $template = $templateResponse['data'] ?? $templateResponse;
        } else {
            Session::set('error', 'Failed to reset template: ' . $api->getLastError());
        }
    }
}

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1><?php echo e($template['name'] ?? 'Email Template'); ?></h1>
        <p class="text-muted mb-0">
            <code><?php echo e($template['template_key'] ?? 'N/A'); ?></code>
        </p>
    </div>
    <a href="<?php echo url('admin/email-templates.php'); ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<?php if (Session::has('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo e(Session::get('success')); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Session::delete('success'); ?>
<?php endif; ?>

<?php if (Session::has('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo e(Session::get('error')); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Session::delete('error'); ?>
<?php endif; ?>

<div class="row">
    <!-- Template Editor Form -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Template</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="templateForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="csrf_token" value="<?php echo Session::get('csrf_token'); ?>">
                    
                    <!-- Subject Field -->
                    <div class="mb-4">
                        <label for="subject" class="form-label">
                            <i class="bi bi-chat"></i> Email Subject
                        </label>
                        <input type="text" class="form-control form-control-lg" id="subject" name="subject" 
                               value="<?php echo e($template['subject'] ?? ''); ?>" required>
                        <small class="form-text text-muted d-block mt-2">
                            Subject line that appears in email recipients' inboxes
                        </small>
                    </div>
                    
                    <!-- Body Field -->
                    <div class="mb-4">
                        <label for="body" class="form-label">
                            <i class="bi bi-file-text"></i> Email Body
                        </label>
                        <textarea class="form-control" id="body" name="body" rows="15" required><?php echo e($template['body'] ?? ''); ?></textarea>
                        <small class="form-text text-muted d-block mt-2">
                            Email content that will be sent to users. Use variables below to personalize messages.
                        </small>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check"></i> Save Changes
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-lg" data-bs-toggle="modal" data-bs-target="#previewModal">
                            <i class="bi bi-eye"></i> Preview
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-lg" data-bs-toggle="modal" data-bs-target="#resetModal">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset to Default
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Available Variables Sidebar -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-braces"></i> Available Variables</h5>
            </div>
            <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                <?php if (!empty($availableVariables)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($availableVariables as $variable): ?>
                            <div class="list-group-item px-0 py-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <code class="bg-light p-2 rounded d-block mb-2 text-break">
                                            <?php echo e($variable['name'] ?? ''); ?>
                                        </code>
                                        <small class="text-muted">
                                            <?php echo e($variable['description'] ?? 'No description available'); ?>
                                        </small>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary ms-2" 
                                            onclick="insertVariable('<?php echo e(htmlspecialchars($variable['name'] ?? '', ENT_QUOTES)); ?>')">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No variables available for this template.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Variable Syntax Info -->
        <div class="card mt-3">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-lightbulb"></i> Syntax Help</h6>
            </div>
            <div class="card-body">
                <p class="mb-3">Variables are enclosed in double curly braces:</p>
                <code class="bg-light p-2 rounded d-block mb-3">{{ variable_name }}</code>
                <p class="small text-muted mb-0">
                    Click the <strong>+</strong> button next to any variable to insert it into the email body at the cursor position.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-eye"></i> Email Preview
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="card border-0">
                    <div class="card-header bg-light border-bottom">
                        <strong>From:</strong> noreply@apextrade.com<br>
                        <strong>Subject:</strong> <span id="previewSubject"></span>
                    </div>
                    <div class="card-body bg-white" style="border: 1px solid #dee2e6;">
                        <div id="previewContent" style="line-height: 1.6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;"></div>
                    </div>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    <i class="bi bi-info-circle"></i> This is a preview with sample data. The actual email will have real user information.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Reset Confirmation Modal -->
<div class="modal fade" id="resetModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Template to Default?
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to reset this template to its default version?</p>
                <p class="mb-0">
                    <strong>Warning:</strong> All your custom changes will be lost and cannot be recovered.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="reset">
                    <input type="hidden" name="csrf_token" value="<?php echo Session::get('csrf_token'); ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset to Default
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Variable insertion function
function insertVariable(variableName) {
    const textarea = document.getElementById('body');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const before = text.substring(0, start);
    const after = text.substring(end);
    
    // Insert variable with braces
    const variableText = '{{ ' + variableName + ' }}';
    textarea.value = before + variableText + after;
    
    // Move cursor after inserted text
    textarea.selectionStart = textarea.selectionEnd = start + variableText.length;
    textarea.focus();
}

// Preview functionality
document.addEventListener('DOMContentLoaded', function() {
    // Bind preview button to show modal
    const previewBtn = document.querySelector('[data-bs-target="#previewModal"]');
    if (previewBtn) {
        previewBtn.addEventListener('click', function() {
            generatePreview();
        });
    }
    
    // Bind preview modal to update content when shown
    const previewModal = document.getElementById('previewModal');
    if (previewModal) {
        previewModal.addEventListener('show.bs.modal', function() {
            generatePreview();
        });
    }
});

// Generate email preview with sample data
function generatePreview() {
    const subject = document.getElementById('subject').value || '(No subject)';
    const body = document.getElementById('body').value || '(No body content)';
    
    // Sample data for variable substitution
    const sampleData = {
        'user_name': 'John Doe',
        'user_email': 'john@example.com',
        'user_first_name': 'John',
        'user_last_name': 'Doe',
        'username': 'johndoe123',
        'platform_name': 'ApexTrade',
        'support_email': 'support@apextrade.com',
        'current_date': new Date().toLocaleDateString(),
        'current_year': new Date().getFullYear().toString(),
        'transaction_id': 'TXN123456789',
        'transaction_amount': '$1,000.00',
        'transaction_type': 'Deposit',
        'kyc_status': 'Approved',
        'account_status': 'Active',
        'deposit_address': '1A1z7agoat4eiuVybYvf78nC3aNHh7nKjW',
        'network': 'Bitcoin',
        'crypto_symbol': 'BTC',
        'ticket_id': 'TKT-001',
        'ticket_subject': 'Support Request'
    };
    
    // Replace variables in both subject and body
    let previewSubject = replaceVariables(subject, sampleData);
    let previewBody = replaceVariables(body, sampleData);
    
    // Escape HTML for display
    previewBody = escapeHtml(previewBody);
    
    // Convert line breaks to HTML
    previewBody = previewBody.replace(/\n/g, '<br>');
    
    // Update preview elements
    document.getElementById('previewSubject').textContent = previewSubject;
    document.getElementById('previewContent').innerHTML = previewBody;
}

// Replace variables in text
function replaceVariables(text, data) {
    return text.replace(/\{\{\s*(\w+)\s*\}\}/g, function(match, variable) {
        return data[variable] || match;
    });
}

// Escape HTML special characters
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Form submission handler with validation
document.getElementById('templateForm').addEventListener('submit', function(e) {
    const subject = document.getElementById('subject').value.trim();
    const body = document.getElementById('body').value.trim();
    
    if (!subject) {
        e.preventDefault();
        showToast('Please enter an email subject', 'warning');
        return false;
    }
    
    if (!body) {
        e.preventDefault();
        showToast('Please enter email body content', 'warning');
        return false;
    }
    
    return true;
});
</script>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
