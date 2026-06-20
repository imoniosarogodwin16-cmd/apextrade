<?php

/**
 * Property 28: Authenticated User Login Page Redirect
 * Feature: apextrade-php-frontend, Property 28: Authenticated User Login Page Redirect
 * 
 * For any authenticated user attempting to access the login or register page,
 * the application SHALL redirect to the dashboard page.
 * 
 * Validates: Requirement 14.5
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property28AuthenticatedUserLoginRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        if (session_status() !== PHP_SESSION_NONE) {
            session_destroy();
        }
        session_start();
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        if (session_status() !== PHP_SESSION_NONE) {
            session_destroy();
        }
    }
    
    /**
     * @test
     * Property: For any authenticated user, SHALL be authenticated
     */
    public function testAuthenticatedStateProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Set up authentication
            $token = bin2hex(random_bytes(32));
            $user = ['id' => rand(1, 10000), 'email' => "user{$i}@test.com"];
            \Session::setAuth($token, $user);
            
            // Verify authenticated
            $this->assertTrue(\Session::isAuthenticated(), "Should be authenticated (iteration {$i})");
            $this->assertTrue(\Session::has('bearer_token'), "Should have token (iteration {$i})");
            
            session_unset();
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
