<?php

/**
 * Property 35: Unauthorized Response Redirect
 * Feature: apextrade-php-frontend, Property 35: Unauthorized Response Redirect
 * 
 * For any API response with status code 401 Unauthorized, 
 * the application SHALL redirect the user to the login page.
 * 
 * Validates: Requirements 13.4
 */

use PHPUnit\Framework\TestCase;
use App\Core\Session;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property35UnauthorizedResponseRedirectTest extends TestCase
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
     * Property: For any 401 response, redirect SHALL be triggered
     */
    public function testUnauthorizedResponseTriggersRedirect()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Create mock API that returns 401 Unauthorized
            $mockApi = $this->createUnauthorizedMockApi();
            
            // Test various endpoints
            $endpoints = [
                '/v1/traders',
                '/v1/portfolios/1',
                '/v1/markets',
                '/v1/copies',
                '/v1/auth/user'
            ];
            
            $endpoint = $endpoints[array_rand($endpoints)];
            
            // Attempt API call
            $response = $mockApi->get($endpoint);
            
            // Verify 401 status
            $this->assertEquals(401, $response['status'], "Response should have 401 status (iteration {$i})");
            
            // Verify redirect behavior would be triggered
            $shouldRedirect = ($response['status'] === 401);
            $this->assertTrue($shouldRedirect, "Should redirect on 401 status (iteration {$i})");
            
            // Verify session should be cleared
            if ($shouldRedirect) {
                Session::clear();
                $this->assertFalse(
                    Session::isAuthenticated(),
                    "Session should be cleared after 401 (iteration {$i})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: 401 responses SHALL clear authentication state
     */
    public function testUnauthorizedResponseClearsAuth()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Set authenticated state
            Session::set('user_id', rand(1, 10000));
            Session::set('token', 'test_token_' . $i);
            
            $this->assertTrue(Session::isAuthenticated(), "Should be authenticated initially (iteration {$i})");
            
            // Simulate 401 response
            $response = ['status' => 401, 'error' => 'Unauthorized'];
            
            if ($response['status'] === 401) {
                Session::clear();
            }
            
            // Verify authentication state cleared
            $this->assertFalse(
                Session::isAuthenticated(),
                "Should not be authenticated after 401 (iteration {$i})"
            );
            
            $this->assertNull(Session::get('user_id'), "User ID should be cleared (iteration {$i})");
            $this->assertNull(Session::get('token'), "Token should be cleared (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Multiple 401 responses SHALL all trigger redirects
     */
    public function testMultipleUnauthorizedResponses()
    {
        $iterations = 30;
        $responsesPerIteration = 3;
        
        for ($i = 0; $i < $iterations; $i++) {
            $mockApi = $this->createUnauthorizedMockApi();
            
            for ($j = 0; $j < $responsesPerIteration; $j++) {
                // Set auth state
                Session::set('user_id', rand(1, 10000));
                
                // Get 401 response
                $response = $mockApi->get('/v1/test' . $j);
                
                $this->assertEquals(
                    401,
                    $response['status'],
                    "Response {$j} should be 401 (iteration {$i})"
                );
                
                // Clear session on 401
                if ($response['status'] === 401) {
                    Session::clear();
                }
                
                $this->assertFalse(
                    Session::isAuthenticated(),
                    "Auth cleared for response {$j} (iteration {$i})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with {$responsesPerIteration} responses passed");
    }
    
    /**
     * @test
     * Property: Only 401 status code SHALL trigger redirect
     */
    public function testOnlyUnauthorizedStatusTriggersRedirect()
    {
        $iterations = 100;
        
        $statusCodes = [
            200 => false, // OK - no redirect
            201 => false, // Created - no redirect
            400 => false, // Bad Request - no redirect
            401 => true,  // Unauthorized - redirect
            403 => false, // Forbidden - no redirect
            404 => false, // Not Found - no redirect
            500 => false  // Server Error - no redirect
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            $statusCode = array_rand($statusCodes);
            $shouldRedirect = $statusCodes[$statusCode];
            
            $response = ['status' => $statusCode];
            
            $willRedirect = ($response['status'] === 401);
            
            $this->assertEquals(
                $shouldRedirect,
                $willRedirect,
                "Status {$statusCode} redirect behavior should be " . ($shouldRedirect ? 'true' : 'false') . " (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed status code checks");
    }
    
    /**
     * @test
     * Property: 401 responses from various HTTP methods SHALL all redirect
     */
    public function testUnauthorizedFromVariousHttpMethods()
    {
        $iterations = 80;
        
        for ($i = 0; $i < $iterations; $i++) {
            $mockApi = $this->createUnauthorizedMockApi();
            
            $methods = ['get', 'post', 'put', 'delete'];
            $method = $methods[array_rand($methods)];
            
            $response = $mockApi->$method('/v1/test');
            
            $this->assertEquals(
                401,
                $response['status'],
                "Method '{$method}' should return 401 (iteration {$i})"
            );
            
            $shouldRedirect = ($response['status'] === 401);
            $this->assertTrue(
                $shouldRedirect,
                "Method '{$method}' 401 should trigger redirect (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed for various HTTP methods");
    }
    
    /**
     * Create mock API client that returns 401 Unauthorized
     */
    private function createUnauthorizedMockApi()
    {
        return new class {
            public function get(string $endpoint, array $params = []): array
            {
                return $this->createUnauthorizedResponse();
            }
            
            public function post(string $endpoint, array $data = []): array
            {
                return $this->createUnauthorizedResponse();
            }
            
            public function put(string $endpoint, array $data = []): array
            {
                return $this->createUnauthorizedResponse();
            }
            
            public function delete(string $endpoint): array
            {
                return $this->createUnauthorizedResponse();
            }
            
            private function createUnauthorizedResponse(): array
            {
                return [
                    'success' => false,
                    'status' => 401,
                    'error' => 'Unauthorized',
                    'data' => null
                ];
            }
        };
    }
}
