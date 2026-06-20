<?php

namespace App\Middleware;

/**
 * Security Headers Middleware
 * 
 * Sets security headers including Content-Security-Policy (CSP)
 * to prevent XSS, clickjacking, and other attacks
 */
class SecurityHeadersMiddleware
{
    public static function handle(): void
    {
        // Content-Security-Policy header for XSS prevention
        if (config('security.csp.enabled', true)) {
            $cspDirectives = [
                "default-src " . config('security.csp.default-src', "'self'"),
                "script-src " . config('security.csp.script-src', "'self' 'unsafe-inline'"),
                "style-src " . config('security.csp.style-src', "'self' 'unsafe-inline'"),
                "img-src " . config('security.csp.img-src', "'self' data: https:"),
                "font-src " . config('security.csp.font-src', "'self' data:"),
                "connect-src " . config('security.csp.connect-src', "'self'"),
            ];
            
            header('Content-Security-Policy: ' . implode('; ', $cspDirectives));
        }
        
        // X-Content-Type-Options: prevent MIME sniffing
        header('X-Content-Type-Options: nosniff');
        
        // X-Frame-Options: prevent clickjacking
        header('X-Frame-Options: SAMEORIGIN');
        
        // X-XSS-Protection: enable XSS filter in browsers
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer-Policy: control referrer information
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Permissions-Policy: disable potentially unsafe APIs
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        
        // HSTS: force HTTPS connections
        if (config('security.hsts.enabled', true)) {
            $maxAge = config('security.hsts.max_age', 31536000);
            $includeSubdomains = config('security.hsts.include_subdomains', true) ? '; includeSubDomains' : '';
            header("Strict-Transport-Security: max-age={$maxAge}{$includeSubdomains}");
        }
    }
}
