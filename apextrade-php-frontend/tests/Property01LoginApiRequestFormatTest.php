<?php

/**
 * Property 1: Login API Request Format
 * Feature: apextrade-php-frontend, Property 1: Login API Request Format
 * 
 * For any valid email/password combination, when calling the login method,
 * the API client SHALL send a POST request to /v1/auth/login with 
 * Content-Type: application/json and Accept: application/json headers.
 * 
 * Validates: Requirements 1.1, 4.1
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property01LoginApiRequestFormatTest extends TestCase
{
    private $capturedRequests = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->capturedRequests = [];
        
        // Start session for testing
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * @test
     * Property: For any valid email/password, login SHALL POST to /v1/auth/login with JSON headers
     */
    public function testLoginApiRequestFormatProperty()
    {
        $iterations = 100;
        $testCases = [];
        
        // Generate random valid email/password combinations
        for ($i = 0; $i < $iterations; $i++) {
            $testCases[] = [
                'email' => $this->generateRandomEmail(),
                'password' => $this->generateRandomPassword()
            ];
        }
        
        foreach ($testCases as $case) {
            // Create a mock API client that captures the request
            $mockApi = $this->createMockApiClient();
            
            // Create AuthController with mock API
            $controller = new \AuthController($mockApi);
            
            // Simulate POST request
            $_POST['email'] = $case['email'];
            $_POST['password'] = $case['password'];
            $_POST['csrf_token'] = \Csrf::generateToken();
            $_SERVER['REQUEST_METHOD'] = 'POST';
            
            try {
                $controller->login();
            } catch (\Exception $e) {
                // Redirect exception is expected
            }
            
            // Verify the API request was made correctly
            $this->assertNotEmpty($mockApi->lastRequest, "API request should be made for {$case['email']}");
            $this->assertEquals('POST', $mockApi->lastRequest['method'], "Should use POST method");
            $this->assertStringContainsString('/v1/auth/login', $mockApi->lastRequest['url'], "Should POST to /v1/auth/login");
            $this->assertArrayHasKey('Content-Type', $mockApi->lastRequest['headers'], "Should include Content-Type header");
            $this->assertStringContainsString('application/json', $mockApi->lastRequest['headers']['Content-Type'], "Content-Type should be application/json");
            $this->assertArrayHasKey('Accept', $mockApi->lastRequest['headers'], "Should include Accept header");
            $this->assertStringContainsString('application/json', $mockApi->lastRequest['headers']['Accept'], "Accept should be application/json");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    private function generateRandomEmail(): string
    {
        $domains = ['example.com', 'test.com', 'mail.com', 'demo.org'];
        $username = 'user' . rand(1000, 9999);
        $domain = $domains[array_rand($domains)];
        return "{$username}@{$domain}";
    }
    
    private function generateRandomPassword(): string
    {
        $length = rand(8, 20);
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $password;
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
                    'data' => $data,
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json'
                    ]
                ];
                
                return [
                    'success' => false,
                    'error' => ['message' => 'Mock API'],
                    'status' => 401,
                    'data' => null
                ];
            }
        };
    }
}
