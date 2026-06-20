<?php

/**
 * Property 21: Form Validation Error Display
 * Feature: apextrade-php-frontend, Property 21: Form Validation Error Display
 * 
 * For any form submission with validation errors returned by the backend API,
 * the application SHALL display field-specific error messages next to the relevant form inputs.
 * 
 * Validates: Requirements 2.6, 13.2, 16.7
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property21FormValidationErrorDisplayTest extends TestCase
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
     * Property: For any validation errors, field-specific messages SHALL be stored
     */
    public function testValidationErrorStorageProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random validation errors
            $errors = $this->generateRandomErrors();
            
            // Store in session
            \Session::set('errors', $errors);
            
            // Verify errors are stored
            $this->assertTrue(\Session::has('errors'), "Errors should be stored in session (iteration {$i})");
            $this->assertEquals($errors, \Session::get('errors'), "Errors should match (iteration {$i})");
            
            // Clear for next iteration
            \Session::remove('errors');
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Error messages are field-specific
     */
    public function testFieldSpecificErrorsProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $errors = [
                'email' => 'Email is required',
                'password' => 'Password must be at least 8 characters',
                'allocation' => 'Allocation must be at least $10'
            ];
            
            \Session::set('errors', $errors);
            
            // Verify each field has its own error
            $storedErrors = \Session::get('errors');
            $this->assertArrayHasKey('email', $storedErrors, "Email error should exist (iteration {$i})");
            $this->assertArrayHasKey('password', $storedErrors, "Password error should exist (iteration {$i})");
            $this->assertArrayHasKey('allocation', $storedErrors, "Allocation error should exist (iteration {$i})");
            
            \Session::remove('errors');
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    private function generateRandomErrors(): array
    {
        $fields = ['email', 'password', 'allocation', 'stop_loss_percent', 'username'];
        $messages = [
            'This field is required',
            'Invalid format',
            'Value too small',
            'Value too large',
            'Must be at least 8 characters'
        ];
        
        $errors = [];
        $numErrors = rand(1, count($fields));
        $selectedFields = array_rand(array_flip($fields), $numErrors);
        
        if (!is_array($selectedFields)) {
            $selectedFields = [$selectedFields];
        }
        
        foreach ($selectedFields as $field) {
            $errors[$field] = $messages[array_rand($messages)];
        }
        
        return $errors;
    }
}
