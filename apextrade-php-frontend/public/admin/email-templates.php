<?php
/**
 * Email Templates Management Page
 * 
 * Task 10.1: Create email templates management page
 * - Display all email templates
 * - Table columns: Template Key, Name, Subject, Last Updated
 * - Add "Edit" button for each template linking to email-template-edit.php
 * - Fetch templates via API endpoint /admin/email-templates
 * - Display list of available templates for user selection
 * - Requirements: 14.1
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$currentPage = 'email-templates';
$pageTitle = 'Email Templates - ApexTrade Admin';

$api = new AdminApiClient();

// Get filter parameters from query string
$page = (int)($_GET['page'] ?? 1);

// Build API filter params
$apiFilters = [
    'page' => $page,
    'per_page' => 20
];

// Fetch email templates from API
$templatesResponse = $api->getEmailTemplates($apiFilters);
$templates = $templatesResponse['data'] ?? [];
$pagination = $templatesResponse['meta'] ?? [];

if ($api->hasError()) {
    Session::set('error', 'Failed to load email templates: ' . $api->getLastError());
}

// Build page content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Email Templates</h1>
</div>

<!-- Templates Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-envelope"></i> Available Email Templates</h5>
    </div>
    <div class="card-body table-responsive">
        <?php if (empty($templates)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No email templates found.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Template Key</th>
                        <th>Name</th>
                        <th>Subject</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $template): ?>
                        <tr>
                            <td>
                                <code class="bg-light p-2 rounded">
                                    <?php echo e($template['template_key'] ?? 'N/A'); ?>
                                </code>
                            </td>
                            <td>
                                <strong><?php echo e($template['name'] ?? 'N/A'); ?></strong>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php 
                                    $subject = $template['subject'] ?? 'N/A';
                                    // Truncate subject if too long
                                    echo e(strlen($subject) > 60 ? substr($subject, 0, 60) . '...' : $subject);
                                    ?>
                                </small>
                            </td>
                            <td>
                                <?php 
                                    $updated = $template['updated_at'] ?? null;
                                    if ($updated) {
                                        echo e(date('M d, Y H:i', strtotime($updated)));
                                    } else {
                                        echo '<span class="text-muted">Never</span>';
                                    }
                                ?>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/email-template-edit.php?id=' . ($template['id'] ?? '')); ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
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
                    <a class="page-link" href="<?php echo url('admin/email-templates.php?page=1'); ?>">
                        First
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/email-templates.php?page=' . ($pagination['current_page'] - 1)); ?>">
                        Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item active">
                <span class="page-link"><?php echo $pagination['current_page']; ?> / <?php echo $pagination['last_page']; ?></span>
            </li>
            
            <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/email-templates.php?page=' . ($pagination['current_page'] + 1)); ?>">
                        Next
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?php echo url('admin/email-templates.php?page=' . $pagination['last_page']); ?>">
                        Last
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Info Card -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-info-circle"></i> About Email Templates</h5>
    </div>
    <div class="card-body">
        <p class="mb-0">
            Email templates are used to send automated communications to platform users. Each template includes 
            variables that are automatically replaced with user-specific data when the email is sent. Click the 
            <strong>Edit</strong> button to customize a template's subject and body content.
        </p>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// Render layout
require_once __DIR__ . '/../../views/layouts/admin-layout.php';
?>
