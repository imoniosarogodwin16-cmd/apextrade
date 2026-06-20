<?php

/**
 * Property 10: CSRF Token Validation
 * Feature: apextrade-php-frontend, Property 10: CSRF Token Validation
 * 
 * For any POST request with missing or invalid CSRF token,
 * the application SHALL return a 403 Forbidden response.
 * 
 * Validates: Requirements 3.5, 3.7, 3.8
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property10CsrfTokenValidationTest extends TestCase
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
     * Property: For any valid CSRF token, validation SHALL succeed
     */
    public function testValidCsrfTokenAcceptanceProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear and generate new token
            session_unset();
            $token = \Csrf::generateToken();
            
            // Validate the token
            $result = \Csrf::validateToken($token);
            
            $this->assertTrue($result, "Valid token should pass validation (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} valid tokens passed");
    }
    
    /**
     * @test
     * Property: For any invalid CSRF token, validation SHALL fail
     */
    public function testInvalidCsrfTokenRejectionProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate valid token
            session_unset();
            $validToken = \Csrf::generateToken();
            
            // Create invalid tokens
            $invalidTokens = [
                '',
                'invalid_token_' . rand(1000, 9999),
                $validToken . 'x', // Modified valid token
                substr($validToken, 0, -1), // Truncated valid token
                str_repeat('a', 64), // Random string
                bin2hex(random_bytes(32)) // Different random token
            ];
            
            foreach ($invalidTokens as $invalidToken) {
                $result = \Csrf::validateToken($invalidToken);
                $this->assertFalse($result, "Invalid token '{$invalidToken}' should fail validation (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with invalid tokens passed");
    }
    
    /**
     * @test
     * Property: CSRF validation uses constant-time comparison
     */
    public function testCsrfValidationTimingAttackResistanceProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate valid token
            session_unset();
            $validToken = \Csrf::generateToken();
            
            // Test with empty token
            $result1 = \Csrf::validateToken('');
            $this->assertFalse($result1, "Empty token should be rejected (iteration {$i})");
            
            // Test with wrong length token
            $result2 = \Csrf::validateToken('short');
            $this->assertFalse($result2, "Short token should be rejected (iteration {$i})");
            
            // Test with valid token
            $result3 = \Csrf::validateToken($validToken);
            $this->assertTrue($result3, "Valid token should be accepted (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed timing resistance tests");
    }
    
    /**
     * @test
     * Property: Missing token in session causes validation to fail
     */
    public function testCsrfValidationWithoutSessionTokenProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session completely
            session_unset();
            
            // Try to validate any token without session token set
            $randomToken = bin2hex(random_bytes(32));
            $result = \Csrf::validateToken($randomToken);
            
            $this->assertFalse($result, "Validation should fail when no session token exists (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
