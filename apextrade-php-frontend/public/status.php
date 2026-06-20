<?php
// Simple status page - just shows if PHP works
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>ApexTrade Status Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; background: white; padding: 20px; border-radius: 8px; }
        .pass { color: #28a745; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 ApexTrade Status Check</h1>
    
    <div class="section">
        <h2>Basic System Info</h2>
        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
        <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
        <p><strong>Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <div class="section">
        <h2>.env File</h2>
        <?php
        $envPath = dirname(__DIR__) . '/.env';
        if (file_exists($envPath)) {
            echo "<p class='pass'>✅ .env file exists</p>";
            if (is_readable($envPath)) {
                echo "<p class='pass'>✅ .env is readable (" . filesize($envPath) . " bytes)</p>";
            } else {
                echo "<p class='fail'>❌ .env NOT readable</p>";
            }
        } else {
            echo "<p class='fail'>❌ .env NOT found</p>";
        }
        ?>
    </div>
    
    <div class="section">
        <h2>Database Connection</h2>
        <?php
        try {
            $pdo = new PDO(
                'mysql:host=sql312.infinityfree.com;dbname=if0_42225296_osas',
                'if0_42225296',
                'Igo6XMdVPRwYI3',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
            );
            echo "<p class='pass'>✅ Database OK</p>";
            $result = $pdo->query('SELECT VERSION()')->fetch(PDO::FETCH_NUM);
            echo "<p>MySQL: " . htmlspecialchars($result[0]) . "</p>";
        } catch (PDOException $e) {
            echo "<p class='fail'>❌ DB Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
    </div>
    
    <div class="section">
        <h2>Try to Load Application</h2>
        <?php
        try {
            require_once dirname(__DIR__) . '/src/autoload.php';
            require_once dirname(__DIR__) . '/config/config.php';
            echo "<p class='pass'>✅ Application files loaded</p>";
            if (class_exists('App\Core\Router')) {
                echo "<p class='pass'>✅ Router class found</p>";
            } else {
                echo "<p class='fail'>❌ Router class NOT found</p>";
            }
        } catch (Exception $e) {
            echo "<p class='fail'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
    </div>
    
    <div class="section">
        <p><a href="index.php">Try Main App →</a></p>
    </div>
</div>
</body>
</html>
