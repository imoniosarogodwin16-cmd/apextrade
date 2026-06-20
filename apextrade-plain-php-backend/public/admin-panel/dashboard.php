<?php
session_start();

// Check authentication
require_once 'includes/auth.php';

// Initialize API client
require_once 'includes/api-client.php';
$api = new AdminApiClient();

// Set page variable for sidebar
$page = 'dashboard';

// Fetch dashboard statistics
$stats = [];
$error = null;

try {
    $response = $api->getDashboard();
    if (isset($response['data'])) {
        $stats = $response['data'];
    }
} catch (Exception $e) {
    $error = 'Failed to load dashboard statistics: ' . $e->getMessage();
}

// Include header
include 'includes/header.php';
?>

<!-- Include sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Main content -->
<div class="col-md-10">
    <div class="container-fluid mt-4">
        <h2 class="mb-4">Dashboard</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats Cards Row -->
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title">Total Users</h5>
                                <h3 class="mb-0"><?php echo number_format($stats['total_users'] ?? 0); ?></h3>
                            </div>
                            <div>
                                <i class="bi bi-people" style="font-size: 2.5rem; opacity: 0.7;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title">Active Users</h5>
                                <h3 class="mb-0"><?php echo number_format($stats['active_users'] ?? 0); ?></h3>
                            </div>
                            <div>
                                <i class="bi bi-person-check" style="font-size: 2.5rem; opacity: 0.7;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title">Total Volume</h5>
                                <h3 class="mb-0">$<?php echo number_format($stats['total_volume'] ?? 0, 2); ?></h3>
                            </div>
                            <div>
                                <i class="bi bi-graph-up" style="font-size: 2.5rem; opacity: 0.7;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Additional Stats Row -->
        <div class="row mt-3">
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Pending KYC</h6>
                        <h4 class="mb-0"><?php echo number_format($stats['pending_kyc'] ?? 0); ?></h4>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Total Deposits</h6>
                        <h4 class="mb-0">$<?php echo number_format($stats['total_deposits'] ?? 0, 2); ?></h4>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Total Withdrawals</h6>
                        <h4 class="mb-0">$<?php echo number_format($stats['total_withdrawals'] ?? 0, 2); ?></h4>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">New Users (30d)</h6>
                        <h4 class="mb-0"><?php echo number_format($stats['new_users_30d'] ?? 0); ?></h4>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Activity</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Recent platform activity will be displayed here.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
