<?php

require_once __DIR__ . '/src/Services/OKXService.php';

use ApexTrade\Services\OKXService;

echo "=== OKXService Test ===\n\n";

// Load configuration
$config = require __DIR__ . '/config/config.php';

$apiKey = $config['okx']['api_key'] ?? '';
$apiSecret = $config['okx']['api_secret'] ?? '';
$passphrase = $config['okx']['passphrase'] ?? '';
$apiUrl = $config['okx']['api_url'] ?? 'https://www.okx.com';

// Note: Public endpoints don't require authentication
echo "✓ Configuration loaded\n";
echo "✓ Using API URL: {$apiUrl}\n";
echo "✓ Note: Public leaderboard endpoints don't require API credentials\n\n";

// Initialize service (empty credentials are OK for public endpoints)
$okxService = new OKXService($apiKey, $apiSecret, $passphrase, $apiUrl);
echo "✓ OKXService initialized successfully\n\n";

// Test 1: Fetch public leaderboard (no auth required)
echo "Test 1: Fetching public leaderboard...\n";
$result = $okxService->getLeaderboard([
    'instType' => 'SWAP' // Futures trading
]);

if ($result['success']) {
    echo "✓ Leaderboard fetched successfully!\n";
    echo "✓ Number of traders: " . count($result['data']) . "\n\n";
    
    if (!empty($result['data'])) {
        echo "Top 5 Traders:\n";
        echo str_repeat("-", 80) . "\n";
        
        foreach ($result['data'] as $index => $trader) {
            $num = $index + 1;
            $nickname = $trader['nickName'] ?? 'Unknown';
            $ror = isset($trader['ror']) ? round((float)$trader['ror'] * 100, 2) : 0;
            $winRatio = isset($trader['winRatio']) ? round((float)$trader['winRatio'] * 100, 2) : 0;
            $copiers = $trader['copyTotalNum'] ?? 0;
            $aum = isset($trader['curCopyTotalAmt']) ? number_format((float)$trader['curCopyTotalAmt'], 2) : '0';
            
            echo "{$num}. {$nickname}\n";
            echo "   ROI: {$ror}% | Win Rate: {$winRatio}% | Copiers: {$copiers} | AUM: \${$aum}\n";
            
            if ($index < count($result['data']) - 1) {
                echo "\n";
            }
        }
        echo str_repeat("-", 80) . "\n";
    } else {
        echo "⚠ No traders returned (check if OKX API is accessible)\n";
    }
} else {
    echo "⚠ Leaderboard request failed: {$result['error']}\n";
    echo "This could mean:\n";
    echo "  - OKX API is temporarily unavailable\n";
    echo "  - Network connectivity issues\n";
    echo "  - Rate limiting (try again in a minute)\n";
}

echo "\n=== Tests Complete ===\n";
echo "Check the log file at: storage/logs/okx.log\n";
