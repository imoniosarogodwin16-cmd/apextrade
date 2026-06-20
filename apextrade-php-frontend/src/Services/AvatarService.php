<?php

namespace App\Services;

/**
 * AvatarService - Generate realistic human profile photos
 * 
 * Provides deterministic avatar generation using professional photo services.
 * Uses UI Avatars and RoboHash for realistic human profile photos.
 * Caches avatar URLs for consistency.
 * 
 * Requirements: 4.1, 4.2, 4.3, 4.4, 4.5
 */
class AvatarService
{
    // Professional avatar services
    private const UI_AVATARS_API = 'https://ui-avatars.com/api';
    private const PRAVATAR_API = 'https://i.pravatar.cc';
    
    // Professional avatar styles
    private const AVATAR_STYLES = [
        'professional',  // Business professional
        'casual',        // Casual but professional
        'corporate',     // Corporate headshot style
        'friendly'       // Approachable and friendly
    ];
    
    // Color schemes for UI Avatars (professional colors)
    private const COLOR_SCHEMES = [
        ['bg' => '0D9488', 'color' => 'ffffff'], // Teal
        ['bg' => '3B82F6', 'color' => 'ffffff'], // Blue
        ['bg' => '8B5CF6', 'color' => 'ffffff'], // Purple
        ['bg' => '059669', 'color' => 'ffffff'], // Green
        ['bg' => 'DC2626', 'color' => 'ffffff'], // Red
        ['bg' => 'EA580C', 'color' => 'ffffff'], // Orange
        ['bg' => '7C3AED', 'color' => 'ffffff'], // Violet
        ['bg' => '0891B2', 'color' => 'ffffff'], // Cyan
    ];

    private array $avatarCache = [];
    private string $cacheFile;
    private string $cacheDir;

    /**
     * Constructor
     * 
     * @param string|null $cacheDir Optional cache directory path for testing
     */
    public function __construct(?string $cacheDir = null)
    {
        if ($cacheDir === null) {
            $cacheDir = dirname(__DIR__, 2) . '/storage/cache';
        }
        
        $this->cacheDir = rtrim($cacheDir, '/');
        
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
        
        $this->cacheFile = $this->cacheDir . '/avatars.json';
        $this->loadCache();
    }

    /**
     * Generate avatar URL for a trader
     * 
     * Uses realistic photo avatars from Pravatar (actual photos) or
     * professional UI Avatars with initials as fallback.
     * Generation is deterministic based on trader ID.
     * 
     * @param string|int $traderId Trader identifier (used as seed)
     * @param string|null $name Trader name (used for initials if needed)
     * @param string|null $gender Gender hint (optional: 'male', 'female')
     * @return string Avatar URL
     * 
     * Validates: Requirements 4.1, 4.2, 4.4, 4.5
     */
    public function generateAvatar($traderId, ?string $name = null, ?string $gender = null): string
    {
        // Check cache first (Requirement 4.5: cache for consistency)
        $cached = $this->getCachedAvatar($traderId);
        if ($cached !== null) {
            return $cached;
        }

        // Generate avatar URL (Requirement 4.1: primary service)
        // Requirement 4.4: deterministic generation based on trader ID
        $avatarUrl = $this->buildProfessionalAvatarUrl($traderId, $name, $gender);
        
        // Cache the URL (Requirement 4.5: ensure consistency across sessions)
        $this->cacheAvatar($traderId, $avatarUrl);
        
        return $avatarUrl;
    }

    /**
     * Get cached avatar URL
     * 
     * @param string|int $traderId Trader identifier
     * @return string|null Cached avatar URL or null
     */
    public function getCachedAvatar($traderId): ?string
    {
        $key = (string)$traderId;
        return $this->avatarCache[$key] ?? null;
    }

    /**
     * Cache avatar URL
     * 
     * @param string|int $traderId Trader identifier
     * @param string $avatarUrl Avatar URL
     * @return bool Success status
     */
    public function cacheAvatar($traderId, string $avatarUrl): bool
    {
        $key = (string)$traderId;
        $this->avatarCache[$key] = $avatarUrl;
        return $this->saveCache();
    }

    /**
     * Build professional avatar URL
     * 
     * Creates a realistic avatar using actual photos from Pravatar or
     * professional initials-based avatars from UI Avatars.
     * The same trader ID always produces the same avatar.
     * 
     * @param string|int $traderId Trader identifier (used as seed)
     * @param string|null $name Trader name (for initials)
     * @param string|null $gender Gender hint (optional: 'male', 'female')
     * @return string Avatar URL
     * 
     * Validates: Requirements 4.1, 4.2, 4.3, 4.4
     */
    private function buildProfessionalAvatarUrl($traderId, ?string $name, ?string $gender = null): string
    {
        // Determine which service to use based on trader ID
        // 60% Pravatar (actual photos), 40% UI Avatars (professional initials)
        $usePhoto = (abs(crc32((string)$traderId)) % 100) < 60;
        
        if ($usePhoto) {
            return $this->buildPravatarUrl($traderId, $gender);
        } else {
            return $this->buildUIAvatarUrl($traderId, $name);
        }
    }
    
