<?php
// Authentication check for admin panel pages
// Redirects to login if not authenticated

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_token'])) {
    // Not logged in - redirect to login page
    header('Location: index.php');
    exit;
}

// Check session timeout (30 minutes)
$timeout = 30 * 60; // 30 minutes in seconds
if (isset($_SESSION['admin_login_time'])) {
    $elapsed = time() - $_SESSION['admin_login_time'];
    if ($elapsed > $timeout) {
        // Session expired
        session_destroy();
        header('Location: index.php?timeout=1');
        exit;
    }
}

// Update last activity time
$_SESSION['admin_login_time'] = time();
