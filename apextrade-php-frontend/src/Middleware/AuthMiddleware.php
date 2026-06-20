<?php

namespace App\Middleware;

use App\Core\Session;

/**
 * Authentication Middleware
 * 
 * Ensures user is authenticated before accessing protected routes
 * Redirects to login page if not authenticated
 */
class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Session::isAuthenticated()) {
            header('Location: /apextrade/apextrade-php-frontend/public/login');
            exit;
        }
    }
}
