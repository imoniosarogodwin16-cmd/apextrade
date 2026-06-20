<?php
/**
 * Simple router for InfinityFree without mod_rewrite
 * 
 * Access via: /start.php?page=login or /start.php?page=register etc
 */

// Get requested page
$page = $_GET['page'] ?? 'home';
$page = basename($page); // Prevent directory traversal

// Map pages to files
$pages = [
    'home' => 'index.html',
    'features' => 'features.html',
    'platform' => 'platform.html',
    'pricing' => 'pricing.html',
    'security' => 'security.html',
    'contact' => 'contact.html',
    'welcome' => 'welcome.php',
    'status' => 'status.php',
    'test' => 'test.php',
    'hello' => 'hello.php',
];

$file = $pages[$page] ?? 'index.html';
$path = __DIR__ . '/' . $file;

if (!file_exists($path)) {
    header('HTTP/1.1 404 Not Found');
    echo "<h1>404 - Page Not Found</h1>";
    echo "<p>Requested page: " . htmlspecialchars($page) . "</p>";
    echo "<p><a href='start.php'>← Back to Home</a></p>";
    exit;
}

// Serve the file
if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'php') {
    include $path;
} else {
    header('Content-Type: text/html');
    readfile($path);
}
?>
