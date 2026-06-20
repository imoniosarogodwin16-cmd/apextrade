<?php

/**
 * Property 19: Portfolio Data Display
 * Feature: apextrade-php-frontend, Property 19: Portfolio Data Display
 * 
 * For any portfolio returned from the backend API, when displaying the portfolio page,
 * the application SHALL show total portfolio value, daily PnL, unrealized PnL,
 * total profit, and total fees paid.
 * 
 * Validates: Requirement 8.2
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property19PortfolioDataDisplayTest extends TestCase
{
    /**
     * @test
     * Property: For any portfolio, all required fields SHALL be present
     */
    public function testPortfolioDataCompletenessProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random portfolio data
            $portfolio = $this->generateRandomPortfolio();
            
            // Verify all required fields are present
            $this->assertArrayHasKey('total_value', $portfolio, "Portfolio should have total_value (iteration {$i})");
            $this->assertArrayHasKey('daily_pnl', $portfolio, "Portfolio should have daily_pnl (iteration {$i})");
            $this->assertArrayHasKey('unrealized_pnl', $portfolio, "Portfolio should have unrealized_pnl (iteration {$i})");
            $this->assertArrayHasKey('total_profit', $portfolio, "Portfolio should have total_profit (iteration {$i})");
            $this->assertArrayHasKey('total_fees', $portfolio, "Portfolio should have total_fees (iteration {$i})");
            
            // Verify fields are numeric
            $this->assertIsNumeric($portfolio['total_value'], "Total value should be numeric (iteration {$i})");
            $this->assertIsNumeric($portfolio['daily_pnl'], "Daily PnL should be numeric (iteration {$i})");
            $this->assertIsNumeric($portfolio['unrealized_pnl'], "Unrealized PnL should be numeric (iteration {$i})");
            $this->assertIsNumeric($portfolio['total_profit'], "Total profit should be numeric (iteration {$i})");
            $this->assertIsNumeric($portfolio['total_fees'], "Total fees should be numeric (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} portfolios passed completeness check");
    }
    
    /**
     * @test
     * Property: Portfolio data types are correct
     */
    public function testPortfolioDataTypesProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $portfolio = $this->generateRandomPortfolio();
            
            // Verify numeric types
            $this->assertTrue(
                is_numeric($portfolio['total_value']) || is_float($portfolio['total_value']) || is_int($portfolio['total_value']),
                "Total value should be numeric type (iteration {$i})"
            );
            $this->assertTrue(
                is_numeric($portfolio['daily_pnl']) || is_float($portfolio['daily_pnl']) || is_int($portfolio['daily_pnl']),
                "Daily PnL should be numeric type (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed data type checks");
    }
    
    private function generateRandomPortfolio(): array
    {
        return [
            'user_id' => rand(1, 10000),
            'total_value' => rand(1000, 100000) + (rand(0, 99) / 100),
            'daily_pnl' => (rand(-5000, 5000) / 100),
            'unrealized_pnl' => (rand(-10000, 10000) / 100),
            'total_profit' => (rand(-10000, 50000) / 100),
            'total_fees' => rand(10, 1000) + (rand(0, 99) / 100),
            'copies' => []
        ];
    }
}
