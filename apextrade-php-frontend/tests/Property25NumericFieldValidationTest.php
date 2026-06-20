<?php

/**
 * Property 25: Numeric Field Validation
 * Feature: apextrade-php-frontend, Property 25: Numeric Field Validation
 * 
 * For any numeric field input, when a non-numeric value is entered,
 * the application SHALL display a numeric validation error.
 * 
 * Validates: Requirement 16.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';
require_once __DIR__ . '/../src/Helpers/validators.php';

class Property25NumericFieldValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any non-numeric value, validation SHALL fail
     */
    public function testNonNumericValueRejectionProperty()
    {
        $nonNumericValues = [
            'abc',
            'test123',
            '123abc',
            'NaN',
            'Infinity',
            '',
            'null',
            '1,234',     // Comma separator
            '$100',      // Currency symbol
            '10%',       // Percentage symbol
            'twelve',
            '3.14.15',   // Multiple decimals
        ];
        
        foreach ($nonNumericValues as $i => $value) {
            $isValid = validateNumeric($value);
            $this->assertFalse($isValid, "Non-numeric value '{$value}' should be invalid (test {$i})");
        }
        
        $this->assertTrue(true, "All non-numeric values were correctly rejected");
    }
    
    /**
     * @test
     * Property: For any numeric value, validation SHALL pass
     */
    public function testNumericValueAcceptanceProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate various numeric formats
            $numericValues = [
                (string)rand(-10000, 10000),           // Integer
                (string)(rand(-10000, 10000) / 100),   // Decimal
                '0',
                '-0',
                '0.0',
                (string)rand(1, 1000) . '.' . rand(0, 99),
            ];
            
            $value = $numericValues[array_rand($numericValues)];
            $isValid = validateNumeric($value);
            
            $this->assertTrue($isValid, "Numeric value '{$value}' should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} numeric values were correctly accepted");
    }
    
    /**
     * @test
     * Property: Edge cases handling
     */
    public function testNumericEdgeCasesProperty()
    {
        $testCases = [
            '0' => true,
            '-0' => true,
            '123' => true,
            '-456' => true,
            '3.14' => true,
            '-3.14' => true,
            '0.0' => true,
            '.5' => true,        // Leading decimal
            '5.' => true,        // Trailing decimal
            '+123' => true,      // Explicit positive
            '1e10' => true,      // Scientific notation
            '' => false,
            ' ' => false,
            'null' => false,
        ];
        
        foreach ($testCases as $value => $expectedValid) {
            $isValid = validateNumeric($value);
            $this->assertEquals(
                $expectedValid,
                $isValid,
                "Value '{$value}' should be " . ($expectedValid ? 'valid' : 'invalid')
            );
        }
        
        $this->assertTrue(true, "All edge cases passed");
    }
}
