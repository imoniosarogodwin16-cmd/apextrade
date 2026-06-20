<?php
// Simple frontend test - no SSL, no sessions, just plain PHP
?>
<!DOCTYPE html>
<html>
<head>
    <title>Frontend Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 10px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { border-left: 4px solid #28a745; }
        .info { border-left: 4px solid #17a2b8; }
        h1 { color: #333; }
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <h1>🎉 Frontend Test - Success!</h1>
    
    <div class="box success">
        <h2>✓ Frontend is Working</h2>
        <p>PHP Version: <?php echo PHP_VERSION; ?></p>
        <p>Current Time: <?php echo date('Y-m-d H:i:s'); ?></p>
        <p>Server: <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
    </div>
    
    <div class="box info">
        <h2>Protocol Information</h2>
        <p>Protocol: <strong><?php echo isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'HTTPS (Secure)' : 'HTTP (Not Secure)'; ?></strong></p>
        <p>Requested URL: <code><?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?></code></p>
        <p>Host: <code><?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?></code></p>
    </div>
    
    <div class="box info">
        <h2>Next Steps</h2>
        <ol>
            <li>If you see this page using HTTP (not HTTPS), the frontend is configured correctly!</li>
            <li>Test the backend: <a href="http://localhost:8081/api/v1/test-json" target="_blank">http://localhost:8081/api/v1/test-json</a></li>
            <li>Try the main frontend: <a href="http://localhost/apextrading/apextrade-php-frontend/public/">http://localhost/apextrading/apextrade-php-frontend/public/</a></li>
        </ol>
    </div>
</body>
</html>
