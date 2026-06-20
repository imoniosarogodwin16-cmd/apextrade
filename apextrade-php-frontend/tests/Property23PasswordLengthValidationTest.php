<?php

/**
 * Property 23: Password Length Validation
 * Feature: apextrade-php-frontend, Property 23: Password Length Validation
 * 
 * For any registration form password input with length less than 8 characters,
 * the application SHALL display a password length validation error.
 * 
 * Validates: Requirement 16.3
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';
require_once __DIR__ . '/../src/Helpers/validators.php';

class Property23PasswordLengthValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any password < 8 characters, validation SHALL fail
     */
    public function testPasswordBelowMinimumLengthProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random password shorter than 8 characters
            $length = rand(0, 7);
            $password = $this->generateRandomString($length);
            
            // Validate
            $isValid = validatePassword($password);
            
            $this->assertFalse($isValid, "Password of length {$length} should be invalid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} short passwords were correctly rejected");
    }
    
    /**
     * @test
     * Property: For any password >= 8 characters, validation SHALL pass
     */
    public function testPasswordAboveMinimumLengthProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random password 8+ characters
            $length = rand(8, 50);
            $password = $this->generateRandomString($length);
            
            // Validate
            $isValid = validatePassword($password);
            
            $this->assertTrue($isValid, "Password of length {$length} should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} long passwords were correctly accepted");
    }
    
    /**
     * @test
     * Property: Boundary testing (exactly 8 characters)
     */
    public function testPasswordBoundaryLengthProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Exactly 8 characters
            $password = $this->generateRandomString(8);
            $isValid = validatePassword($password);
            $this->assertTrue($isValid, "Password of exactly 8 characters should be valid (iteration {$i})");
            
            // Exactly 7 characters
            $password = $this->generateRandomString(7);
            $isValid = validatePassword($password);
            $this->assertFalse($isValid, "Password of exactly 7 characters should be invalid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} boundary tests passed");
    }
    
    private function generateRandomString(int $length): string
    {
        if ($length === 0) {
            return '';
        }
        
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $string = '';
        
        for ($i = 0; $i < $length; $i++) {
            $string .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $string;
    }
}
