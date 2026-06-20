<?php

/**
 * Property 3: Session ID Regeneration on Authentication
 * Feature: apextrade-php-frontend, Property 3: Session ID Regeneration on Authentication
 * 
 * For any authentication event, the session ID before authentication
 * SHALL differ from the session ID after authentication.
 * 
 * Validates: Requirement 1.3
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property03SessionIdRegenerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Start clean session
        if (session_status() !== PHP_SESSION_NONE) {
            session_destroy();
        }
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
     * Property: For any authentication, session ID SHALL be regenerated
     */
    public function testSessionIdRegenerationProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Start fresh session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Capture session ID before authentication
            $sessionIdBefore = session_id();
            $this->assertNotEmpty($sessionIdBefore, "Session ID should exist before authentication (iteration {$i})");
            
            // Generate random auth data
            $token = bin2hex(random_bytes(32));
            $user = [
                'id' => rand(1, 10000),
                'email' => "user{$i}@test.com"
            ];
            
            // Call setAuth which should regenerate session ID
            \Session::setAuth($token, $user);
            
            // Capture session ID after authentication
            $sessionIdAfter = session_id();
            $this->assertNotEmpty($sessionIdAfter, "Session ID should exist after authentication (iteration {$i})");
            
            // Verify session IDs are different
            $this->assertNotEquals(
                $sessionIdBefore,
                $sessionIdAfter,
                "Session ID should be regenerated on authentication (iteration {$i}). Before: {$sessionIdBefore}, After: {$sessionIdAfter}"
            );
            
            // Verify auth data is still present
            $this->assertEquals($token, \Session::get('bearer_token'), "Token should be preserved after regeneration (iteration {$i})");
            $this->assertEquals($user, \Session::get('user'), "User data should be preserved after regeneration (iteration {$i})");
            
            // Clean up for next iteration
            session_destroy();
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
