<?php

/**
 * Property 7: Email Format Validation
 * Feature: apextrade-php-frontend, Property 7: Email Format Validation
 * 
 * For any email input, the validation function SHALL correctly accept valid email formats
 * and reject invalid email formats according to RFC standards.
 * 
 * Validates: Requirements 2.1, 16.2
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';
require_once __DIR__ . '/../src/Helpers/validators.php';

class Property07EmailFormatValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any valid email, validation SHALL accept it
     */
    public function testValidEmailAcceptanceProperty()
    {
        $iterations = 100;
        $validEmails = [];
        
        // Generate random valid emails
        for ($i = 0; $i < $iterations; $i++) {
            $validEmails[] = $this->generateValidEmail();
        }
        
        foreach ($validEmails as $i => $email) {
            $result = validateEmail($email);
            $this->assertTrue($result, "Valid email '{$email}' should be accepted (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} valid emails passed");
    }
    
    /**
     * @test
     * Property: For any invalid email, validation SHALL reject it
     */
    public function testInvalidEmailRejectionProperty()
    {
        $invalidEmails = [
            'notanemail',
            '@example.com',
            'user@',
            'user @example.com',
            'user@.com',
            'user@example',
            'user..name@example.com',
            'user@example..com',
            '',
            'user@',
            '@domain.com',
            'user name@example.com',
            'user@exam ple.com',
            'user@@example.com',
            'user@example,com',
            'user#example.com'
        ];
        
        // Add more random invalid emails
        for ($i = 0; $i < 50; $i++) {
            $invalidEmails[] = $this->generateInvalidEmail();
        }
        
        foreach ($invalidEmails as $i => $email) {
            $result = validateEmail($email);
            $this->assertFalse($result, "Invalid email '{$email}' should be rejected (iteration {$i})");
        }
        
        $this->assertTrue(true, "All invalid emails were correctly rejected");
    }
    
    /**
     * @test
     * Property: Email validation is consistent across multiple calls
     */
    public function testEmailValidationConsistencyProperty()
    {
        $testEmails = [
            'valid@example.com' => true,
            'invalid@' => false,
            'test.user@domain.co.uk' => true,
            'badformat@' => false
        ];
        
        // Test each email 50 times
        foreach ($testEmails as $email => $expectedResult) {
            for ($i = 0; $i < 50; $i++) {
                $result = validateEmail($email);
                $this->assertEquals($expectedResult, $result, "Email '{$email}' validation should be consistent (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "Email validation is consistent");
    }
    
    private function generateValidEmail(): string
    {
        $domains = ['example.com', 'test.org', 'mail.com', 'demo.net', 'sample.co.uk'];
        $prefixes = ['user', 'test', 'admin', 'info', 'contact', 'support'];
        
        $username = $prefixes[array_rand($prefixes)] . rand(1, 999);
        $domain = $domains[array_rand($domains)];
        
        return "{$username}@{$domain}";
    }
    
    private function generateInvalidEmail(): string
    {
        $invalidPatterns = [
            'user@',
            '@domain.com',
            'nodomain',
            'user @domain.com',
            'user@domain',
            'user@@domain.com'
        ];
        
        return $invalidPatterns[array_rand($invalidPatterns)] . rand(1, 999);
    }
}
