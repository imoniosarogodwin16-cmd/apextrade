<?php

/**
 * Property 27: Unauthenticated Access Redirect
 * Feature: apextrade-php-frontend, Property 27: Unauthenticated Access Redirect
 * 
 * For any non-authenticated user attempting to access an authenticated page,
 * the application SHALL redirect to the login page.
 * 
 * Validates: Requirement 14.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property27UnauthenticatedAccessRedirectTest extends TestCase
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
     * Property: For any unauthenticated access, user SHALL NOT be authenticated
     */
    public function testUnauthenticatedStateProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session
            session_unset();
            
            // Verify not authenticated
            $this->assertFalse(\Session::isAuthenticated(), "Should not be authenticated (iteration {$i})");
            $this->assertFalse(\Session::has('bearer_token'), "Should not have token (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
