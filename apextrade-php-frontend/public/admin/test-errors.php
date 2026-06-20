<?php
/**
 * Error Handling Test Page
 * 
 * This page provides a safe way to test various error scenarios
 * in the admin panel without making actual API calls.
 * 
 * Usage: Access http://localhost/admin/test-errors.php
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;

Session::start();
checkAuth();

$currentPage = 'test-errors';
$pageTitle = 'Error Handling Test - ApexTrade Admin';

// Simulate different error scenarios
$errorType = $_GET['test'] ?? null;
$errorMessage = '';
$errorTitle = '';

switch ($errorType) {
    case 'validation':
        $errorTitle = 'Validation Error';
        $errorMessage = 'Please check your input:<br>- Email is required<br>- Password must be at least 8 characters<br>- Username must contain only letters and numbers';
        break;
    case 'not_found':
        $errorTitle = 'Not Found';
        $errorMessage = 'The user you are looking for does not exist or has been deleted.';
        break;
    case 'unauthorized':
        $errorTitle = 'Unauthorized';
        $errorMessage = 'Your session has expired. You will be redirected to the login page.';
        break;
    case 'forbidden':
        $errorTitle = 'Access Denied';
        $errorMessage = 'You do not have permission to perform this action.';
        break;
    case 'conflict':
        $errorTitle = 'Conflict';
        $errorMessage = 'This email address is already in use by another account.';
        break;
    case 'timeout':
        $errorTitle = 'Request Timeout';
        $errorMessage = 'The request took too long to complete. Please check your connection and try again.';
        break;
    case 'network':
        $errorTitle = 'Network Error';
        $errorMessage = 'Unable to connect to the server. Please check your internet connection.';
        break;
    case 'server':
        $errorTitle = 'Server Error';
        $errorMessage = 'A server error occurred. Please try again later or contact support if the problem persists.';
        break;
}

ob_start();
?>

<div class="container-fluid">
    <h1 class="mb-4">
        <i class="bi bi-exclamation-triangle"></i> Error Handling Test Page
    </h1>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Test Error Scenarios</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">
                        Click on any of the test buttons below to see how different error scenarios are handled in the admin panel.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="?test=validation" class="btn btn-outline-warning w-100">
                                <i class="bi bi-exclamation-circle"></i> Validation Error
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=not_found" class="btn btn-outline-danger w-100">
                                <i class="bi bi-search"></i> Not Found (404)
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=unauthorized" class="btn btn-outline-info w-100">
                                <i class="bi bi-lock"></i> Unauthorized (401)
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=forbidden" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-shield-lock"></i> Forbidden (403)
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=conflict" class="btn btn-outline-danger w-100">
                                <i class="bi bi-arrow-clockwise"></i> Conflict (409)
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=timeout" class="btn btn-outline-warning w-100">
                                <i class="bi bi-hourglass-split"></i> Request Timeout
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=network" class="btn btn-outline-danger w-100">
                                <i class="bi bi-wifi-off"></i> Network Error
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="?test=server" class="btn btn-outline-danger w-100">
                                <i class="bi bi-exclamation-octagon"></i> Server Error (500)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($errorType): ?>
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><?php echo htmlspecialchars($errorTitle); ?></h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo $errorMessage; ?></p>
                        <p class="text-muted small mb-0">
                            <strong>Note:</strong> This is a test error message. In the actual application, 
                            this error would be handled automatically by the error alert system.
                        </p>
                    </div>
                </div>

                <div class="mt-3">
                    <button class="btn btn-primary" onclick="history.back()">
                        <i class="bi bi-arrow-left"></i> Go Back
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Error Handling Features</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Comprehensive Error Messages</strong>
                            <p class="text-muted small mb-0">User-friendly messages for different error types</p>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Auto-logout on 401</strong>
                            <p class="text-muted small mb-0">Automatic redirect to login on session expiry</p>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Request Timeout Handling</strong>
                            <p class="text-muted small mb-0">30-second timeout with user notification</p>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Network Error Detection</strong>
                            <p class="text-muted small mb-0">Graceful handling of connection failures</p>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Detailed Logging</strong>
                            <p class="text-muted small mb-0">All errors logged to console and server logs</p>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>XSS Protection</strong>
                            <p class="text-muted small mb-0">HTML escaping for all error messages</p>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">HTTP Status Codes</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">400</dt>
                        <dd class="col-sm-8 mb-2">Bad Request</dd>
                        <dt class="col-sm-4">401</dt>
                        <dd class="col-sm-8 mb-2">Unauthorized</dd>
                        <dt class="col-sm-4">403</dt>
                        <dd class="col-sm-8 mb-2">Forbidden</dd>
                        <dt class="col-sm-4">404</dt>
                        <dd class="col-sm-8 mb-2">Not Found</dd>
                        <dt class="col-sm-4">409</dt>
                        <dd class="col-sm-8 mb-2">Conflict</dd>
                        <dt class="col-sm-4">422</dt>
                        <dd class="col-sm-8 mb-2">Unprocessable Entity</dd>
                        <dt class="col-sm-4">429</dt>
                        <dd class="col-sm-8 mb-2">Too Many Requests</dd>
                        <dt class="col-sm-4">500</dt>
                        <dd class="col-sm-8 mb-2">Server Error</dd>
                        <dt class="col-sm-4">503</dt>
                        <dd class="col-sm-8">Service Unavailable</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../views/layout.php';
?>
