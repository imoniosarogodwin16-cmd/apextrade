<?php

namespace App\Middleware;

use App\Core\Csrf;

/**
 * CSRF Middleware
 * 
 * Validates CSRF tokens on POST requests
 * Returns 403 if token is invalid or missing
 */
class CsrfMiddleware
{
    public static function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            
            if (!Csrf::validateToken($token)) {
                http_response_code(403);
                die('CSRF token validation failed');
            }
        }
    }
}
