<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexTrade - Navigation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }
        header h1 { font-size: 2.5em; margin-bottom: 10px; }
        header p { font-size: 1.1em; opacity: 0.9; }
        .content {
            padding: 40px;
        }
        .section {
            margin: 30px 0;
        }
        .section h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .nav-link {
            display: block;
            padding: 20px;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        .nav-link:hover {
            border-color: #667eea;
            background: #f0f3ff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }
        .nav-link strong {
            display: block;
            color: #667eea;
            margin-bottom: 5px;
            font-size: 1.1em;
        }
        .nav-link small {
            color: #666;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .info-box h3 {
            color: #2196F3;
            margin-bottom: 10px;
        }
        .info-box p {
            margin: 5px 0;
            color: #333;
        }
        code {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
        .status {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .status strong {
            color: #28a745;
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>🚀 ApexTrade</h1>
        <p>Navigate the Application</p>
    </header>
    
    <div class="content">
        <div class="status">
            <strong>✅ Server Status:</strong> Application is running on InfinityFree
        </div>
        
        <div class="info-box">
            <h3>ℹ️ How to Navigate</h3>
            <p>InfinityFree doesn't support clean URLs. Use query parameters instead:</p>
            <p><code>/app.php?page=dashboard</code></p>
            <p>Click any link below to navigate through the application.</p>
        </div>
        
        <div class="section">
            <h2>📄 Public Pages</h2>
            <div class="nav-grid">
                <a href="app.php?page=home" class="nav-link">
                    <strong>🏠 Home</strong>
                    <small>Landing page</small>
                </a>
                <a href="app.php?page=features" class="nav-link">
                    <strong>✨ Features</strong>
                    <small>Platform features</small>
                </a>
                <a href="app.php?page=platform" class="nav-link">
                    <strong>📊 Platform</strong>
                    <small>How it works</small>
                </a>
                <a href="app.php?page=pricing" class="nav-link">
                    <strong>💰 Pricing</strong>
                    <small>Pricing plans</small>
                </a>
                <a href="app.php?page=security" class="nav-link">
                    <strong>🔒 Security</strong>
                    <small>Security info</small>
                </a>
                <a href="app.php?page=contact" class="nav-link">
                    <strong>📧 Contact</strong>
                    <small>Contact us</small>
                </a>
            </div>
        </div>
        
        <div class="section">
            <h2>🔐 User Pages</h2>
            <div class="nav-grid">
                <a href="app.php?page=login" class="nav-link">
                    <strong>🔑 Login</strong>
                    <small>Sign in</small>
                </a>
                <a href="app.php?page=register" class="nav-link">
                    <strong>📝 Register</strong>
                    <small>Create account</small>
                </a>
                <a href="app.php?page=dashboard" class="nav-link">
                    <strong>📈 Dashboard</strong>
                    <small>User dashboard</small>
                </a>
                <a href="app.php?page=traders" class="nav-link">
                    <strong>👥 Traders</strong>
                    <small>Browse traders</small>
                </a>
                <a href="app.php?page=portfolio" class="nav-link">
                    <strong>💼 Portfolio</strong>
                    <small>Your portfolio</small>
                </a>
                <a href="app.php?page=wallet" class="nav-link">
                    <strong>💳 Wallet</strong>
                    <small>Manage wallet</small>
                </a>
            </div>
        </div>
        
        <div class="section">
            <h2>⚙️ Admin</h2>
            <div class="nav-grid">
                <a href="app.php?page=admin" class="nav-link">
                    <strong>🛠️ Admin Panel</strong>
                    <small>Administration</small>
                </a>
            </div>
        </div>
        
        <div class="info-box">
            <h3>📱 Direct Access</h3>
            <p>You can also access static pages directly:</p>
            <p>
                <a href="index.html">index.html</a> |
                <a href="features.html">features.html</a> |
                <a href="hello.php">hello.php</a> |
                <a href="status.php">status.php</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
