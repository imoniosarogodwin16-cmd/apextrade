<?php
/**
 * ApexTrade Simple App Router
 * Works on InfinityFree without mod_rewrite
 * Access: /app.php?page=dashboard
 */

// Load configuration
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/src/autoload.php';

use App\Core\Session;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\CsrfMiddleware;

// Start session
Session::start();

// Apply security headers
SecurityHeadersMiddleware::handle();

// Apply CSRF middleware
CsrfMiddleware::handle();

// Get requested page
$page = $_GET['page'] ?? 'home';
$page = basename($page); // Prevent directory traversal

// Map pages to template files
$pages = [
    'home' => 'index.html',
    'features' => 'features.html',
    'platform' => 'platform.html',
    'pricing' => 'pricing.html',
    'security' => 'security.html',
    'contact' => 'contact.html',
    'login' => 'views/pages/login.php',
    'register' => 'views/pages/register.php',
    'dashboard' => 'views/pages/dashboard.php',
    'traders' => 'views/pages/traders.php',
    'portfolio' => 'views/pages/portfolio.php',
    'wallet' => 'views/pages/wallet.php',
    'kyc' => 'views/pages/kyc.php',
    'admin' => 'views/pages/admin/dashboard.php',
];

$file = $pages[$page] ?? 'index.html';
$path = __DIR__ . '/' . $file;

// Security check
if (!file_exists($path) || strpos(realpath($path), realpath(__DIR__)) === false) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>404 - Page Not Found</title>
        <style>
            body { font-family: Arial; margin: 50px; text-align: center; }
            h1 { color: #dc3545; }
        </style>
    </head>
    <body>
        <h1>404 - Page Not Found</h1>
        <p>The page you requested does not exist.</p>
        <p><a href="app.php?page=home">← Back to Home</a></p>
    </body>
    </html>
    <?php
    exit;
}

// Serve the file
if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'php') {
    include $path;
} else {
    header('Content-Type: text/html; charset=utf-8');
    readfile($path);
}
?>
