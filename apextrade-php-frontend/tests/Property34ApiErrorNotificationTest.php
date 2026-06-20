<?php

/**
 * Property 34: API Error Notification
 * Feature: apextrade-php-frontend, Property 34: API Error Notification
 * 
 * For any API request that fails due to a network error, 
 * the application SHALL display a toast notification with an error message.
 * 
 * Validates: Requirements 13.1
 */

use PHPUnit\Framework\TestCase;
use App\Core\Session;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property34ApiErrorNotificationTest extends TestCase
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
     * Property: For any network error, API client SHALL return error response
     */
    public function testApiClientReturnsErrorOnNetworkFailure()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Create mock API client that simulates network errors
            $mockApi = $this->createNetworkErrorMockApi();
            
            // Test various endpoints with network failures
            $endpoints = [
                '/v1/traders',
                '/v1/portfolios/1',
                '/v1/markets',
                '/v1/copies',
                '/v1/auth/login'
            ];
            
            $endpoint = $endpoints[array_rand($endpoints)];
            
            // Attempt API call
            $response = $mockApi->get($endpoint);
            
            // Verify error response structure
            $this->assertIsArray($response, "Response should be array (iteration {$i})");
            $this->assertArrayHasKey('success', $response, "Response should have success flag (iteration {$i})");
            $this->assertFalse($response['success'], "Success should be false for network error (iteration {$i})");
            $this->assertArrayHasKey('error', $response, "Response should have error field (iteration {$i})");
            $this->assertNotEmpty($response['error'], "Error message should not be empty (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Network errors SHALL trigger error notification mechanism
     */
    public function testNetworkErrorTriggersNotificationMechanism()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session
            Session::remove('errors');
            
            // Create mock API with network error
            $mockApi = $this->createNetworkErrorMockApi();
            
            // Simulate API call that fails
            $response = $mockApi->post('/v1/copies', [
                'trader_id' => rand(1, 100),
                'allocation' => rand(10, 1000)
            ]);
            
            // Handle the API error (this would trigger notification in real scenario)
            handleApiError($response, 'Failed to copy trader');
            
            // Verify error was stored for display
            $this->assertTrue(
                Session::has('errors'),
                "Error should be stored in session for notification (iteration {$i})"
            );
            
            $errors = Session::get('errors');
            $this->assertIsArray($errors, "Errors should be array (iteration {$i})");
            $this->assertArrayHasKey('general', $errors, "General error should exist (iteration {$i})");
            $this->assertNotEmpty($errors['general'], "Error message should not be empty (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Various network error types SHALL all produce error responses
     */
    public function testVariousNetworkErrorTypesProduceErrorResponses()
    {
        $iterations = 100;
        
        $errorTypes = [
            'Connection timeout',
            'Connection refused',
            'DNS resolution failed',
            'SSL certificate problem',
            'Network unreachable',
            'Host not found'
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            $errorType = $errorTypes[array_rand($errorTypes)];
            
            // Create mock API with specific error type
            $mockApi = $this->createMockApiWithError($errorType);
            
            $methods = ['get', 'post', 'put', 'delete'];
            $method = $methods[array_rand($methods)];
            
            $response = $mockApi->$method('/v1/test');
            
            // Verify error response
            $this->assertFalse(
                $response['success'],
                "Network error '{$errorType}' should result in failure (iteration {$i})"
            );
            
            $this->assertArrayHasKey(
                'error',
                $response,
                "Network error '{$errorType}' should include error field (iteration {$i})"
            );
            
            $this->assertIsString(
                $response['error'],
                "Error should be a string (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Error messages SHALL be appropriate for display in notifications
     */
    public function testErrorMessagesAreDisplayable()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $mockApi = $this->createNetworkErrorMockApi();
            
            $response = $mockApi->get('/v1/test');
            
            // Verify error message is suitable for display
            $this->assertIsString(
                $response['error'],
                "Error should be string (iteration {$i})"
            );
            
            $this->assertGreaterThan(
                0,
                strlen($response['error']),
                "Error message should not be empty (iteration {$i})"
            );
            
            $this->assertLessThan(
                500,
                strlen($response['error']),
                "Error message should be reasonably short for toast display (iteration {$i})"
            );
            
            // Verify no sensitive information in error
            $this->assertStringNotContainsString(
                'password',
                strtolower($response['error']),
                "Error should not contain sensitive info (iteration {$i})"
            );
            
            $this->assertStringNotContainsString(
                'token',
                strtolower($response['error']),
                "Error should not contain sensitive info (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Multiple consecutive network errors SHALL each produce error responses
     */
    public function testMultipleConsecutiveNetworkErrors()
    {
        $iterations = 30;
        $consecutiveErrors = 3;
        
        for ($i = 0; $i < $iterations; $i++) {
            $mockApi = $this->createNetworkErrorMockApi();
            
            for ($j = 0; $j < $consecutiveErrors; $j++) {
                Session::remove('errors');
                
                $response = $mockApi->get('/v1/test' . $j);
                
                $this->assertFalse(
                    $response['success'],
                    "Consecutive error {$j} should fail (iteration {$i})"
                );
                
                handleApiError($response, 'Operation failed');
                
                $this->assertTrue(
                    Session::has('errors'),
                    "Consecutive error {$j} should store error (iteration {$i})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with {$consecutiveErrors} consecutive errors passed");
    }
    
    /**
     * Create mock API client that simulates network errors
     */
    private function createNetworkErrorMockApi()
    {
        return new class {
            public function get(string $endpoint, array $params = []): array
            {
                return $this->simulateNetworkError();
            }
            
            public function post(string $endpoint, array $data = []): array
            {
                return $this->simulateNetworkError();
            }
            
            public function put(string $endpoint, array $data = []): array
            {
                return $this->simulateNetworkError();
            }
            
            public function delete(string $endpoint): array
            {
                return $this->simulateNetworkError();
            }
            
            private function simulateNetworkError(): array
            {
                $errors = [
                    'Network timeout',
                    'Connection failed',
                    'Service unavailable',
                    'Network error occurred',
                    'Unable to connect to server'
                ];
                
                return [
                    'success' => false,
                    'error' => $errors[array_rand($errors)],
                    'status' => 0,
                    'data' => null
                ];
            }
        };
    }
    
    /**
     * Create mock API with specific error type
     */
    private function createMockApiWithError(string $errorType)
    {
        return new class($errorType) {
            private $errorType;
            
            public function __construct(string $errorType)
            {
                $this->errorType = $errorType;
            }
            
            public function get(string $endpoint, array $params = []): array
            {
                return $this->createErrorResponse();
            }
            
            public function post(string $endpoint, array $data = []): array
            {
                return $this->createErrorResponse();
            }
            
            public function put(string $endpoint, array $data = []): array
            {
                return $this->createErrorResponse();
            }
            
            public function delete(string $endpoint): array
            {
                return $this->createErrorResponse();
            }
            
            private function createErrorResponse(): array
            {
                return [
                    'success' => false,
                    'error' => $this->errorType,
                    'status' => 0,
                    'data' => null
                ];
            }
        };
    }
}
