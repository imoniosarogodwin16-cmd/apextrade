<?php
$page = $page ?? basename($_SERVER['PHP_SELF'], '.php');

// Get pending KYC count (default to 0 if API call fails)
$pendingKycCount = 0;
if (isset($api)) {
    try {
        $kycResponse = $api->getPendingKyc();
        if (isset($kycResponse['data']) && is_array($kycResponse['data'])) {
            $pendingKycCount = count($kycResponse['data']);
        }
    } catch (Exception $e) {
        // Silently fail - just show 0
    }
}
?>
<div class="col-md-2 sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'users' ? 'active' : ''; ?>" href="users.php">
                <i class="bi bi-people"></i> Users
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'kyc' ? 'active' : ''; ?>" href="kyc.php">
                <i class="bi bi-card-checklist"></i> KYC Verification
                <?php if ($pendingKycCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $pendingKycCount; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'addresses' ? 'active' : ''; ?>" href="addresses.php">
                <i class="bi bi-wallet2"></i> Deposit Addresses
            </a>
        </li>
    </ul>
</div>
