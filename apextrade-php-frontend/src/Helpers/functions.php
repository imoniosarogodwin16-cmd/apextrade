<?php

/**
 * Global Helper Functions
 * 
 * These functions are autoloaded and available throughout the application
 */

if (!function_exists('config')) {
    /**
     * Get configuration value by key
     * Supports dot notation for nested values
     */
    function config(string $key, mixed $default = null): mixed
    {
        static $config = null;
        
        if ($config === null) {
            $config = require __DIR__ . '/../../config/config.php';
        }
        
        $keys = explode('.', $key);
        $value = $config;
        
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        
        return $value;
    }
}

if (!function_exists('e')) {
    /**
     * Escape HTML special characters for XSS prevention
     */
    function e(mixed $value): string
    {
        if (is_null($value)) {
            return '';
        }
        
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get CSRF token value
     */
    function csrf_token(): string
    {
        return \App\Core\Csrf::generateToken();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generate CSRF hidden input field for forms
     */
    function csrf_field(): string
    {
        return \App\Core\Csrf::field();
    }
}

if (!function_exists('htmlEscape')) {
    /**
     * Alias for e() - escape HTML special characters for XSS prevention
     */
    function htmlEscape(mixed $value): string
    {
        return e($value);
    }
}

if (!function_exists('escapeJson')) {
    /**
     * Escape JSON for safe embedding in script tags
     * Prevents XSS by properly escaping special characters
     */
    function escapeJson(mixed $value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT);
    }
}

if (!function_exists('escapeAttr')) {
    /**
     * Escape HTML attribute value
     */
    function escapeAttr(mixed $value): string
    {
        if (is_null($value)) {
            return '';
        }
        
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}


if (!function_exists('logError')) {
    /**
     * Log error message to file
     */
    function logError(string $message, array $context = []): void
    {
        if (!config('logging.enabled', true)) {
            return;
        }
        
        $logFile = config('logging.path', __DIR__ . '/../../logs/app.log');
        $timestamp = date('Y-m-d H:i:s');
        $contextJson = json_encode($context);
        
        $logMessage = "[{$timestamp}] ERROR: {$message} | Context: {$contextJson}\n";
        
        // Check file size and rotate if needed
        if (file_exists($logFile) && filesize($logFile) > config('logging.max_size', 10485760)) {
            rename($logFile, $logFile . '.' . time());
        }
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('logInfo')) {
    /**
     * Log info message (only in debug mode)
     */
    function logInfo(string $message, array $context = []): void
    {
        if (!config('app.debug', false) || !config('logging.enabled', true)) {
            return;
        }
        
        $logFile = config('logging.path', __DIR__ . '/../../logs/app.log');
        $timestamp = date('Y-m-d H:i:s');
        $contextJson = json_encode($context);
        
        $logMessage = "[{$timestamp}] INFO: {$message} | Context: {$contextJson}\n";
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('handleApiError')) {
    /**
     * Handle API error responses
     */
    function handleApiError(array $response, string $defaultMessage = 'An error occurred'): void
    {
        if (!$response['success']) {
            $errorMessage = $response['error']['message'] ?? $defaultMessage;
            
            // Redirect to login on 401
            if ($response['status'] === 401) {
                App\Core\Session::clearAuth();
                header('Location: /apextrade/apextrade-php-frontend/public/login');
                exit;
            }
            
            // Generic error for 500
            if ($response['status'] === 500) {
                $errorMessage = 'Server error. Please try again later.';
            }
            
            App\Core\Session::set('errors', ['general' => $errorMessage]);
            
            // Log the error
            logError('API Error', [
                'endpoint' => $response['endpoint'] ?? 'unknown',
                'status' => $response['status'],
                'error' => $errorMessage,
            ]);
        }
    }
}


if (!function_exists('url')) {
    /**
     * Generate a URL relative to the application base path
     * Automatically prepends the subdirectory path
     */
    function url(string $path = ''): string
    {
        $basePath = '/apextrade/apextrade-php-frontend/public';
        
        // Remove leading slash from path
        $path = ltrim($path, '/');
        
        // If path is empty, return base path
        if ($path === '') {
            return $basePath . '/';
        }
        
        return $basePath . '/' . $path;
    }
}

if (!function_exists('asset')) {
    /**
     * Generate URL for asset files (CSS, JS, images)
     */
    function asset(string $path): string
    {
        $basePath = '/apextrade/apextrade-php-frontend/public';
        
        // Remove leading slash
        $path = ltrim($path, '/');
        
        // Assets are in /assets directory
        if (strpos($path, 'assets/') !== 0) {
            $path = 'assets/' . $path;
        }
        
        return $basePath . '/' . $path;
    }
}

if (!function_exists('loadAdminBadgeCounts')) {
    /**
     * Load all badge counts for admin sidebar navigation
     * Fetches pending/unread counts from API and returns as array
     */
    function loadAdminBadgeCounts(): array
    {
        $api = new \App\Services\AdminApiClient();
        
        $counts = [
            'pendingDepositsCount' => 0,
            'pendingWithdrawalsCount' => 0,
            'pendingKycCount' => 0,
            'pendingTraderApplicationsCount' => 0,
            'unreadTicketsCount' => 0,
        ];
        
        try {
            // Fetch pending deposits
            $deposits = $api->getDeposits(['status' => 'pending', 'per_page' => 1]);
            $counts['pendingDepositsCount'] = $deposits['meta']['total'] ?? 0;
            
            // Fetch pending withdrawals
            $withdrawals = $api->getWithdrawals(['status' => 'pending', 'per_page' => 1]);
            $counts['pendingWithdrawalsCount'] = $withdrawals['meta']['total'] ?? 0;
            
            // Fetch pending KYC
            $kyc = $api->getPendingKyc(['per_page' => 1]);
            $counts['pendingKycCount'] = $kyc['meta']['total'] ?? 0;
            
            // Fetch pending trader applications
            $traderApps = $api->getTraderApplications(['status' => 'pending', 'per_page' => 1]);
            $counts['pendingTraderApplicationsCount'] = $traderApps['meta']['total'] ?? 0;
            
            // Fetch unread support tickets
            $tickets = $api->getSupportTickets(['status' => 'unread', 'per_page' => 1]);
            $counts['unreadTicketsCount'] = $tickets['meta']['total'] ?? 0;
        } catch (\Exception $e) {
            logError('Failed to load admin badge counts', [
                'error' => $e->getMessage()
            ]);
        }
        
        return $counts;
    }
}