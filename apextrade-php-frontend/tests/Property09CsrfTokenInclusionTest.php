<?php

/**
 * Property 9: CSRF Token Inclusion in Forms
 * Feature: apextrade-php-frontend, Property 9: CSRF Token Inclusion in Forms
 * 
 * For any form rendering, the CSRF token SHALL be included as a hidden field,
 * and for any page with forms, the CSRF token SHALL be included in a meta tag.
 * 
 * Validates: Requirements 3.2, 3.3
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property09CsrfTokenInclusionTest extends TestCase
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
     * Property: For any form, CSRF token SHALL be in hidden field
     */
    public function testCsrfTokenHiddenFieldProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear and generate new token
            session_unset();
            $token = \Csrf::generateToken();
            
            // Generate hidden field
            $hiddenField = \Csrf::field();
            
            // Verify field contains token
            $this->assertStringContainsString('<input', $hiddenField, "Should be an input element (iteration {$i})");
            $this->assertStringContainsString('type="hidden"', $hiddenField, "Should be hidden input (iteration {$i})");
            $this->assertStringContainsString('name="csrf_token"', $hiddenField, "Should have name csrf_token (iteration {$i})");
            $this->assertStringContainsString('value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '"', $hiddenField, "Should contain escaped token value (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: For any page, CSRF token SHALL be in meta tag
     */
    public function testCsrfTokenMetaTagProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear and generate new token
            session_unset();
            $token = \Csrf::generateToken();
            
            // Generate meta tag
            $metaTag = \Csrf::metaTag();
            
            // Verify meta tag contains token
            $this->assertStringContainsString('<meta', $metaTag, "Should be a meta element (iteration {$i})");
            $this->assertStringContainsString('name="csrf-token"', $metaTag, "Should have name csrf-token (iteration {$i})");
            $this->assertStringContainsString('content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '"', $metaTag, "Should contain escaped token content (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Token in field and meta tag match
     */
    public function testCsrfTokenConsistencyProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear and generate new token
            session_unset();
            $token = \Csrf::generateToken();
            
            // Generate both field and meta tag
            $field = \Csrf::field();
            $meta = \Csrf::metaTag();
            
            // Extract token from field using regex
            preg_match('/value="([^"]+)"/', $field, $fieldMatches);
            $fieldToken = $fieldMatches[1] ?? '';
            
            // Extract token from meta using regex
            preg_match('/content="([^"]+)"/', $meta, $metaMatches);
            $metaToken = $metaMatches[1] ?? '';
            
            // Verify tokens match
            $this->assertEquals($fieldToken, $metaToken, "Field and meta tokens should match (iteration {$i})");
            $this->assertEquals(htmlspecialchars($token, ENT_QUOTES, 'UTF-8'), $fieldToken, "Field token should match generated token (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
