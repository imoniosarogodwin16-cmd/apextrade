<?php
/**
 * Admin Panel Layout Template
 * 
 * Shared layout for all admin pages with header, sidebar, and footer
 */

// Ensure auth is checked
require_once __DIR__ . '/../../includes/auth.php';
checkAuth();

use App\Core\Csrf;

// Generate CSRF token for forms
$csrfToken = Csrf::generateToken();

$currentUser = getAuthUser();
$currentPage = $_GET['page'] ?? '';

// Load badge counts for sidebar navigation
// These can be overridden by individual pages if needed
if (!isset($badgeCounts)) {
    $badgeCounts = loadAdminBadgeCounts();
    extract($badgeCounts);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'ApexTrade Admin Panel'); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom Admin CSS -->
    <link href="<?php echo asset('css/admin.css'); ?>" rel="stylesheet">
    
    <!-- Security Headers -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' cdn.jsdelivr.net; img-src 'self' data:; font-src 'self' cdn.jsdelivr.net;">
    
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo url('admin/dashboard.php'); ?>">
                <i class="bi bi-speedometer2"></i> ApexTrade Admin
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="d-none d-lg-flex ms-auto">
                <div class="d-flex align-items-center">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle"></i>
                        <?php echo e($currentUser['first_name'] ?? $currentUser['email'] ?? 'Admin'); ?>
                    </span>
                    <a href="<?php echo url('admin/logout.php'); ?>" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row g-0">
            <!-- Sidebar Navigation -->
            <nav id="adminSidebar" class="col-lg-3 col-xl-2 bd-sidebar bg-light offcanvas-lg offcanvas-start" tabindex="-1">
                <div class="offcanvas-header d-lg-none">
                    <h5>Admin Menu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                
                <div class="offcanvas-body">
                    <ul class="nav flex-column">
                        <!-- Dashboard -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/dashboard.php'); ?>">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        
                        <!-- User Management -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'users' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/users.php'); ?>">
                                <i class="bi bi-people"></i> Users
                            </a>
                        </li>
                        
                        <!-- Deposits -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'deposits' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/deposits.php'); ?>">
                                <i class="bi bi-arrow-down-circle"></i> Deposits
                                <?php if (isset($pendingDepositsCount) && $pendingDepositsCount > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo (int)$pendingDepositsCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <!-- Withdrawals -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'withdrawals' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/withdrawals.php'); ?>">
                                <i class="bi bi-arrow-up-circle"></i> Withdrawals
                                <?php if (isset($pendingWithdrawalsCount) && $pendingWithdrawalsCount > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo (int)$pendingWithdrawalsCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <!-- KYC -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'kyc' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/kyc.php'); ?>">
                                <i class="bi bi-shield-check"></i> KYC Verification
                                <?php if (isset($pendingKycCount) && $pendingKycCount > 0): ?>
                                    <span class="badge bg-warning ms-2 text-dark"><?php echo (int)$pendingKycCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <!-- Separator -->
                        <hr class="my-2">
                        
                        <!-- Trader Applications -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'trader-applications' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/trader-applications.php'); ?>">
                                <i class="bi bi-graph-up-arrow"></i> Trader Apps
                                <?php if (isset($pendingTraderApplicationsCount) && $pendingTraderApplicationsCount > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo (int)$pendingTraderApplicationsCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <!-- Copy Trading -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'copy-trading-positions' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/copy-trading-positions.php'); ?>">
                                <i class="bi bi-diagram-3"></i> Copy Trading Positions
                            </a>
                        </li>
                        
                        <!-- Traders Management -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'traders-management' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/traders-management.php'); ?>">
                                <i class="bi bi-people-fill"></i> Traders Management
                            </a>
                        </li>
                        
                        <!-- Investment Packages -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'investment-packages' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/investment-packages.php'); ?>">
                                <i class="bi bi-piggy-bank"></i> Investment Packages
                            </a>
                        </li>
                        
                        <!-- Active Investments -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'investments' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/active-investments.php'); ?>">
                                <i class="bi bi-graph-up"></i> Active Investments
                            </a>
                        </li>
                        
                        <!-- Separator -->
                        <hr class="my-2">
                        
                        <!-- Content Management -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'announcements' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/announcements.php'); ?>">
                                <i class="bi bi-megaphone"></i> Announcements
                            </a>
                        </li>
                        
                        <!-- Email Templates -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'email-templates' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/email-templates.php'); ?>">
                                <i class="bi bi-envelope-open"></i> Email Templates
                            </a>
                        </li>
                        
                        <!-- Support Tickets -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'tickets' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/support-tickets.php'); ?>">
                                <i class="bi bi-chat-square-text"></i> Support Tickets
                                <?php if (isset($unreadTicketsCount) && $unreadTicketsCount > 0): ?>
                                    <span class="badge bg-info ms-2"><?php echo (int)$unreadTicketsCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <!-- Separator -->
                        <hr class="my-2">
                        
                        <!-- Reports -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/statistics.php'); ?>">
                                <i class="bi bi-graph-up"></i> Reports & Stats
                            </a>
                        </li>
                        
                        <!-- Audit Log -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'audit-log' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/audit-log.php'); ?>">
                                <i class="bi bi-journal-text"></i> Audit Log
                            </a>
                        </li>
                        
                        <!-- Suspicious Activity -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage === 'suspicious-activity' ? 'active' : ''; ?>" 
                               href="<?php echo url('admin/suspicious-activity.php'); ?>">
                                <i class="bi bi-exclamation-triangle"></i> Suspicious Activity
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Mobile Logout -->
                    <div class="d-lg-none mt-3 pt-3 border-top">
                        <a href="<?php echo url('admin/logout.php'); ?>" class="btn btn-outline-danger w-100">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-lg-9 col-xl-10 px-3 py-4">
                <!-- Toast Container for notifications -->
                <div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>
                
                <!-- Error/Success Messages -->
                <?php if (Session::has('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i>
                        <?php echo e(Session::get('success')); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php Session::forget('success'); ?>
                <?php endif; ?>
                
                <?php if (Session::has('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-circle"></i>
                        <?php echo e(Session::get('error')); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php Session::forget('error'); ?>
                <?php endif; ?>
                
                <!-- Page Content -->
                <?php echo $pageContent ?? ''; ?>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Modal Component -->
    <script src="<?php echo asset('js/components/modal.js'); ?>"></script>
    <!-- Confirmation Dialog Component -->
    <script src="<?php echo asset('js/components/confirmation.js'); ?>"></script>
    <!-- Custom Admin JS -->
    <script src="<?php echo asset('js/admin.js'); ?>"></script>
    
    <!-- Session Timeout Handler -->
    <script>
        let activityTimer;
        let warningShown = false;
        
        // Session timeout: 30 minutes (1800 seconds)
        const INACTIVITY_TIMEOUT = 30 * 60; // 30 minutes in seconds
        // Warning time: 2 minutes before logout
        const WARNING_BEFORE_LOGOUT = 2 * 60; // 2 minutes in seconds
        
        let lastActivityTime = Math.floor(Date.now() / 1000);
        
        function getSecondsSinceLastActivity() {
            return Math.floor(Date.now() / 1000) - lastActivityTime;
        }
        
        function resetActivityTimer() {
            lastActivityTime = Math.floor(Date.now() / 1000);
            warningShown = false;
            
            clearInterval(activityTimer);
            
            activityTimer = setInterval(() => {
                const secondsInactive = getSecondsSinceLastActivity();
                const secondsUntilLogout = INACTIVITY_TIMEOUT - secondsInactive;
                
                // Show warning if we're within 2 minutes of logout and haven't shown it yet
                if (secondsUntilLogout <= WARNING_BEFORE_LOGOUT && !warningShown) {
                    warningShown = true;
                    showSessionWarning(secondsUntilLogout);
                }
                
                // Auto-logout after 30 minutes of inactivity
                if (secondsInactive >= INACTIVITY_TIMEOUT) {
                    clearInterval(activityTimer);
                    window.location.href = '<?php echo url('admin/logout.php?timeout=1'); ?>';
                }
            }, 1000); // Check every second
        }
        
        function showSessionWarning(secondsRemaining) {
            const modal = document.getElementById('sessionWarningModal');
            if (modal) {
                const bootstrapModal = new bootstrap.Modal(modal);
                bootstrapModal.show();
                
                // Update warning message with countdown
                const countdownElement = document.getElementById('sessionWarningCountdown');
                if (countdownElement) {
                    let remaining = secondsRemaining;
                    const countdownInterval = setInterval(() => {
                        remaining--;
                        if (remaining <= 0) {
                            clearInterval(countdownInterval);
                            window.location.href = '<?php echo url('admin/logout.php?timeout=1'); ?>';
                        } else {
                            countdownElement.textContent = Math.ceil(remaining);
                        }
                    }, 1000);
                }
            }
        }
        
        // Track user activity
        document.addEventListener('mousemove', resetActivityTimer, true);
        document.addEventListener('click', resetActivityTimer, true);
        document.addEventListener('keypress', resetActivityTimer, true);
        document.addEventListener('scroll', resetActivityTimer, true);
        
        // Initialize the timer
        resetActivityTimer();
    </script>
    
    <!-- Session Warning Modal -->
    <div class="modal fade" id="sessionWarningModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle"></i> Session Expiring
                    </h5>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Your session will expire in <strong><span id="sessionWarningCountdown">120</span> seconds</strong> due to inactivity.</p>
                    <p class="text-muted small mb-0">Click "Continue Working" to extend your session, or you'll be automatically logged out for security.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='<?php echo url('admin/logout.php?manual=1'); ?>'">
                        Logout Now
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="resetActivityTimer()">
                        Continue Working
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
