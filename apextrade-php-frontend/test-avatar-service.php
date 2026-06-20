<?php

/**
 * Simple test runner for AvatarService
 */

// Load autoload if available, otherwise manually require files
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    // Manual loading for testing without composer
    require_once __DIR__ . '/src/Services/AvatarService.php';
}

use App\Services\AvatarService;

$output = "Running AvatarService Tests\n";
$output .= "===========================\n\n";

$passed = 0;
$failed = 0;

// Create temp cache dir for testing
$testCacheDir = sys_get_temp_dir() . '/avatar_service_test_' . uniqid();
mkdir($testCacheDir, 0755, true);

function test($name, $condition, $details = '') {
    global $passed, $failed;
    
    echo "Test: $name... ";
    
    if ($condition) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        if ($details) {
            echo "  $details\n";
        }
        $failed++;
    }
}

try {
    // Test 1: Generate avatar returns valid URL
    $service = new AvatarService($testCacheDir);
    $avatar1 = $service->generateAvatar('trader_123');
    test(
        'generateAvatar returns valid DiceBear URL',
        is_string($avatar1) && 
        strpos($avatar1, 'https://api.dicebear.com') !== false &&
        strpos($avatar1, 'seed=') !== false,
        "Got: $avatar1"
    );
    
    // Test 2: Deterministic generation
    $service2 = new AvatarService($testCacheDir);
    $avatar2 = $service2->generateAvatar('trader_123');
    test(
        'Avatar generation is deterministic (same ID = same URL)',
        $avatar1 === $avatar2,
        "First: $avatar1\nSecond: $avatar2"
    );
    
    // Test 3: Different IDs produce different avatars
    $avatar3 = $service->generateAvatar('trader_456');
    test(
        'Different trader IDs produce different avatars',
        $avatar1 !== $avatar3,
        "trader_123: $avatar1\ntrader_456: $avatar3"
    );
    
    // Test 4: Caching works
    $cached = $service->getCachedAvatar('trader_123');
    test(
        'Avatar is cached after generation',
        $cached === $avatar1,
        "Generated: $avatar1\nCached: $cached"
    );
    
    // Test 5: Manual caching
    $customUrl = 'https://example.com/custom.png';
    $cacheResult = $service->cacheAvatar('custom_trader', $customUrl);
    $retrieved = $service->getCachedAvatar('custom_trader');
    test(
        'Manual caching stores and retrieves URLs',
        $cacheResult === true && $retrieved === $customUrl,
        "Result: $cacheResult, Retrieved: $retrieved"
    );
    
    // Test 6: Cache size tracking
    $cacheSize = $service->getCacheSize();
    test(
        'getCacheSize returns correct count',
        $cacheSize >= 3, // At least trader_123, trader_456, custom_trader
        "Cache size: $cacheSize"
    );
    
    // Test 7: Fallback avatar generation
    $fallback = $service->getFallbackAvatar('fallback_trader');
    test(
        'getFallbackAvatar returns Multiavatar URL',
        is_string($fallback) && 
        strpos($fallback, 'https://api.multiavatar.com') !== false,
        "Got: $fallback"
    );
    
    // Test 8: Numeric trader IDs work
    $numericAvatar = $service->generateAvatar(12345);
    test(
        'Numeric trader IDs work correctly',
        is_string($numericAvatar) && 
        strpos($numericAvatar, 'dicebear.com') !== false,
        "Got: $numericAvatar"
    );
    
    // Test 9: Gender hints are included
    $maleAvatar = $service->generateAvatar('male_trader', null, 'male');
    test(
        'Gender hints are included in URL',
        strpos($maleAvatar, 'gender=male') !== false,
        "Got: $maleAvatar"
    );
    
    // Test 10: Cache persistence across instances
    $newService = new AvatarService($testCacheDir);
    $persistedCache = $newService->getCachedAvatar('trader_123');
    test(
        'Cache persists across service instances',
        $persistedCache === $avatar1,
        "Original: $avatar1\nPersisted: $persistedCache"
    );
    
    // Test 11: Clear cache works
    $clearResult = $service->clearCache();
    $sizeAfterClear = $service->getCacheSize();
    test(
        'clearCache removes all cached avatars',
        $clearResult === true && $sizeAfterClear === 0,
        "Clear result: $clearResult, Size after: $sizeAfterClear"
    );
    
    // Test 12: URL includes proper parameters
    $paramAvatar = $service->generateAvatar('param_test');
    test(
        'Avatar URL includes proper parameters',
        strpos($paramAvatar, 'backgroundColor=') !== false &&
        strpos($paramAvatar, 'radius=') !== false,
        "Got: $paramAvatar"
    );
    
} catch (Exception $e) {
    echo "✗ EXCEPTION: " . $e->getMessage() . "\n";
    echo "  in " . $e->getFile() . " line " . $e->getLine() . "\n";
    $failed++;
}

// Cleanup
if (is_dir($testCacheDir)) {
    $files = glob($testCacheDir . '/*');
    foreach ($files as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
    @rmdir($testCacheDir);
}

// Summary
echo "\n===========================\n";
echo "Test Results:\n";
echo "  Passed: $passed\n";
echo "  Failed: $failed\n";
echo "  Total:  " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\n✓ All tests passed!\n";
    exit(0);
} else {
    echo "\n✗ Some tests failed.\n";
    exit(1);
}
