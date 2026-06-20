<?php

namespace App\Middleware;

use App\Core\Session;

/**
 * Guest Middleware
 * 
 * Ensures user is NOT authenticated (for login/register pages)
 * Redirects to dashboard if already authenticated
 */
class GuestMiddleware
{
    public static function handle(): void
    {
        if (Session::isAuthenticated()) {
            header('Location: /apextrade/apextrade-php-frontend/public/dashboard');
            exit;
        }
    }
}
