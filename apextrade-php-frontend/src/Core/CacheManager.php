<?php

namespace App\Core;

/**
 * CacheManager - File-based caching system with TTL support
 * 
 * Provides simple key-value caching with automatic expiration.
 * Cache files are stored in /storage/cache/ directory.
 */
class CacheManager
{
    private string $cacheDir;

    /**
     * @param string $cacheDir Base cache directory path
     */
    public function __construct(string $cacheDir = null)
    {
        if ($cacheDir === null) {
            $cacheDir = dirname(__DIR__, 2) . '/storage/cache';
        }
        
        $this->cacheDir = rtrim($cacheDir, '/');
        
        // Ensure cache directory exists
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Get cached data if valid and not expired
     * 
     * @param string $key Cache key
     * @return mixed|null Cached data or null if expired/missing
     */
    public function get(string $key)
    {
        $filePath = $this->getCacheFilePath($key);
        
        if (!file_exists($filePath)) {
            return null;
        }

        try {
            $contents = file_get_contents($filePath);
            if ($contents === false) {
                return null;
            }

            $data = json_decode($contents, true);
            
            if (!$data || !isset($data['timestamp'], $data['ttl'], $data['data'])) {
                return null;
            }

            // Check if expired
            $expiresAt = $data['timestamp'] + $data['ttl'];
            if (time() > $expiresAt) {
                $this->delete($key);
                return null;
            }

            return $data['data'];
        } catch (\Exception $e) {
            error_log("CacheManager: Failed to read cache key '{$key}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Store data in cache with TTL
     * 
     * @param string $key Cache key
     * @param mixed $data Data to cache (must be JSON-serializable)
     * @param int $ttl Time to live in seconds (default: 300 = 5 minutes)
     * @return bool Success status
     */
    public function set(string $key, $data, int $ttl = 300): bool
    {
        $filePath = $this->getCacheFilePath($key);
        
        // Ensure directory exists
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $cacheData = [
            'timestamp' => time(),
            'ttl' => $ttl,
            'data' => $data
        ];

        try {
            $json = json_encode($cacheData, JSON_PRETTY_PRINT);
            if ($json === false) {
                error_log("CacheManager: Failed to encode data for key '{$key}'");
                return false;
            }

            $result = file_put_contents($filePath, $json, LOCK_EX);
            
            if ($result === false) {
                error_log("CacheManager: Failed to write cache file for key '{$key}'");
                return false;
            }

            // Set file permissions
            @chmod($filePath, 0644);
            
            return true;
        } catch (\Exception $e) {
            error_log("CacheManager: Exception while setting cache key '{$key}': " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if cache entry is expired or missing
     * 
     * @param string $key Cache key
     * @return bool True if expired or missing
     */
    public function isExpired(string $key): bool
    {
        $filePath = $this->getCacheFilePath($key);
        
        if (!file_exists($filePath)) {
            return true;
        }

        try {
            $contents = file_get_contents($filePath);
            if ($contents === false) {
                return true;
            }

            $data = json_decode($contents, true);
            
            if (!$data || !isset($data['timestamp'], $data['ttl'])) {
                return true;
            }

            $expiresAt = $data['timestamp'] + $data['ttl'];
            return time() > $expiresAt;
        } catch (\Exception $e) {
            error_log("CacheManager: Exception checking expiration for key '{$key}': " . $e->getMessage());
            return true;
        }
    }

    /**
     * Delete cache entry
     * 
     * @param string $key Cache key
     * @return bool Success status
     */
    public function delete(string $key): bool
    {
        $filePath = $this->getCacheFilePath($key);
        
        if (!file_exists($filePath)) {
            return true;
        }

        try {
            return @unlink($filePath);
        } catch (\Exception $e) {
            error_log("CacheManager: Failed to delete cache key '{$key}': " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear all cache entries in the cache directory
     * 
     * @return bool Success status
     */
    public function clear(): bool
    {
        try {
            $files = glob($this->cacheDir . '/*/*.json');
            
            if ($files === false) {
                return false;
            }

            $success = true;
            foreach ($files as $file) {
                if (is_file($file)) {
                    if (!@unlink($file)) {
                        $success = false;
                        error_log("CacheManager: Failed to delete file '{$file}'");
                    }
                }
            }

            return $success;
        } catch (\Exception $e) {
            error_log("CacheManager: Exception during cache clear: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get the file path for a cache key
     * 
     * @param string $key Cache key
     * @return string Full file path
     */
    private function getCacheFilePath(string $key): string
    {
        // Sanitize key to prevent directory traversal
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);
        
        // Use subdirectory based on first 2 characters for better file system performance
        $subdir = substr(md5($safeKey), 0, 2);
        
        return $this->cacheDir . '/' . $subdir . '/' . $safeKey . '.json';
    }
}
