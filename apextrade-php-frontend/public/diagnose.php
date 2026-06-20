<?php
/**
 * Diagnostic Page - Check server configuration
 */

echo "<h1>ApexTrade Server Diagnostics</h1>";

echo "<h2>PHP Configuration</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";

echo "<h2>.htaccess & mod_rewrite</h2>";
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    echo "<p>mod_rewrite enabled: " . (in_array('mod_rewrite', $modules) ? '✅ YES' : '❌ NO') . "</p>";
    echo "<pre>" . implode("\n", $modules) . "</pre>";
} else {
    echo "<p>⚠️ Cannot determine Apache modules (might be using non-Apache server)</p>";
}

echo "<h2>File Permissions</h2>";
$testFile = __DIR__ . '/test-write.txt';
if (is_writable(__DIR__)) {
    echo "<p>✅ Public folder is writable</p>";
    @file_put_contents($testFile, 'test');
    if (file_exists($testFile)) {
        echo "<p>✅ Can write files</p>";
        @unlink($testFile);
    }
} else {
    echo "<p>❌ Public folder is NOT writable</p>";
}

echo "<h2>.env File</h2>";
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    echo "<p>✅ .env file exists</p>";
    if (is_readable($envFile)) {
        echo "<p>✅ .env is readable</p>";
    } else {
        echo "<p>❌ .env is NOT readable</p>";
    }
} else {
    echo "<p>❌ .env file NOT found</p>";
}

echo "<h2>Database Configuration</h2>";
$dotenv = parse_ini_file($envFile);
if ($dotenv) {
    echo "<p>DB Host: " . htmlspecialchars($dotenv['DB_HOST'] ?? 'NOT SET') . "</p>";
    echo "<p>DB Name: " . htmlspecialchars($dotenv['DB_DATABASE'] ?? 'NOT SET') . "</p>";
    echo "<p>DB User: " . htmlspecialchars($dotenv['DB_USERNAME'] ?? 'NOT SET') . "</p>";
    
    // Test database connection
    echo "<h3>Database Connection Test</h3>";
    try {
        $pdo = new PDO(
            'mysql:host=' . $dotenv['DB_HOST'] . ';dbname=' . $dotenv['DB_DATABASE'],
            $dotenv['DB_USERNAME'],
            $dotenv['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        echo "<p>✅ Database connection successful!</p>";
    } catch (PDOException $e) {
        echo "<p>❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<h2>What to Do</h2>";
echo "<ol>";
echo "<li><strong>If mod_rewrite is disabled:</strong> Use the entry.php file";
echo "   <br/>Access: <code>https://osas.infinityfree.me/entry.php?path=/dashboard</code>";
echo "</li>";
echo "<li><strong>If database connection fails:</strong> Check your credentials in .env";
echo "</li>";
echo "<li><strong>For support:</strong> Contact InfinityFree support about enabling mod_rewrite</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='/'>← Back to Home</a></p>";
?>
