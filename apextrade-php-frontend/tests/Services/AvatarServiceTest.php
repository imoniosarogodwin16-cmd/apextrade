<?php

use PHPUnit\Framework\TestCase;
use App\Services\AvatarService;

/**
 * AvatarServiceTest - Unit tests for AvatarService class
 * 
 * Tests avatar generation, caching, and fallback functionality
 */
class AvatarServiceTest extends TestCase
{
    private string $testCacheDir;
    private AvatarService $avatarService;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create temporary cache directory for tests
        $this->testCacheDir = sys_get_temp_dir() . '/avatar_service_test_' . uniqid();
        mkdir($this->testCacheDir, 0755, true);
        
        // Initialize AvatarService with test cache directory
        $this->avatarService = new AvatarService($this->testCacheDir);
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        
        // Clean up test cache directory
        if (is_dir($this->testCacheDir)) {
            $files = glob($this->testCacheDir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->testCacheDir);
        }
    }
    
    /**
     * Test that generateAvatar returns a valid URL
     */
    public function testGenerateAvatarReturnsValidUrl(): void
    {
        $traderId = 'trader_123';
        $avatarUrl = $this->avatarService->generateAvatar($traderId);
        
        $this->assertIsString($avatarUrl);
        $this->assertStringContainsString('https://', $avatarUrl);
        $this->assertStringContainsString('dicebear.com', $avatarUrl);
    }
    
    /**
     * Test that avatar generation is deterministic
     * Same trader ID should always produce the same avatar URL
     */
    public function testAvatarGenerationIsDeterministic(): void
    {
        $traderId = 'trader_456';
        
        $avatar1 = $this->avatarService->generateAvatar($traderId);
        
        // Clear cache and regenerate
        $this->avatarService->clearCache();
        $avatar2 = $this->avatarService->generateAvatar($traderId);
        
        $this->assertEquals($avatar1, $avatar2, 'Same trader ID should produce same avatar URL');
    }
    
    /**
     * Test that different trader IDs produce different avatar URLs
     */
    public function testDifferentTraderIdsProduceDifferentAvatars(): void
    {
        $avatar1 = $this->avatarService->generateAvatar('trader_001');
        $avatar2 = $this->avatarService->generateAvatar('trader_002');
        
        $this->assertNotEquals($avatar1, $avatar2, 'Different trader IDs should produce different avatars');
    }
    
    /**
     * Test that avatars are cached after generation
     */
    public function testAvatarCaching(): void
    {
        $traderId = 'trader_789';
        
        // Generate avatar (should not be cached initially)
        $cachedBefore = $this->avatarService->getCachedAvatar($traderId);
        $this->assertNull($cachedBefore, 'Avatar should not be cached initially');
        
        // Generate avatar
        $generatedUrl = $this->avatarService->generateAvatar($traderId);
        
        // Check that it's now cached
        $cachedAfter = $this->avatarService->getCachedAvatar($traderId);
        $this->assertNotNull($cachedAfter, 'Avatar should be cached after generation');
        $this->assertEquals($generatedUrl, $cachedAfter, 'Cached URL should match generated URL');
    }
    
    /**
     * Test that cached avatars are returned on subsequent calls
     */
    public function testCachedAvatarReturned(): void
    {
        $traderId = 'trader_999';
        
        // Generate and cache avatar
        $firstCall = $this->avatarService->generateAvatar($traderId);
        
        // Second call should return cached avatar (no regeneration)
        $secondCall = $this->avatarService->generateAvatar($traderId);
        
        $this->assertEquals($firstCall, $secondCall, 'Subsequent calls should return cached avatar');
    }
    
    /**
     * Test manual caching of avatar URLs
     */
    public function testManualCacheAvatar(): void
    {
        $traderId = 'trader_manual';
        $customUrl = 'https://example.com/custom_avatar.png';
        
        $result = $this->avatarService->cacheAvatar($traderId, $customUrl);
        
        $this->assertTrue($result, 'cacheAvatar should return true on success');
        
        $cachedUrl = $this->avatarService->getCachedAvatar($traderId);
        $this->assertEquals($customUrl, $cachedUrl, 'Manually cached URL should be retrievable');
    }
    
    /**
     * Test that avatar URL includes trader ID as seed
     */
    public function testAvatarUrlIncludesSeed(): void
    {
        $traderId = 'unique_trader_123';
        $avatarUrl = $this->avatarService->generateAvatar($traderId);
        
        $this->assertStringContainsString('seed=', $avatarUrl, 'Avatar URL should contain seed parameter');
        $this->assertStringContainsString(urlencode($traderId), $avatarUrl, 'Seed should include trader ID');
    }
    
    /**
     * Test avatar generation with trader name
     */
    public function testAvatarGenerationWithName(): void
    {
        $traderId = 'trader_100';
        $traderName = 'John Doe';
        
        $avatarUrl = $this->avatarService->generateAvatar($traderId, $traderName);
        
        $this->assertIsString($avatarUrl);
        $this->assertStringContainsString('seed=', $avatarUrl);
    }
    
    /**
     * Test that numeric trader IDs work correctly
     */
    public function testNumericTraderIds(): void
    {
        $numericId = 12345;
        
        $avatarUrl = $this->avatarService->generateAvatar($numericId);
        
        $this->assertIsString($avatarUrl);
        $this->assertStringContainsString('dicebear.com', $avatarUrl);
        
        // Verify caching works with numeric IDs
        $cachedUrl = $this->avatarService->getCachedAvatar($numericId);
        $this->assertEquals($avatarUrl, $cachedUrl);
    }
    
    /**
     * Test cache clearing functionality
     */
    public function testClearCache(): void
    {
        // Generate and cache some avatars
        $this->avatarService->generateAvatar('trader_1');
        $this->avatarService->generateAvatar('trader_2');
        $this->avatarService->generateAvatar('trader_3');
        
        $sizeBefore = $this->avatarService->getCacheSize();
        $this->assertGreaterThan(0, $sizeBefore, 'Cache should contain avatars');
        
        // Clear cache
        $result = $this->avatarService->clearCache();
        $this->assertTrue($result, 'clearCache should return true');
        
        $sizeAfter = $this->avatarService->getCacheSize();
        $this->assertEquals(0, $sizeAfter, 'Cache should be empty after clearing');
    }
    
    /**
     * Test cache size tracking
     */
    public function testCacheSize(): void
    {
        $this->assertEquals(0, $this->avatarService->getCacheSize(), 'Initial cache size should be 0');
        
        $this->avatarService->generateAvatar('trader_a');
        $this->assertEquals(1, $this->avatarService->getCacheSize());
        
        $this->avatarService->generateAvatar('trader_b');
        $this->assertEquals(2, $this->avatarService->getCacheSize());
        
        $this->avatarService->generateAvatar('trader_c');
        $this->assertEquals(3, $this->avatarService->getCacheSize());
    }
    
    /**
     * Test fallback avatar URL generation
     */
    public function testGetFallbackAvatar(): void
    {
        $traderId = 'trader_fallback';
        
        $fallbackUrl = $this->avatarService->getFallbackAvatar($traderId);
        
        $this->assertIsString($fallbackUrl);
        $this->assertStringContainsString('multiavatar.com', $fallbackUrl);
        $this->assertStringContainsString($traderId, $fallbackUrl);
    }
    
    /**
     * Test that fallback avatars are also cached
     */
    public function testFallbackAvatarCaching(): void
    {
        $traderId = 'trader_fallback_cache';
        
        $fallbackUrl = $this->avatarService->getFallbackAvatar($traderId);
        $cachedUrl = $this->avatarService->getCachedAvatar($traderId);
        
        $this->assertEquals($fallbackUrl, $cachedUrl, 'Fallback avatar should be cached');
    }
    
    /**
     * Test cache persistence across instances
     */
    public function testCachePersistenceAcrossInstances(): void
    {
        $traderId = 'trader_persist';
        
        // Generate avatar with first instance
        $firstInstance = new AvatarService($this->testCacheDir);
        $avatarUrl = $firstInstance->generateAvatar($traderId);
        
        // Create second instance and check if cache is loaded
        $secondInstance = new AvatarService($this->testCacheDir);
        $cachedUrl = $secondInstance->getCachedAvatar($traderId);
        
        $this->assertEquals($avatarUrl, $cachedUrl, 'Cache should persist across service instances');
    }
    
    /**
     * Test DiceBear URL includes proper styling parameters
     */
    public function testDiceBearUrlParameters(): void
    {
        $traderId = 'trader_params';
        $avatarUrl = $this->avatarService->generateAvatar($traderId);
        
        $this->assertStringContainsString('personas/svg', $avatarUrl, 'Should use personas style');
        $this->assertStringContainsString('backgroundColor=', $avatarUrl, 'Should include background color');
        $this->assertStringContainsString('radius=', $avatarUrl, 'Should include border radius');
    }
}
