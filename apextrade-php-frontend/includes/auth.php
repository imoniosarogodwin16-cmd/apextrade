<?php

/**
 * Admin Authentication Check
 * 
 * Include this at the top of every protected admin page to ensure:
 * - User is authenticated
 * - Session token is valid
 * - Session has not expired
 * 
 * Usage:
 *   require_once __DIR__ . '/../includes/auth.php';
 *   checkAuth();
 */

use App\Core\Session;

/**
 * Check if user is authenticated and session is valid
 * Redirects to login if not authenticated or session expired
 * 
 * @return void
 */
function checkAuth(): void
{
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        Session::start();
    }
    
    // Check if user is authenticated
    if (!Session::isAuthenticated()) {
        header('Location: ' . url('login'));
        exit;
    }
    
    // Verify session token is present and valid
    $token = Session::get('bearer_token');
    if (!$token || empty($token)) {
        Session::clearAuth();
        header('Location: ' . url('login'));
        exit;
    }
    
    // Check session expiration timestamp
    $loginTime = Session::get('login_time');
    $sessionLifetime = config('session.lifetime', 7200); // Default 2 hours
    
    if (!$loginTime) {
        Session::clearAuth();
        header('Location: ' . url('login'));
        exit;
    }
    
    if (time() - $loginTime > $sessionLifetime) {
        Session::clearAuth();
        header('Location: ' . url('login') . '?expired=1');
        exit;
    }
    
    // Check last activity (inactivity timeout)
    $lastActivity = Session::get('last_activity');
    $inactivityTimeout = config('session.lifetime', 7200); // Same as session lifetime
    
    if ($lastActivity && (time() - $lastActivity > $inactivityTimeout)) {
        Session::clearAuth();
        header('Location: ' . url('login') . '?timeout=1');
        exit;
    }
    
    // Update last activity timestamp
    Session::set('last_activity', time());
}

/**
 * Get currently authenticated user
 * 
 * @return array|null
 */
function getAuthUser(): ?array
{
    return Session::get('user');
}

/**
 * Check if current user has a specific role or permission
 * 
 * @param string $role The role to check (e.g., 'admin', 'super_admin')
 * @return bool
 */
function hasRole(string $role): bool
{
    $user = getAuthUser();
    
    if (!$user) {
        return false;
    }
    
    // Check if user has role
    $userRole = $user['role'] ?? ($user['is_admin'] ? 'admin' : 'user');
    
    return $userRole === $role;
}

/**
 * Check if current user is admin
 * 
 * @return bool
 */
function isAdmin(): bool
{
    $user = getAuthUser();
    return $user && ($user['is_admin'] ?? false);
}

/**
 * Log out the current user
 * Clears session and redirects to login
 * 
 * @return void
 */
function logout(): void
{
    Session::clearAuth();
    Session::destroy();
    header('Location: ' . url('login'));
    exit;
}
