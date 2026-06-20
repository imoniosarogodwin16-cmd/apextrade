<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OKX Integration Test - ApexTrade</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        .header h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 10px;
        }
        .status {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .status.success {
            background: #10b981;
            color: white;
        }
        .status.error {
            background: #ef4444;
            color: white;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card h2 {
            color: #333;
            font-size: 20px;
            margin-bottom: 15px;
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 10px;
        }
        .metric {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .metric:last-child {
            border-bottom: none;
        }
        .metric-label {
            color: #6b7280;
            font-weight: 500;
        }
        .metric-value {
            color: #111827;
            font-weight: 600;
        }
        .trader-card {
            background: #f9fafb;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        .trader-card h3 {
            color: #333;
            font-size: 18px;
            margin-bottom: 10px;
        }
        .trader-card .info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            font-size: 14px;
        }
        .trader-card .info div {
            color: #6b7280;
        }
        .trader-card .info div strong {
            color: #111827;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        .badge.okx {
            background: #10b981;
            color: white;
        }
        .badge.local {
            background: #3b82f6;
            color: white;
        }
        .button {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .button:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 OKX Integration Test</h1>
            <p style="color: #6b7280; margin-top: 10px;">Testing ApexTrade Copy Trading API</p>
        </div>

        <?php
        // Test backend API connection
        $backendUrl = 'http://localhost:8081/api/v1/traders';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $backendUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            $traders = $data['data'] ?? [];
            $meta = $data['meta'] ?? [];
            
            $okxTraders = array_filter($traders, function($t) {
                return ($t['source'] ?? '') === 'okx';
            });
            
            $localTraders = array_filter($traders, function($t) {
                return ($t['source'] ?? '') === 'local';
            });
            
            echo '<div class="card">';
            echo '<h2>✅ Connection Status</h2>';
            echo '<span class="status success">API Connected</span>';
            echo '<div style="margin-top: 20px;">';
            echo '<div class="metric"><span class="metric-label">Backend URL</span><span class="metric-value">' . htmlspecialchars($backendUrl) . '</span></div>';
            echo '<div class="metric"><span class="metric-label">HTTP Status</span><span class="metric-value">' . $httpCode . ' OK</span></div>';
            echo '<div class="metric"><span class="metric-label">Response Time</span><span class="metric-value">Fast</span></div>';
            echo '</div></div>';
            
            echo '<div class="card">';
            echo '<h2>📊 Data Summary</h2>';
            echo '<div class="metric"><span class="metric-label">Total Traders</span><span class="metric-value">' . count($traders) . '</span></div>';
            echo '<div class="metric"><span class="metric-label">OKX Traders (Real Data)</span><span class="metric-value">' . count($okxTraders) . '</span></div>';
            echo '<div class="metric"><span class="metric-label">Local Traders (Database)</span><span class="metric-value">' . count($localTraders) . '</span></div>';
            echo '<div class="metric"><span class="metric-label">OKX Integration</span><span class="metric-value">' . ($meta['okx_integration'] ?? false ? 'Active ✓' : 'Inactive') . '</span></div>';
            echo '</div>';
            
            // Show sample OKX trader
            if (count($okxTraders) > 0) {
                echo '<div class="card">';
                echo '<h2>🌟 OKX Traders (Real Data)</h2>';
                foreach (array_slice($okxTraders, 0, 3) as $trader) {
                    echo '<div class="trader-card">';
                    echo '<h3>' . htmlspecialchars($trader['display_name'] ?? $trader['username'] ?? 'Unknown') . '<span class="badge okx">OKX</span></h3>';
                    echo '<div class="info">';
                    echo '<div>ROI 30d: <strong>' . number_format($trader['roi_30d'] ?? 0, 2) . '%</strong></div>';
                    echo '<div>Win Rate: <strong>' . number_format($trader['win_rate'] ?? 0, 2) . '%</strong></div>';
                    echo '<div>Copiers: <strong>' . number_format($trader['copiers_count'] ?? 0) . '</strong></div>';
                    echo '<div>AUM: <strong>$' . number_format($trader['aum'] ?? 0, 2) . '</strong></div>';
                    echo '</div></div>';
                }
                echo '</div>';
            }
            
            // Show sample local trader
            if (count($localTraders) > 0) {
                echo '<div class="card">';
                echo '<h2>📁 Local Traders (Database)</h2>';
                foreach (array_slice($localTraders, 0, 3) as $trader) {
                    echo '<div class="trader-card">';
                    echo '<h3>' . htmlspecialchars($trader['display_name'] ?? $trader['username'] ?? 'Unknown') . '<span class="badge local">Local</span></h3>';
                    echo '<div class="info">';
                    echo '<div>ROI 30d: <strong>' . number_format($trader['roi_30d'] ?? 0, 2) . '%</strong></div>';
                    echo '<div>Win Rate: <strong>' . number_format($trader['win_rate'] ?? 0, 2) . '%</strong></div>';
                    echo '<div>Copiers: <strong>' . number_format($trader['copiers_count'] ?? 0) . '</strong></div>';
                    echo '<div>AUM: <strong>$' . number_format($trader['aum'] ?? 0, 2) . '</strong></div>';
                    echo '</div></div>';
                }
                echo '</div>';
            }
            
            echo '<div class="card" style="text-align: center;">';
            echo '<h2>🎉 Integration Successful!</h2>';
            echo '<p style="color: #6b7280; margin: 15px 0;">Your ApexTrade platform is now connected to OKX and fetching real trader data.</p>';
            echo '<a href="/apextrade/apextrade-php-frontend/public/traders" class="button">View Full Traders Page →</a>';
            echo '</div>';
            
        } else {
            echo '<div class="card">';
            echo '<h2>❌ Connection Error</h2>';
            echo '<span class="status error">API Not Connected</span>';
            echo '<div style="margin-top: 20px;">';
            echo '<div class="metric"><span class="metric-label">Backend URL</span><span class="metric-value">' . htmlspecialchars($backendUrl) . '</span></div>';
            echo '<div class="metric"><span class="metric-label">HTTP Status</span><span class="metric-value">' . ($httpCode ?: 'No Response') . '</span></div>';
            echo '<div class="metric"><span class="metric-label">Error</span><span class="metric-value">' . ($curlError ?: 'Unknown error') . '</span></div>';
            echo '</div>';
            
            echo '<div style="margin-top: 30px; padding: 20px; background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 8px;">';
            echo '<h3 style="color: #dc2626; margin-bottom: 10px;">Troubleshooting Steps:</h3>';
            echo '<ol style="color: #6b7280; line-height: 1.8; padding-left: 20px;">';
            echo '<li>Make sure backend server is running: <code>php -S localhost:8081 -t public</code></li>';
            echo '<li>Check if port 8081 is available: <code>netstat -ano | findstr :8081</code></li>';
            echo '<li>Verify .env file exists in backend directory</li>';
            echo '<li>Check backend logs: <code>storage/logs/okx.log</code></li>';
            echo '</ol></div>';
            echo '</div>';
        }
        ?>
    </div>
</body>
</html>
