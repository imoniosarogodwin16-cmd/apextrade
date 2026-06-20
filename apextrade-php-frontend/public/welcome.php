<?php
/**
 * Welcome Page - Simple test that the application works
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexTrade - Welcome</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 600px;
            padding: 40px;
            text-align: center;
        }
        h1 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 2.5em;
        }
        .status {
            margin: 30px 0;
            padding: 20px;
            background: #f0f0f0;
            border-radius: 8px;
        }
        .status-item {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 10px 0;
            font-size: 1.1em;
        }
        .pass { color: #28a745; }
        .fail { color: #dc3545; }
        .links {
            margin-top: 30px;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
            border: none;
            font-size: 1em;
            cursor: pointer;
        }
        .btn:hover {
            background: #764ba2;
        }
        .btn.secondary {
            background: #6c757d;
        }
        .btn.secondary:hover {
            background: #5a6268;
        }
        .info {
            margin-top: 30px;
            padding: 20px;
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            text-align: left;
        }
        .info h3 {
            color: #2196F3;
            margin-bottom: 10px;
        }
        .info p {
            margin: 5px 0;
            font-size: 0.95em;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 ApexTrade</h1>
    <p>Welcome to ApexTrade Platform</p>
    
    <div class="status">
        <div class="status-item">
            <span class="pass">✅ PHP Running</span>
        </div>
        <div class="status-item">
            <span class="pass">✅ Server Responsive</span>
        </div>
        <?php
        try {
            $pdo = new PDO(
                'mysql:host=sql312.infinityfree.com;dbname=if0_42225296_osas',
                'if0_42225296',
                'Igo6XMdVPRwYI3',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
            );
            echo '<div class="status-item"><span class="pass">✅ Database Connected</span></div>';
        } catch (PDOException $e) {
            echo '<div class="status-item"><span class="fail">❌ Database Error: ' . htmlspecialchars($e->getMessage()) . '</span></div>';
        }
        ?>
    </div>
    
    <div class="info">
        <h3>ℹ️ System Information</h3>
        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
        <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
        <p><strong>Current Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <div class="links">
        <a href="hello.php" class="btn secondary">Test PHP</a>
        <a href="status.php" class="btn secondary">Diagnostics</a>
        <a href="test.php" class="btn secondary">Full Test</a>
        <a href="/" class="btn">Go to Home</a>
    </div>
    
    <div class="info" style="margin-top: 30px; background: #fff3cd; border-left-color: #ffc107;">
        <h3 style="color: #856404;">⚠️ Note</h3>
        <p>The full application requires proper URL routing which may not be available on this hosting.</p>
        <p>The static pages (index.html, features.html, etc.) can be accessed directly.</p>
        <p>For dynamic features, contact your hosting provider about enabling mod_rewrite.</p>
    </div>
</div>
</body>
</html>
