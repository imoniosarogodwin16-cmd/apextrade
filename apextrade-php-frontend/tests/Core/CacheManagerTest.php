<?php

namespace Tests\Core;

use PHPUnit\Framework\TestCase;
use App\Core\CacheManager;

require_once __DIR__ . '/../../src/Core/CacheManager.php';

/**
 * Unit tests for CacheManager
 * 
 * Tests cache storage, retrieval, expiration, deletion, and error handling.
 * Requirements: 3.1, 3.2, 3.3, 3.4, 3.5
 */
class CacheManagerTest extends TestCase
{
    private string $testCacheDir;
    private CacheManager $cache;
    
    protected function setUp(): void
    {
        // Create a temporary cache directory for testing
        $this->testCacheDir = sys_get_temp_dir() . '/test_cache_' . uniqid();
        mkdir($this->testCacheDir, 0755, true);
        
        $this->cache = new CacheManager($this->testCacheDir);
    }
    
    protected function tearDown(): void
    {
        // Clean up test cache directory
        $this->removeDirectory($this->testCacheDir);
    }
    
    /**
     * Helper method to recursively remove directory
     */
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        
        @rmdir($dir);
    }
    
    /**
     * Test that cache directory is created if it doesn't exist
     * Requirement 3.1
     */
    public function testCacheDirectoryCreation(): void
    {
        $nonExistentDir = sys_get_temp_dir() . '/cache_test_' . uniqid();
        $cache = new CacheManager($nonExistentDir);
        
        $this->assertTrue(is_dir($nonExistentDir), 'Cache directory should be created');
        
        // Clean up
        @rmdir($nonExistentDir);
    }
    
    /**
     * Test set() and get() methods for basic cache storage
     * Requirements: 3.1, 3.2
     */
    public function testSetAndGet(): void
    {
        $key = 'test_key';
        $data = ['name' => 'John', 'age' => 30];
        
        $result = $this->cache->set($key, $data);
        $this->assertTrue($result, 'set() should return true on success');
        
        $retrieved = $this->cache->get($key);
        $this->assertEquals($data, $retrieved, 'Retrieved data should match stored data');
    }
    
    /**
     * Test get() returns null for non-existent key
     * Requirement 3.1
     */
    public function testGetNonExistentKey(): void
    {
        $result = $this->cache->get('nonexistent_key');
        $this->assertNull($result, 'get() should return null for non-existent key');
    }
    
    /**
     * Test cache expiration with default TTL (5 minutes)
     * Requirements: 3.2, 3.4
     */
    public function testCacheExpirationWithDefaultTtl(): void
    {
        $key = 'expire_test';
        $data = 'test_data';
        
        // Set cache with default TTL (300 seconds)
        $this->cache->set($key, $data);
        
        // Verify data is available
        $this->assertEquals($data, $this->cache->get($key));
        
        // Manually modify the cache file to simulate expiration
        $cacheFile = $this->testCacheDir . '/expire_test.json';
        $content = json_decode(file_get_contents($cacheFile), true);
        $content['timestamp'] = time() - 301; // Make it expired (301 seconds old)
        file_put_contents($cacheFile, json_encode($content));
        
        // Verify data is now null (expired)
        $result = $this->cache->get($key);
        $this->assertNull($result, 'get() should return null for expired cache');
        
        // Verify cache file was deleted after expiration check
        $this->assertFalse(file_exists($cacheFile), 'Expired cache file should be deleted');
    }
    
    /**
     * Test cache expiration with custom TTL
     * Requirements: 3.2, 3.4
     */
    public function testCacheExpirationWithCustomTtl(): void
    {
        $key = 'custom_ttl_test';
        $data = 'test_data';
        $customTtl = 60; // 1 minute
        
        $this->cache->set($key, $data, $customTtl);
        
        // Verify data is available
        $this->assertEquals($data, $this->cache->get($key));
        
        // Manually modify to simulate expiration
        $cacheFile = $this->testCacheDir . '/custom_ttl_test.json';
        $content = json_decode(file_get_contents($cacheFile), true);
        $content['timestamp'] = time() - 61; // Make it expired (61 seconds old)
        file_put_contents($cacheFile, json_encode($content));
        
        // Verify data is now null
        $result = $this->cache->get($key);
        $this->assertNull($result, 'get() should return null for expired cache with custom TTL');
    }
    
    /**
     * Test isExpired() method
     * Requirement 3.4
     */
    public function testIsExpired(): void
    {
        $key = 'expiry_check';
        $data = 'test_data';
        
        // Non-existent key should be considered expired
        $this->assertTrue($this->cache->isExpired($key), 'Non-existent key should be expired');
        
        // Set cache
        $this->cache->set($key, $data);
        
        // Should not be expired immediately
        $this->assertFalse($this->cache->isExpired($key), 'Fresh cache should not be expired');
        
        // Manually modify to make it expired
        $cacheFile = $this->testCacheDir . '/expiry_check.json';
        $content = json_decode(file_get_contents($cacheFile), true);
        $content['timestamp'] = time() - 301;
        file_put_contents($cacheFile, json_encode($content));
        
        // Should now be expired
        $this->assertTrue($this->cache->isExpired($key), 'Old cache should be expired');
    }
    
    /**
     * Test delete() method
     * Requirements: 3.1, 3.4
     */
    public function testDelete(): void
    {
        $key = 'delete_test';
        $data = 'test_data';
        
        $this->cache->set($key, $data);
        $this->assertEquals($data, $this->cache->get($key));
        
        $result = $this->cache->delete($key);
        $this->assertTrue($result, 'delete() should return true on success');
        
        $this->assertNull($this->cache->get($key), 'get() should return null after delete');
    }
    
    /**
     * Test delete() with non-existent key
     */
    public function testDeleteNonExistentKey(): void
    {
        $result = $this->cache->delete('nonexistent_key');
        $this->assertTrue($result, 'delete() should return true even for non-existent key');
    }
    
    /**
     * Test clear() method removes all cache entries
     * Requirement 3.4
     */
    public function testClear(): void
    {
        // Set multiple cache entries
        $this->cache->set('key1', 'value1');
        $this->cache->set('key2', 'value2');
        $this->cache->set('key3', 'value3');
        
        // Verify entries exist
        $this->assertEquals('value1', $this->cache->get('key1'));
        $this->assertEquals('value2', $this->cache->get('key2'));
        $this->assertEquals('value3', $this->cache->get('key3'));
        
        // Clear cache
        $result = $this->cache->clear();
        $this->assertTrue($result, 'clear() should return true on success');
        
        // Verify all entries are gone
        $this->assertNull($this->cache->get('key1'));
        $this->assertNull($this->cache->get('key2'));
        $this->assertNull($this->cache->get('key3'));
    }
    
    /**
     * Test clear() on empty cache directory
     */
    public function testClearEmptyDirectory(): void
    {
        $result = $this->cache->clear();
        $this->assertTrue($result, 'clear() should return true even on empty directory');
    }
    
    /**
     * Test JSON serialization for cache storage
     * Requirement 3.1
     */
    public function testJsonSerialization(): void
    {
        $key = 'json_test';
        $data = [
            'string' => 'value',
            'number' => 42,
            'float' => 3.14,
            'boolean' => true,
            'array' => [1, 2, 3],
            'nested' => ['a' => 'b', 'c' => ['d' => 'e']]
        ];
        
        $this->cache->set($key, $data);
        $retrieved = $this->cache->get($key);
        
        $this->assertEquals($data, $retrieved, 'Complex data structures should be preserved');
        
        // Verify file contains valid JSON
        $cacheFile = $this->testCacheDir . '/json_test.json';
        $content = file_get_contents($cacheFile);
        $decoded = json_decode($content, true);
        
        $this->assertNotNull($decoded, 'Cache file should contain valid JSON');
        $this->assertArrayHasKey('timestamp', $decoded);
        $this->assertArrayHasKey('ttl', $decoded);
        $this->assertArrayHasKey('data', $decoded);
    }
    
    /**
     * Test cache key format: traders_{params_hash}.json
     * Requirement: Cache key format specification
     */
    public function testCacheKeyFormat(): void
    {
        $key = 'traders_abc123def456';
        $data = ['trader' => 'data'];
        
        $this->cache->set($key, $data);
        
        $expectedFile = $this->testCacheDir . '/traders_abc123def456.json';
        $this->assertTrue(file_exists($expectedFile), 'Cache file should use correct key format');
        
        $retrieved = $this->cache->get($key);
        $this->assertEquals($data, $retrieved);
    }
    
    /**
     * Test cache key sanitization prevents directory traversal
     * Security requirement
     */
    public function testCacheKeySanitization(): void
    {
        $maliciousKey = '../../../etc/passwd';
        $data = 'test_data';
        
        $this->cache->set($maliciousKey, $data);
        
        // Verify the key was sanitized
        $files = scandir($this->testCacheDir);
        $jsonFiles = array_filter($files, fn($f) => pathinfo($f, PATHINFO_EXTENSION) === 'json');
        
        $this->assertCount(1, $jsonFiles, 'Should create exactly one cache file');
        $this->assertStringNotContainsString('..', $jsonFiles[array_key_first($jsonFiles)], 'File name should not contain directory traversal');
    }
    
    /**
     * Test handling of malformed cache file
     * Requirement 3.1 (error handling)
     */
    public function testMalformedCacheFile(): void
    {
        $key = 'malformed_test';
        $cacheFile = $this->testCacheDir . '/malformed_test.json';
        
        // Create a malformed cache file
        file_put_contents($cacheFile, 'invalid json {{{');
        
        $result = $this->cache->get($key);
        $this->assertNull($result, 'get() should return null for malformed cache file');
    }
    
    /**
     * Test handling of cache file with missing fields
     * Requirement 3.1 (error handling)
     */
    public function testCacheFileWithMissingFields(): void
    {
        $key = 'incomplete_test';
        $cacheFile = $this->testCacheDir . '/incomplete_test.json';
        
        // Create cache file with missing 'data' field
        $incomplete = json_encode(['timestamp' => time(), 'ttl' => 300]);
        file_put_contents($cacheFile, $incomplete);
        
        $result = $this->cache->get($key);
        $this->assertNull($result, 'get() should return null for incomplete cache file');
    }
    
    /**
     * Test default TTL is 5 minutes (300 seconds)
     * Requirement 3.2
     */
    public function testDefaultTtlIsFiveMinutes(): void
    {
        $key = 'default_ttl_test';
        $data = 'test_data';
        
        $this->cache->set($key, $data);
        
        $cacheFile = $this->testCacheDir . '/default_ttl_test.json';
        $content = json_decode(file_get_contents($cacheFile), true);
        
        $this->assertEquals(300, $content['ttl'], 'Default TTL should be 300 seconds (5 minutes)');
    }
    
    /**
     * Test cache persists across CacheManager instances
     * Requirement 3.3
     */
    public function testCachePersistsAcrossInstances(): void
    {
        $key = 'persist_test';
        $data = ['test' => 'data'];
        
        // Set cache with first instance
        $this->cache->set($key, $data);
        
        // Create new instance with same directory
        $newCache = new CacheManager($this->testCacheDir);
        
        // Retrieve data with new instance
        $retrieved = $newCache->get($key);
        $this->assertEquals($data, $retrieved, 'Cache should persist across instances');
    }
    
    /**
     * Test cache handles various data types
     */
    public function testCacheHandlesVariousDataTypes(): void
    {
        $testCases = [
            'string' => 'test string',
            'integer' => 42,
            'float' => 3.14159,
            'boolean_true' => true,
            'boolean_false' => false,
            'null' => null,
            'empty_array' => [],
            'array' => [1, 2, 3],
            'associative' => ['key' => 'value'],
            'nested' => ['level1' => ['level2' => ['level3' => 'deep']]]
        ];
        
        foreach ($testCases as $key => $value) {
            $this->cache->set($key, $value);
            $retrieved = $this->cache->get($key);
            $this->assertEquals($value, $retrieved, "Data type {$key} should be preserved");
        }
    }
    
    /**
     * Test cache file permissions
     * Requirement: Cache file security
     */
    public function testCacheFilePermissions(): void
    {
        $key = 'permissions_test';
        $data = 'test_data';
        
        $this->cache->set($key, $data);
        
        $cacheFile = $this->testCacheDir . '/permissions_test.json';
        
        // Check file exists
        $this->assertTrue(file_exists($cacheFile));
        
        // Check file is readable
        $this->assertTrue(is_readable($cacheFile), 'Cache file should be readable');
        
        // Check file is writable
        $this->assertTrue(is_writable($cacheFile), 'Cache file should be writable');
    }
}
