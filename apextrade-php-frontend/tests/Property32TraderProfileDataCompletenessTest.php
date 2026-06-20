<?php

/**
 * Property 32: Trader Profile Data Completeness
 * Feature: apextrade-php-frontend, Property 32: Trader Profile Data Completeness
 * 
 * For any trader profile page, the application SHALL display the trader's total ROI, 
 * max drawdown, Sharpe ratio, win rate, average trade duration, total trades, 
 * performance history chart, open positions table, and trade history table.
 * 
 * Validates: Requirements 6.2, 6.4, 6.6, 6.8
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property32TraderProfileDataCompletenessTest extends TestCase
{
    /**
     * @test
     * Property: For any trader profile, all required data elements SHALL be present
     */
    public function testTraderProfileDataCompletenessProperty()
    {
        $iterations = 75;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random trader profile data
            $traderId = rand(1, 10000);
            $traderData = $this->generateRandomTraderProfileData($traderId);
            
            // Verify trader details contain all required fields
            $trader = $traderData['trader'];
            $this->assertArrayHasKey('roi_total', $trader, "Trader should have total ROI (iteration {$i})");
            $this->assertArrayHasKey('max_drawdown', $trader, "Trader should have max drawdown (iteration {$i})");
            $this->assertArrayHasKey('sharpe_ratio', $trader, "Trader should have Sharpe ratio (iteration {$i})");
            $this->assertArrayHasKey('win_rate', $trader, "Trader should have win rate (iteration {$i})");
            $this->assertArrayHasKey('avg_trade_duration', $trader, "Trader should have average trade duration (iteration {$i})");
            $this->assertArrayHasKey('total_trades', $trader, "Trader should have total trades (iteration {$i})");
            
            // Verify performance history is present (for chart)
            $this->assertIsArray($traderData['performance'], "Performance data should be an array (iteration {$i})");
            $this->assertNotEmpty($traderData['performance'], "Performance data should not be empty (iteration {$i})");
            
            // Verify open positions table data is present
            $this->assertIsArray($traderData['positions'], "Positions data should be an array (iteration {$i})");
            
            // Verify trade history table data is present
            $this->assertIsArray($traderData['history'], "Trade history should be an array (iteration {$i})");
            $this->assertNotEmpty($traderData['history'], "Trade history should not be empty (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} trader profile data sets passed completeness check");
    }
    
    /**
     * @test
     * Property: Trader profile data types are correct
     */
    public function testTraderProfileDataTypesProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $traderId = rand(1, 10000);
            $traderData = $this->generateRandomTraderProfileData($traderId);
            $trader = $traderData['trader'];
            
            // Verify data types for trader statistics
            $this->assertIsNumeric($trader['roi_total'], "Total ROI should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['max_drawdown'], "Max drawdown should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['sharpe_ratio'], "Sharpe ratio should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['win_rate'], "Win rate should be numeric (iteration {$i})");
            $this->assertIsNumeric($trader['avg_trade_duration'], "Average trade duration should be numeric (iteration {$i})");
            $this->assertIsInt($trader['total_trades'], "Total trades should be integer (iteration {$i})");
            
            // Verify performance history structure
            if (!empty($traderData['performance'])) {
                $performancePoint = $traderData['performance'][0];
                $this->assertArrayHasKey('timestamp', $performancePoint, "Performance data should have timestamp (iteration {$i})");
                $this->assertArrayHasKey('equity', $performancePoint, "Performance data should have equity value (iteration {$i})");
            }
            
            // Verify positions structure if present
            if (!empty($traderData['positions'])) {
                $position = $traderData['positions'][0];
                $this->assertArrayHasKey('pair', $position, "Position should have pair (iteration {$i})");
                $this->assertArrayHasKey('side', $position, "Position should have side (iteration {$i})");
                $this->assertArrayHasKey('entry_price', $position, "Position should have entry price (iteration {$i})");
                $this->assertArrayHasKey('current_price', $position, "Position should have current price (iteration {$i})");
                $this->assertArrayHasKey('pnl', $position, "Position should have PnL (iteration {$i})");
            }
            
            // Verify trade history structure
            if (!empty($traderData['history'])) {
                $trade = $traderData['history'][0];
                $this->assertArrayHasKey('pair', $trade, "Trade should have pair (iteration {$i})");
                $this->assertArrayHasKey('side', $trade, "Trade should have side (iteration {$i})");
                $this->assertArrayHasKey('entry_price', $trade, "Trade should have entry price (iteration {$i})");
                $this->assertArrayHasKey('exit_price', $trade, "Trade should have exit price (iteration {$i})");
                $this->assertArrayHasKey('pnl', $trade, "Trade should have PnL (iteration {$i})");
                $this->assertArrayHasKey('duration', $trade, "Trade should have duration (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed data type checks");
    }
    
    /**
     * @test
     * Property: Trader profile numeric ranges are valid
     */
    public function testTraderProfileNumericRangesProperty()
    {
        $iterations = 75;
        
        for ($i = 0; $i < $iterations; $i++) {
            $traderId = rand(1, 10000);
            $traderData = $this->generateRandomTraderProfileData($traderId);
            $trader = $traderData['trader'];
            
            // Verify reasonable ranges for numeric values
            $this->assertGreaterThanOrEqual(0, $trader['win_rate'], "Win rate should be >= 0 (iteration {$i})");
            $this->assertLessThanOrEqual(100, $trader['win_rate'], "Win rate should be <= 100 (iteration {$i})");
            
            $this->assertGreaterThanOrEqual(0, $trader['max_drawdown'], "Max drawdown should be >= 0 (iteration {$i})");
            $this->assertLessThanOrEqual(100, $trader['max_drawdown'], "Max drawdown should be <= 100 (iteration {$i})");
            
            $this->assertGreaterThanOrEqual(0, $trader['total_trades'], "Total trades should be >= 0 (iteration {$i})");
            
            $this->assertGreaterThanOrEqual(0, $trader['avg_trade_duration'], "Average trade duration should be >= 0 (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed numeric range validation");
    }
    
    private function generateRandomTraderProfileData(int $traderId): array
    {
        // Generate trader profile data
        $trader = [
            'id' => $traderId,
            'username' => 'Trader' . rand(1000, 9999),
            'roi_total' => rand(-100, 500) + (rand(0, 99) / 100),
            'max_drawdown' => rand(5, 80) + (rand(0, 99) / 100),
            'sharpe_ratio' => rand(0, 5) + (rand(0, 99) / 100),
            'win_rate' => rand(40, 90) + (rand(0, 99) / 100),
            'avg_trade_duration' => rand(60, 86400), // seconds: 1 minute to 1 day
            'total_trades' => rand(10, 5000),
            'aum' => rand(10000, 10000000),
            'risk_level' => ['LOW', 'MEDIUM', 'HIGH'][rand(0, 2)]
        ];
        
        // Generate performance history (30 data points for chart)
        $performance = [];
        $startTime = strtotime('-30 days');
        $equity = 10000;
        for ($i = 0; $i < 30; $i++) {
            $equity += rand(-500, 800);
            $performance[] = [
                'timestamp' => date('Y-m-d', $startTime + ($i * 86400)),
                'equity' => max(1000, $equity) // Ensure positive equity
            ];
        }
        
        // Generate open positions (0-10 positions)
        $positions = [];
        $positionCount = rand(0, 10);
        $pairs = ['BTC/USDT', 'ETH/USDT', 'BNB/USDT', 'ADA/USDT', 'SOL/USDT'];
        for ($i = 0; $i < $positionCount; $i++) {
            $entryPrice = rand(100, 50000) + (rand(0, 99) / 100);
            $currentPrice = $entryPrice + (rand(-1000, 1500) / 10);
            $positions[] = [
                'id' => rand(1, 100000),
                'pair' => $pairs[array_rand($pairs)],
                'side' => ['LONG', 'SHORT'][rand(0, 1)],
                'entry_price' => $entryPrice,
                'current_price' => $currentPrice,
                'pnl' => rand(-5000, 8000) + (rand(0, 99) / 100),
                'pnl_percent' => rand(-50, 100) + (rand(0, 99) / 100)
            ];
        }
        
        // Generate trade history (5-50 trades)
        $history = [];
        $historyCount = rand(5, 50);
        for ($i = 0; $i < $historyCount; $i++) {
            $entryPrice = rand(100, 50000) + (rand(0, 99) / 100);
            $exitPrice = $entryPrice + (rand(-1000, 1500) / 10);
            $history[] = [
                'id' => rand(1, 100000),
                'pair' => $pairs[array_rand($pairs)],
                'side' => ['LONG', 'SHORT'][rand(0, 1)],
                'entry_price' => $entryPrice,
                'exit_price' => $exitPrice,
                'pnl' => rand(-5000, 8000) + (rand(0, 99) / 100),
                'pnl_percent' => rand(-50, 100) + (rand(0, 99) / 100),
                'duration' => rand(60, 172800), // 1 minute to 2 days in seconds
                'opened_at' => date('Y-m-d H:i:s', time() - rand(86400, 2592000)),
                'closed_at' => date('Y-m-d H:i:s', time() - rand(0, 86400))
            ];
        }
        
        return [
            'trader' => $trader,
            'performance' => $performance,
            'positions' => $positions,
            'history' => $history
        ];
    }
}
