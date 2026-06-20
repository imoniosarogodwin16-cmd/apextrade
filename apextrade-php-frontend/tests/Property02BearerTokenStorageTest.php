<?php

/**
 * Property 2: Bearer Token Storage on Authentication
 * Feature: apextrade-php-frontend, Property 2: Bearer Token Storage on Authentication
 * 
 * For any successful authentication response containing a bearer token,
 * the Session Manager SHALL store the bearer token in the session.
 * 
 * Validates: Requirements 1.2, 2.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property02BearerTokenStorageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Start clean session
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
     * Property: For any successful auth response, bearer token SHALL be stored in session
     */
    public function testBearerTokenStorageProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random token
            $token = $this->generateRandomToken();
            $user = [
                'id' => rand(1, 10000),
                'email' => "user{$i}@example.com"
            ];
            
            // Clear session before each test
            session_unset();
            
            // Use Session::setAuth to store token
            \Session::setAuth($token, $user);
            
            // Verify token is stored in session
            $this->assertTrue(\Session::has('bearer_token'), "Bearer token should be stored in session (iteration {$i})");
            $this->assertEquals($token, \Session::get('bearer_token'), "Stored token should match provided token (iteration {$i})");
            $this->assertTrue(\Session::isAuthenticated(), "User should be authenticated after setAuth (iteration {$i})");
            $this->assertEquals($user, \Session::get('user'), "User data should be stored (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    private function generateRandomToken(): string
    {
        $length = rand(32, 128);
        return bin2hex(random_bytes($length / 2));
    }
}
