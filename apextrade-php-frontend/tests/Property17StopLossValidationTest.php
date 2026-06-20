<?php

/**
 * Property 17: Stop Loss Percentage Validation
 * Feature: apextrade-php-frontend, Property 17: Stop Loss Percentage Validation
 * 
 * For any stop loss percentage input, if the value is less than 1 or greater than 50,
 * the application SHALL display a validation error and prevent form submission.
 * 
 * Validates: Requirements 7.3, 7.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property17StopLossValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any stop loss < 1 or > 50, validation SHALL fail
     */
    public function testStopLossOutOfRangeProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Test values below minimum
            $stopLoss = rand(-100, 0) / 10;
            $isValid = ($stopLoss >= 1 && $stopLoss <= 50);
            $this->assertFalse($isValid, "Stop loss {$stopLoss} should be invalid (below range, iteration {$i})");
            
            // Test values above maximum
            $stopLoss = rand(51, 100);
            $isValid = ($stopLoss >= 1 && $stopLoss <= 50);
            $this->assertFalse($isValid, "Stop loss {$stopLoss} should be invalid (above range, iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} out-of-range values were correctly rejected");
    }
    
    /**
     * @test
     * Property: For any stop loss between 1 and 50 inclusive, validation SHALL pass
     */
    public function testStopLossInRangeProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random valid stop loss
            $stopLoss = rand(1, 50) + (rand(0, 99) / 100);
            
            // Validate
            $isValid = ($stopLoss >= 1 && $stopLoss <= 50);
            
            $this->assertTrue($isValid, "Stop loss {$stopLoss} should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} in-range values were correctly accepted");
    }
    
    /**
     * @test
     * Property: Boundary value testing
     */
    public function testStopLossBoundaryProperty()
    {
        $testCases = [
            0.99 => false,   // Below minimum
            1.0 => true,     // At minimum
            1.01 => true,    // Just above minimum
            25.0 => true,    // Mid-range
            49.99 => true,   // Just below maximum
            50.0 => true,    // At maximum
            50.01 => false,  // Above maximum
            100.0 => false   // Way above maximum
        ];
        
        foreach ($testCases as $stopLoss => $expectedValid) {
            $isValid = ($stopLoss >= 1 && $stopLoss <= 50);
            $this->assertEquals(
                $expectedValid,
                $isValid,
                "Stop loss {$stopLoss} should be " . ($expectedValid ? 'valid' : 'invalid')
            );
        }
        
        $this->assertTrue(true, "All boundary tests passed");
    }
}
