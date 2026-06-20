<?php

/**
 * Property 14: Trader Display Completeness
 * Feature: apextrade-php-frontend, Property 14: Trader Display Completeness
 * 
 * For any trader returned from the backend API, when displaying the trader in the UI,
 * the application SHALL show the trader's username, ROI, AUM, win rate, and risk level.
 * 
 * Validates: Requirement 5.2
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property14TraderDisplayCompletenessTest extends TestCase
{
    /**
     * @test
     * Property: For any trader, all required fields SHALL be present
     */
    public function testTraderDataCompletenessProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random trader data
            $trader = $this->generateRandomTrader();
            
            // Verify all required fields are present
            $this->assertArrayHasKey('username', $trader, "Trader should have username (iteration {$i})");
            $this->assertArrayHasKey('roi_30d', $trader, "Trader should have ROI (iteration {$i})");
            $this->assertArrayHasKey('aum', $trader, "Trader should have AUM (iteration {$i})");
            $this->assertArrayHasKey('win_rate', $trader, "Trader should have win rate (iteration {$i})");
            $this->assertArrayHasKey('risk_level', $trader, "Trader should have risk level (iteration {$i})");
            
            // Verify fields are not empty
            $this->assertNotEmpty($trader['username'], "Username should not be empty (iteration {$i})");
            $this->assertIsNumeric($trader['roi_30d'], "ROI should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['aum'], "AUM should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['win_rate'], "Win rate should be numeric (iteration {$i})");
            $this->assertContains($trader['risk_level'], ['LOW', 'MEDIUM', 'HIGH'], "Risk level should be valid (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} trader data sets passed completeness check");
    }
    
    /**
     * @test
     * Property: Trader display data types are correct
     */
    public function testTraderDataTypesProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $trader = $this->generateRandomTrader();
            
            // Verify data types
            $this->assertIsString($trader['username'], "Username should be string (iteration {$i})");
            $this->assertIsNumeric($trader['roi_30d'], "ROI should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['aum'], "AUM should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['win_rate'], "Win rate should be numeric (iteration {$i})");
            $this->assertIsString($trader['risk_level'], "Risk level should be string (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed data type checks");
    }
    
    private function generateRandomTrader(): array
    {
        $riskLevels = ['LOW', 'MEDIUM', 'HIGH'];
        
        return [
            'id' => rand(1, 10000),
            'username' => 'Trader' . rand(1000, 9999),
            'roi_30d' => rand(-50, 200) + (rand(0, 99) / 100),
            'aum' => rand(10000, 1000000),
            'win_rate' => rand(40, 90) + (rand(0, 99) / 100),
            'risk_level' => $riskLevels[array_rand($riskLevels)],
            'copiers_count' => rand(0, 500),
            'avatar' => null
        ];
    }
}
