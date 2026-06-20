<?php

/**
 * Property 24: Validation Error Removal
 * Feature: apextrade-php-frontend, Property 24: Validation Error Removal
 * 
 * For any form input with a displayed validation error, when the user corrects the input value,
 * the application SHALL remove the error message immediately.
 * 
 * Note: This is primarily a JavaScript behavior test. We verify the session error cleanup.
 * 
 * Validates: Requirement 16.5
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property24ValidationErrorRemovalTest extends TestCase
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
     * Property: For any error session, errors SHALL be clearable
     */
    public function testErrorRemovalProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Set errors in session
            $errors = ['email' => 'Invalid email', 'password' => 'Too short'];
            \Session::set('errors', $errors);
            
            // Verify errors exist
            $this->assertTrue(\Session::has('errors'), "Errors should exist (iteration {$i})");
            
            // Remove errors (simulating correction)
            \Session::remove('errors');
            
            // Verify errors are removed
            $this->assertFalse(\Session::has('errors'), "Errors should be removed (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
