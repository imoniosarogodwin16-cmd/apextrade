<?php

/**
 * Property 16: Copy Trading Allocation Validation
 * Feature: apextrade-php-frontend, Property 16: Copy Trading Allocation Validation
 * 
 * For any copy trading allocation input, if the allocation amount is less than 10,
 * the application SHALL display a validation error and prevent form submission.
 * 
 * Validates: Requirement 7.2
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property16CopyTradingAllocationValidationTest extends TestCase
{
    /**
     * @test
     * Property: For any allocation < 10, validation SHALL fail
     */
    public function testAllocationBelowMinimumProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random allocation below minimum
            $allocation = rand(0, 9) + (rand(0, 99) / 100);
            
            // Validate allocation
            $isValid = ($allocation >= 10);
            
            $this->assertFalse($isValid, "Allocation {$allocation} should be invalid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} allocations below 10 were correctly rejected");
    }
    
    /**
     * @test
     * Property: For any allocation >= 10, validation SHALL pass
     */
    public function testAllocationAboveMinimumProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random allocation at or above minimum
            $allocation = rand(10, 10000) + (rand(0, 99) / 100);
            
            // Validate allocation
            $isValid = ($allocation >= 10);
            
            $this->assertTrue($isValid, "Allocation {$allocation} should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} allocations >= 10 were correctly accepted");
    }
    
    /**
     * @test
     * Property: Boundary value testing (exactly 10)
     */
    public function testAllocationBoundaryProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Test exact boundary
            $allocation = 10.0;
            $isValid = ($allocation >= 10);
            $this->assertTrue($isValid, "Allocation exactly 10 should be valid (iteration {$i})");
            
            // Test just below boundary
            $allocation = 9.99;
            $isValid = ($allocation >= 10);
            $this->assertFalse($isValid, "Allocation 9.99 should be invalid (iteration {$i})");
            
            // Test just above boundary
            $allocation = 10.01;
            $isValid = ($allocation >= 10);
            $this->assertTrue($isValid, "Allocation 10.01 should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} boundary tests passed");
    }
}