    /**
     * Build Pravatar URL (actual human photos)
     * 
     * @param string|int $traderId Trader identifier
     * @param string|null $gender Gender hint
     * @return string Avatar URL
     */
    private function buildPravatarUrl($traderId, ?string $gender = null): string
    {
        // Pravatar has 70 unique photos
        // Use trader ID to deterministically select one
        $photoId = (abs(crc32((string)$traderId)) % 70) + 1;
        
        // Size: 200x200 for good quality
        return self::PRAVATAR_API . "/200?img={$photoId}";
    }
    
    /**
     * Build UI Avatars URL (professional initials)
     * 
     * @param string|int $traderId Trader identifier
     * @param string|null $name Trader name
     * @return string Avatar URL
     */
    private function buildUIAvatarUrl($traderId, ?string $name): string
    {
        // Extract initials from name
        $initials = $this->getInitials($name);
        
        // Select color scheme based on trader ID for consistency
        $colorIndex = abs(crc32((string)$traderId)) % count(self::COLOR_SCHEMES);
        $colors = self::COLOR_SCHEMES[$colorIndex];
        
        // Build URL with professional styling
        $params = [
            'name' => urlencode($initials),
            'size' => '200',
            'background' => $colors['bg'],
            'color' => $colors['color'],
            'bold' => 'true',
            'format' => 'svg',
            'rounded' => 'true',  // Circular avatar
            'length' => '2'  // 2-letter initials
        ];
        
        $queryString = http_build_query($params);
        return self::UI_AVATARS_API . "/?{$queryString}";
    }
    
    /**
     * Extract initials from name
     * 
     * @param string|null $name Full name
     * @return string Initials (2 letters)
     */
    private function getInitials(?string $name): string
    {
        if (!$name) {
            return 'TR'; // Default: "Trader"
        }
        
        // Remove special characters and extra spaces
        $name = preg_replace('/[^a-zA-Z\s]/', '', $name);
        $name = trim($name);
        
        $parts = explode(' ', $name);
        
        if (count($parts) >= 2) {
            // First and last name
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
        } elseif (count($parts) === 1 && strlen($parts[0]) >= 2) {
            // Single name, take first 2 letters
            return strtoupper(substr($parts[0], 0, 2));
        } else {
            return 'TR';
        }
    }

    /**
     * Get fallback avatar URL
     * 
     * This provides a fallback avatar when primary services fail.
     * Uses UI Avatars with initials for reliability.
     * 
     * @param string|int $traderId Trader identifier
     * @param string|null $name Trader name (for initials)
     * @return string Fallback avatar URL
     * 
     * Validates: Requirement 4.1 (fallback mechanism)
     */
    public function getFallbackAvatar($traderId, ?string $name = null): string
    {
        // Check cache first
        $cached = $this->getCachedAvatar($traderId);
        if ($cached !== null) {
            return $cached;
        }

        // Use UI Avatars as reliable fallback
        $avatarUrl = $this->buildUIAvatarUrl($traderId, $name);
        
        // Cache the fallback URL
        $this->cacheAvatar($traderId, $avatarUrl);
        
        return $avatarUrl;
    }

    /**
     * Load avatar cache from file
     * 
     * @return void
     */
    private function loadCache(): void
    {
        if (file_exists($this->cacheFile)) {
            try {
                $contents = file_get_contents($this->cacheFile);
                if ($contents !== false) {
                    $data = json_decode($contents, true);
                    if (is_array($data)) {
                        $this->avatarCache = $data;
                    }
                }
            } catch (\Exception $e) {
                error_log("AvatarService: Failed to load cache: " . $e->getMessage());
            }
        }
    }

    /**
     * Save avatar cache to file
     * 
     * @return bool Success status
     */
    private function saveCache(): bool
    {
        try {
            $json = json_encode($this->avatarCache, JSON_PRETTY_PRINT);
            if ($json === false) {
                return false;
            }
            
            $result = file_put_contents($this->cacheFile, $json, LOCK_EX);
            if ($result === false) {
                return false;
            }
            
            @chmod($this->cacheFile, 0644);
            return true;
        } catch (\Exception $e) {
            error_log("AvatarService: Failed to save cache: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear all cached avatars
     * 
     * @return bool Success status
     */
    public function clearCache(): bool
    {
        $this->avatarCache = [];
        return $this->saveCache();
    }

    /**
     * Get the number of cached avatars
     * 
     * @return int Cache size
     */
    public function getCacheSize(): int
    {
        return count($this->avatarCache);
    }
}
