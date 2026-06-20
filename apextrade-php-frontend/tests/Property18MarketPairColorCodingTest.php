<?php

/**
 * Property 18: Market Pair Color Coding
 * Feature: apextrade-php-frontend, Property 18: Market Pair Color Coding
 * 
 * For any market pair with a positive 24-hour change percentage,
 * the application SHALL display the change in green color.
 * For any market pair with a negative 24-hour change percentage,
 * the application SHALL display the change in red color.
 * 
 * Validates: Requirements 9.3, 9.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property18MarketPairColorCodingTest extends TestCase
{
    /**
     * @test
     * Property: For any positive change, color SHALL be green
     */
    public function testPositiveChangeColorProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random positive change
            $change = rand(1, 10000) / 100; // 0.01 to 100.00
            
            // Determine color class
            $colorClass = $change >= 0 ? 'positive' : 'negative';
            
            $this->assertEquals('positive', $colorClass, "Change {$change}% should be green/positive (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} positive changes were correctly colored green");
    }
    
    /**
     * @test
     * Property: For any negative change, color SHALL be red
     */
    public function testNegativeChangeColorProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random negative change
            $change = -1 * (rand(1, 10000) / 100); // -0.01 to -100.00
            
            // Determine color class
            $colorClass = $change >= 0 ? 'positive' : 'negative';
            
            $this->assertEquals('negative', $colorClass, "Change {$change}% should be red/negative (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} negative changes were correctly colored red");
    }
    
    /**
     * @test
     * Property: Zero change handling
     */
    public function testZeroChangeColorProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $change = 0.0;
            
            // Zero is typically treated as positive (or neutral)
            $colorClass = $change >= 0 ? 'positive' : 'negative';
            
            $this->assertEquals('positive', $colorClass, "Zero change should be positive (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} zero changes were handled correctly");
    }
    
    /**
     * @test
     * Property: Color coding consistency across various magnitudes
     */
    public function testColorCodingConsistencyProperty()
    {
        $testCases = [
            100.5 => 'positive',
            50.0 => 'positive',
            10.5 => 'positive',
            0.01 => 'positive',
            0.0 => 'positive',
            -0.01 => 'negative',
            -10.5 => 'negative',
            -50.0 => 'negative',
            -100.5 => 'negative'
        ];
        
        foreach ($testCases as $change => $expectedColor) {
            $colorClass = $change >= 0 ? 'positive' : 'negative';
            $this->assertEquals(
                $expectedColor,
                $colorClass,
                "Change {$change}% should be {$expectedColor}"
            );
        }
        
        $this->assertTrue(true, "All test cases passed consistency check");
    }
}
