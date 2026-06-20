<?php
echo "✅ PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";

// Test .env
$envPath = dirname(__DIR__) . '/.env';
echo "<br>Testing .env file:<br>";
if (file_exists($envPath)) {
    echo "✅ .env exists<br>";
    if (is_readable($envPath)) {
        echo "✅ .env is readable<br>";
        $lines = file($envPath);
        echo "Lines in .env: " . count($lines) . "<br>";
    } else {
        echo "❌ .env not readable<br>";
    }
} else {
    echo "❌ .env NOT found at: $envPath<br>";
}

// Test autoloader
echo "<br>Testing autoloader:<br>";
if (file_exists(dirname(__DIR__) . '/src/autoload.php')) {
    echo "✅ autoload.php exists<br>";
    try {
        require_once dirname(__DIR__) . '/src/autoload.php';
        echo "✅ autoload.php loaded successfully<br>";
    } catch (Exception $e) {
        echo "❌ Error loading autoload.php: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ autoload.php NOT found<br>";
}

// Test config
echo "<br>Testing config:<br>";
if (file_exists(dirname(__DIR__) . '/config/config.php')) {
    echo "✅ config.php exists<br>";
    try {
        $config = require_once dirname(__DIR__) . '/config/config.php';
        echo "✅ config.php loaded successfully<br>";
        echo "App Name: " . ($config['app']['name'] ?? 'NOT SET') . "<br>";
    } catch (Exception $e) {
        echo "❌ Error loading config.php: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ config.php NOT found<br>";
}

// Test database
echo "<br>Testing database:<br>";
try {
    $pdo = new PDO(
        'mysql:host=sql312.infinityfree.com;dbname=if0_42225296_osas',
        'if0_42225296',
        'Igo6XMdVPRwYI3',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Database connected successfully<br>";
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<br><hr>";
echo "<p>If you see this page, PHP is working!</p>";
echo "<p><a href='status.php'>Go to diagnostics →</a></p>";
?>
