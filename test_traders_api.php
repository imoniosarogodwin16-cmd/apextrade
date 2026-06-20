<?php
// Simple test script to verify traders API is working

echo "Testing Traders API Integration\n";
echo "=================================\n\n";

// Test 1: Backend API directly
echo "1. Testing Backend API (localhost:8081)...\n";
$ch = curl_init('http://localhost:8081/api/v1/traders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);
    $traderCount = count($data['data'] ?? []);
    $okxCount = $data['meta']['okx_traders_count'] ?? 0;
    echo "   ✓ Backend API working!\n";
    echo "   - Total traders: $traderCount\n";
    echo "   - OKX traders: $okxCount\n";
} else {
    echo "   ✗ Backend API failed (HTTP $httpCode)\n";
    exit(1);
}

echo "\n2. Testing Frontend Cache Directory...\n";
$cacheDir = __DIR__ . '/apextrade-php-frontend/storage/cache/traders';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
    echo "   ✓ Created cache directory\n";
} else {
    echo "   ✓ Cache directory exists\n";
}

if (is_writable($cacheDir)) {
    echo "   ✓ Cache directory is writable\n";
} else {
    echo "   ✗ Cache directory is NOT writable\n";
}

echo "\n3. Checking Frontend Configuration...\n";
$envFile = __DIR__ . '/apextrade-php-frontend/.env';
if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (strpos($envContent, 'API_BASE_URL') !== false) {
        preg_match('/API_BASE_URL=(.+)/', $envContent, $matches);
        $apiUrl = trim($matches[1] ?? 'NOT SET');
        echo "   ✓ .env file exists\n";
        echo "   - API_BASE_URL: $apiUrl\n";
        
        if ($apiUrl === 'http://localhost:8081') {
            echo "   ✓ API URL is correct!\n";
        } else {
            echo "   ✗ API URL should be http://localhost:8081\n";
        }
    }
} else {
    echo "   ⚠ .env file not found\n";
}

echo "\n4. Testing Frontend ApiClient...\n";
require_once __DIR__ . '/apextrade-php-frontend/src/autoload.php';

use App\Core\ApiClient;

$api = new ApiClient('http://localhost:8081');
$result = $api->get('/api/v1/traders', ['per_page' => 5]);

if ($result['success']) {
    $traders = $result['data'] ?? [];
    echo "   ✓ ApiClient working!\n";
    echo "   - Traders returned: " . count($traders) . "\n";
    
    // Check for OKX traders
    $okxTraders = array_filter($traders, function($t) {
        return ($t['source'] ?? '') === 'okx';
    });
    echo "   - OKX traders: " . count($okxTraders) . "\n";
} else {
    echo "   ✗ ApiClient failed\n";
    echo "   - Error: " . json_encode($result['error']) . "\n";
}

echo "\n✅ All tests completed!\n";
echo "\nNow visit: http://localhost:8080/traders\n";
echo "(Make sure you're logged in first at http://localhost:8080/login)\n";
