<?php

/**
 * Property 8: CSRF Token Generation Length
 * Feature: apextrade-php-frontend, Property 8: CSRF Token Generation Length
 * 
 * For any CSRF token generation, the generated token SHALL have
 * a minimum length of 32 characters.
 * 
 * Validates: Requirement 3.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property08CsrfTokenGenerationLengthTest extends TestCase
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
     * Property: For any CSRF token, length SHALL be at least 32 characters
     */
    public function testCsrfTokenMinimumLengthProperty()
    {
        $iterations = 100;
        $minLength = 32;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session to force new token generation
            session_unset();
            
            // Generate new token
            $token = \Csrf::generateToken();
            
            // Verify token length
            $actualLength = strlen($token);
            $this->assertGreaterThanOrEqual(
                $minLength,
                $actualLength,
                "CSRF token should be at least {$minLength} characters, got {$actualLength} (iteration {$i})"
            );
            
            // Verify token is not empty
            $this->assertNotEmpty($token, "CSRF token should not be empty (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} tokens met minimum length requirement");
    }
    
    /**
     * @test
     * Property: All CSRF tokens are unique
     */
    public function testCsrfTokenUniquenessProperty()
    {
        $iterations = 100;
        $tokens = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session to force new token
            session_unset();
            
            $token = \Csrf::generateToken();
            
            // Verify uniqueness
            $this->assertNotContains($token, $tokens, "Token should be unique (iteration {$i})");
            
            $tokens[] = $token;
        }
        
        // Verify all tokens are different
        $uniqueTokens = array_unique($tokens);
        $this->assertCount($iterations, $uniqueTokens, "All {$iterations} tokens should be unique");
    }
    
    /**
     * @test
     * Property: CSRF token persists in session across multiple calls
     */
    public function testCsrfTokenPersistenceProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear and start fresh
            session_unset();
            
            // First generation
            $token1 = \Csrf::generateToken();
            
            // Second call should return same token (from session)
            $token2 = \Csrf::generateToken();
            
            $this->assertEquals($token1, $token2, "Token should persist in session (iteration {$i})");
            $this->assertGreaterThanOrEqual(32, strlen($token1), "Persisted token should still meet length requirement (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
