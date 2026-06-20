<?php
// DIRECT PHP TEST - Bypasses .htaccess completely
// This file is called directly, no URL rewriting needed

// Simple routing based on query parameter
$page = $_GET['page'] ?? 'home';

// Load configuration
$apiBaseUrl = 'http://localhost:8081/api/v1';
?>
<!DOCTYPE html>
<html>
<head>
    <title>ApexTrade - Direct Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            min-height: 100vh;
        }
        .container {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 30px;
            backdrop-filter: blur(10px);
        }
        h1 {
            color: #00d4ff;
            border-bottom: 2px solid #00d4ff;
            padding-bottom: 10px;
        }
        .success {
            background: rgba(40, 167, 69, 0.3);
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .info {
            background: rgba(23, 162, 184, 0.3);
            border-left: 4px solid #17a2b8;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .warning {
            background: rgba(255, 193, 7, 0.3);
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        a {
            color: #00d4ff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        code {
            background: rgba(0,0,0,0.3);
            padding: 2px 8px;
            border-radius: 3px;
            font-family: monospace;
        }
        .nav {
            margin: 20px 0;
            padding: 15px;
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
        }
        .nav a {
            margin-right: 20px;
            padding: 8px 15px;
            background: rgba(0, 212, 255, 0.2);
            border-radius: 5px;
        }
        .nav a:hover {
            background: rgba(0, 212, 255, 0.4);
        }
        .api-result {
            background: rgba(0,0,0,0.4);
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
            white-space: pre-wrap;
            font-family: monospace;
            font-size: 12px;
            max-height: 300px;
            overflow: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎉 ApexTrade Frontend - Direct Test Success!</h1>
        
        <div class="success">
            <strong>✅ Frontend is Working!</strong><br>
            PHP Version: <?php echo PHP_VERSION; ?><br>
            Current Time: <?php echo date('Y-m-d H:i:s'); ?><br>
            Protocol: HTTP (not HTTPS - this is correct for localhost!)
        </div>
        
        <div class="nav">
            <strong>Test Links:</strong><br><br>
            <a href="?page=home">🏠 Home</a>
            <a href="?page=api">🔗 API Test</a>
            <a href="?page=traders">👥 Traders</a>
            <a href="?page=markets">📊 Markets</a>
        </div>
        
        <?php if ($page === 'home'): ?>
            <div class="info">
                <h2>🏠 Welcome to ApexTrade</h2>
                <p>This is a direct PHP test that bypasses URL rewriting.</p>
                <p>The full frontend should be at: <code>http://localhost/apextrading/apextrade-php-frontend/public/</code></p>
            </div>
        <?php elseif ($page === 'api'): ?>
            <div class="info">
                <h2>🔗 API Connection Test</h2>
                <p>Testing connection to plain PHP backend...</p>
            </div>
            
            <?php
            // Test API connection
            $apiUrl = $apiBaseUrl . '/traders';
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'ignore_errors' => true
                ]
            ]);
            $result = @file_get_contents($apiUrl, false, $context);
            ?>
            
            <?php if ($result !== false): ?>
                <div class="success">
                    <strong>✅ API Connection Successful!</strong>
                </div>
                <div class="api-result"><?php echo htmlspecialchars($result); ?></div>
            <?php else: ?>
                <div class="warning">
                    <strong>⚠️ API Connection Failed</strong><br>
                    Make sure the plain PHP backend is running.<br>
                    URL: <code><?php echo $apiUrl; ?></code>
                </div>
            <?php endif; ?>
            
        <?php elseif ($page === 'traders'): ?>
            <div class="info">
                <h2>👥 Traders List</h2>
                <p>Fetching traders from API...</p>
            </div>
            
            <?php
            $apiUrl = $apiBaseUrl . '/traders';
            $result = @file_get_contents($apiUrl, false, $context);
            ?>
            
            <div class="api-result"><?php echo $result ? htmlspecialchars($result) : 'Failed to load traders'; ?></div>
            
        <?php elseif ($page === 'markets'): ?>
            <div class="info">
                <h2>📊 Markets</h2>
                <p>Fetching markets from API...</p>
            </div>
            
            <?php
            $apiUrl = $apiBaseUrl . '/markets';
            $result = @file_get_contents($apiUrl, false, $context);
            ?>
            
            <div class="api-result"><?php echo $result ? htmlspecialchars($result) : 'Failed to load markets'; ?></div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);">
            <h3>🔧 Troubleshooting</h3>
            <ul>
                <li>Using <code>http://</code> not <code>https://</code>? ✅ Good!</li>
                <li>Backend should be running at <code>http://localhost:8081/api/v1</code>.</li>
                <li>SSL error? Make sure URL starts with <code>http://</code></li>
            </ul>
        </div>
    </div>
</body>
</html>
