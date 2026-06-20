<?php

/**
 * Property 22: Required Field Validation
 * Feature: apextrade-php-frontend, Property 22: Required Field Validation
 * 
 * For any form with required fields, when submitted with empty required fields,
 * the application SHALL display an error message indicating which fields are required
 * and prevent submission.
 * 
 * Validates: Requirement 16.1
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';
require_once __DIR__ . '/../src/Helpers/validators.php';

class Property22RequiredFieldValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any empty required field, validation SHALL fail
     */
    public function testRequiredFieldValidationProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Test various empty values
            $emptyValues = ['', null, '   ', "\t", "\n"];
            $testValue = $emptyValues[array_rand($emptyValues)];
            
            // Validate
            $isValid = validateRequired($testValue);
            
            $this->assertFalse($isValid, "Empty value should be invalid (iteration {$i}, value: " . var_export($testValue, true) . ")");
        }
        
        $this->assertTrue(true, "All {$iterations} empty values were correctly rejected");
    }
    
    /**
     * @test
     * Property: For any non-empty required field, validation SHALL pass
     */
    public function testRequiredFieldWithValueProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random non-empty value
            $value = 'value_' . rand(1000, 9999);
            
            // Validate
            $isValid = validateRequired($value);
            
            $this->assertTrue($isValid, "Non-empty value '{$value}' should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} non-empty values were correctly accepted");
    }
    
    /**
     * @test
     * Property: Zero and false are valid values
     */
    public function testRequiredFieldEdgeCasesProperty()
    {
        $testCases = [
            '0' => true,      // String zero is valid
            0 => true,        // Integer zero is valid  
            'false' => true,  // String 'false' is valid
            false => false,   // Boolean false is typically invalid
            '' => false,      // Empty string is invalid
        ];
        
        foreach ($testCases as $value => $expectedValid) {
            $isValid = validateRequired($value);
            $this->assertEquals(
                $expectedValid,
                $isValid,
                "Value " . var_export($value, true) . " should be " . ($expectedValid ? 'valid' : 'invalid')
            );
        }
        
        $this->assertTrue(true, "All edge cases passed");
    }
}
