<?php

/**
 * Application Configuration
 * 
 * Environment-based configuration for ApexTrade PHP Frontend
 * 
 * This file loads environment variables from .env and provides
 * centralized configuration for the application.
 */

// Load environment variables from .env file
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE format
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes from value if present
            if (preg_match('/^["\'](.*)["\']\s*$/', $value, $matches)) {
                $value = $matches[1];
            }
            
            // Set environment variable if not already set
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

/**
 * Get environment variable with optional default value
 * 
 * @param string $key Environment variable key
 * @param mixed $default Default value if key not found
 * @return mixed
 */
if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = $_ENV[$key] ?? getenv($key);
        
        if ($value === false) {
            return $default;
        }
        
        // Convert boolean strings
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
        }
        
        return $value;
    }
}

return [
    /**
     * Application Settings
     */
    'app' => [
        'name' => env('APP_NAME', 'ApexTrade'),
        'env' => env('APP_ENV', 'production'),
        'debug' => env('APP_DEBUG', false),
        'url' => env('APP_URL', 'http://localhost:8080'),
    ],

    /**
     * API Configuration
     */
    'api' => [
        'base_url' => env('API_BASE_URL', 'http://localhost:8081/api/v1'),
        'timeout' => env('API_TIMEOUT', 30),
        'ssl_verify' => env('SSL_VERIFY', true),
    ],

    /**
     * Session Configuration
     */
    'session' => [
        'lifetime' => env('SESSION_LIFETIME', 7200), // 2 hours in seconds
        'name' => env('SESSION_NAME', 'apextrade_session'),
        'cookie_httponly' => true,
        'cookie_secure' => env('SESSION_SECURE', true),
        'cookie_samesite' => 'Strict',
    ],

    /**
     * CSRF Protection
     */
    'csrf' => [
        'token_name' => '_csrf_token',
        'token_length' => 32,
        'expire_time' => 3600, // 1 hour
    ],

    /**
     * Security Headers
     */
    'security' => [
        'csp' => [
            'enabled' => env('CSP_ENABLED', true),
            'default-src' => "'self'",
            'script-src' => "'self' 'unsafe-inline' cdn.jsdelivr.net",
            'style-src' => "'self' 'unsafe-inline'",
            'img-src' => "'self' data: https:",
            'font-src' => "'self' data:",
            'connect-src' => "'self' " . env('API_BASE_URL', 'http://localhost:8081/api/v1'),
        ],
        'hsts' => [
            'enabled' => env('HSTS_ENABLED', true),
            'max_age' => 31536000, // 1 year
            'include_subdomains' => true,
        ],
    ],

    /**
     * View Configuration
     */
    'views' => [
        'path' => __DIR__ . '/../views',
        'cache_enabled' => env('VIEW_CACHE', false),
    ],

    /**
     * Logging Configuration
     */
    'logging' => [
        'enabled' => env('LOG_ENABLED', true),
        'path' => __DIR__ . '/../logs/app.log',
        'level' => env('LOG_LEVEL', 'error'), // error, warning, info, debug
        'max_size' => 10485760, // 10MB
    ],

    /**
     * Paths
     */
    'paths' => [
        'root' => dirname(__DIR__),
        'public' => dirname(__DIR__) . '/public',
        'src' => dirname(__DIR__) . '/src',
        'views' => dirname(__DIR__) . '/views',
        'config' => __DIR__,
        'logs' => dirname(__DIR__) . '/logs',
    ],
];
