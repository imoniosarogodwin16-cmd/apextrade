<?php
/**
 * Admin Logout Handler
 * 
 * Handles logout with optional timeout and manual logout reasons
 * Query params:
 *   - timeout=1: Session expired due to inactivity
 *   - manual=1: User clicked logout manually
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;

Session::start();
Session::clearAuth();
Session::destroy();

// Determine redirect with optional message
$timeout = $_GET['timeout'] ?? null;
$manual = $_GET['manual'] ?? null;

$redirectUrl = url('admin/index.php');

if ($timeout) {
    $redirectUrl .= '?message=timeout';
} elseif ($manual) {
    $redirectUrl .= '?message=logout';
}

header('Location: ' . $redirectUrl);
exit;
