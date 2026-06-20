<?php

namespace App\Core;

/**
 * Session Manager
 * 
 * Provides secure session handling with authentication state management.
 * Implements security features like HttpOnly, Secure, SameSite cookies,
 * session timeout, and automatic session ID regeneration.
 */
class Session
{
    private static bool $started = false;
    
    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        
        // Set custom session save path
        $sessionPath = __DIR__ . '/../../sessions';
        if (is_dir($sessionPath) && is_writable($sessionPath)) {
            session_save_path($sessionPath);
        }
        
        // Security settings
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', config('session.cookie_secure', '0'));
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', config('session.lifetime', '7200'));
        
        session_start();
        self::$started = true;
        
        // Regenerate session ID only during auth changes, not on every load!
        
        // Check session timeout
        if (self::has('last_activity')) {
            $inactive = time() - self::get('last_activity');
            if ($inactive > config('session.lifetime', 7200)) {
                self::destroy();
                return;
            }
        }
        
        self::set('last_activity', time());
    }
    
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }
    
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
    
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }
    
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }
    
    public static function destroy(): void
    {
        if (self::$started) {
            session_unset();
            session_destroy();
            self::$started = false;
        }
    }
    
    public static function regenerateId(): void
    {
        session_regenerate_id(true);
    }
    
    public static function isAuthenticated(): bool
    {
        return self::has('bearer_token') && self::has('user');
    }
    
    public static function setAuth(string $token, array $user): void
    {
        self::regenerateId();
        self::set('bearer_token', $token);
        self::set('user', $user);
        self::set('login_time', time());
    }
    
    public static function clearAuth(): void
    {
        self::remove('bearer_token');
        self::remove('user');
    }
    
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }
    
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        if (isset($_SESSION['_flash'][$key])) {
            $value = $_SESSION['_flash'][$key];
            unset($_SESSION['_flash'][$key]);
            return $value;
        }
        return $default;
    }
    
    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash'][$key]);
    }
}
