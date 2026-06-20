<?php

/**
 * Test file for BybitService
 * 
 * This file demonstrates how to use the BybitService class
 * and verifies that it's working correctly.
 */

require __DIR__ . '/src/autoload.php';

use ApexTrade\Services\BybitService;

// Load environment variables
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Get API credentials from environment
$apiKey = $_ENV['BYBIT_API_KEY'] ?? '';
$apiSecret = $_ENV['BYBIT_API_SECRET'] ?? '';
$apiUrl = $_ENV['BYBIT_API_URL'] ?? 'https://api.bybit.com';

echo "=== BybitService Test ===\n\n";

// Check if credentials are set
if (empty($apiKey) || empty($apiSecret)) {
    echo "❌ Error: BYBIT_API_KEY and BYBIT_API_SECRET must be set in .env file\n";
    echo "Please update the .env file with your Bybit API credentials.\n\n";
    exit(1);
}

echo "✓ API credentials loaded\n";
echo "✓ Using API URL: {$apiUrl}\n\n";

try {
    // Initialize BybitService
    $bybitService = new BybitService($apiKey, $apiSecret, $apiUrl);
    echo "✓ BybitService initialized successfully\n\n";
    
    // Test 1: Get Leaderboard
    echo "Test 1: Fetching leaderboard...\n";
    $leaderboard = $bybitService->getLeaderboard([
        'limit' => 5,
        'timeframe' => '30d'
    ]);
    
    if ($leaderboard['success']) {
        echo "✓ Leaderboard fetched successfully\n";
        echo "  Traders count: " . count($leaderboard['data']['list'] ?? []) . "\n";
    } else {
        echo "⚠ Leaderboard request failed: " . $leaderboard['error'] . "\n";
        echo "  This is expected if API credentials are invalid or API is unavailable\n";
    }
    echo "\n";
    
    // Test 2: Get Trader Details (only if leaderboard was successful)
    if ($leaderboard['success'] && !empty($leaderboard['data']['list'])) {
        $firstTrader = $leaderboard['data']['list'][0];
        $traderId = $firstTrader['traderUid'] ?? null;
        
        if ($traderId) {
            echo "Test 2: Fetching trader details for ID: {$traderId}...\n";
            $details = $bybitService->getTraderDetails($traderId);
            
            if ($details['success']) {
                echo "✓ Trader details fetched successfully\n";
                echo "  Trader name: " . ($details['data']['traderName'] ?? 'N/A') . "\n";
            } else {
                echo "⚠ Trader details request failed: " . $details['error'] . "\n";
            }
            echo "\n";
        }
    }
    
    echo "=== Tests Complete ===\n\n";
    echo "Check the log file at: storage/logs/bybit.log\n";
    
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
