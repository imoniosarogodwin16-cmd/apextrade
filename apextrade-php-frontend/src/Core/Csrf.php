<?php

namespace App\Core;

/**
 * CSRF Protection
 * 
 * Generates and validates CSRF tokens for form submissions
 * Uses constant-time comparison to prevent timing attacks
 */
class Csrf
{
    public static function generateToken(): string
    {
        if (!Session::has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }
        
        return Session::get('csrf_token');
    }
    
    public static function validateToken(string $token): bool
    {
        $sessionToken = Session::get('csrf_token');
        
        if (!$sessionToken || !$token) {
            return false;
        }
        
        // Constant-time comparison to prevent timing attacks
        return hash_equals($sessionToken, $token);
    }
    
    public static function field(): string
    {
        $token = self::generateToken();
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
    
    public static function verify(string $token): bool
    {
        return self::validateToken($token);
    }
    
    public static function metaTag(): string
    {
        $token = self::generateToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
