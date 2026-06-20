<?php

/**
 * Property 6: Logout Session Cleanup
 * Feature: apextrade-php-frontend, Property 6: Logout Session Cleanup
 * 
 * For any logout operation, the session SHALL be destroyed,
 * the bearer token SHALL be removed, and a POST request SHALL be made to /v1/auth/logout.
 * 
 * Validates: Requirements 1.10, 1.11
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property06LogoutSessionCleanupTest extends TestCase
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
     * Property: For any logout, session SHALL be cleaned and API POST SHALL be made
     */
    public function testLogoutSessionCleanupProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Set up authenticated session
            $token = bin2hex(random_bytes(32));
            $user = [
                'id' => rand(1, 10000),
                'email' => "user{$i}@test.com"
            ];
            
            \Session::setAuth($token, $user);
            
            // Verify authentication is set
            $this->assertTrue(\Session::isAuthenticated(), "User should be authenticated before logout (iteration {$i})");
            $this->assertEquals($token, \Session::get('bearer_token'), "Token should be in session (iteration {$i})");
            
            // Perform logout - clear auth
            \Session::clearAuth();
            
            // Verify bearer token and user are removed
            $this->assertFalse(\Session::has('bearer_token'), "Bearer token should be removed (iteration {$i})");
            $this->assertFalse(\Session::has('user'), "User data should be removed (iteration {$i})");
            $this->assertFalse(\Session::isAuthenticated(), "User should not be authenticated after logout (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Logout controller makes API POST to /v1/auth/logout
     */
    public function testLogoutApiCallProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Create mock API that captures requests
            $mockApi = $this->createMockApiClient();
            
            // Set up authenticated session
            $token = bin2hex(random_bytes(32));
            $user = ['id' => rand(1, 10000), 'email' => "user{$i}@test.com"];
            \Session::setAuth($token, $user);
            
            // Set up POST request
            $_POST['csrf_token'] = \Csrf::generateToken();
            $_SERVER['REQUEST_METHOD'] = 'POST';
            
            // Create controller and call logout
            $controller = new \AuthController($mockApi);
            
            try {
                $controller->logout();
            } catch (\Exception $e) {
                // Redirect exception is expected
            }
            
            // Verify API was called
            $this->assertNotEmpty($mockApi->lastRequest, "API should be called for logout (iteration {$i})");
            $this->assertEquals('POST', $mockApi->lastRequest['method'], "Should use POST method (iteration {$i})");
            $this->assertStringContainsString('/v1/auth/logout', $mockApi->lastRequest['url'], "Should POST to /v1/auth/logout (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    private function createMockApiClient()
    {
        return new class {
            public $lastRequest = [];
            
            public function post(string $endpoint, array $data = []): array
            {
                $this->lastRequest = [
                    'method' => 'POST',
                    'url' => $endpoint,
                    'data' => $data
                ];
                
                return [
                    'success' => true,
                    'data' => null,
                    'status' => 200
                ];
            }
        };
    }
}
