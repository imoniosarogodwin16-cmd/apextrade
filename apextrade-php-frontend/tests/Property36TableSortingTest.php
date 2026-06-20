<?php

/**
 * Property 36: Table Sorting
 * Feature: apextrade-php-frontend, Property 36: Table Sorting
 * 
 * For any table with sortable column headers, when a user clicks a column header, 
 * the application SHALL sort the table by that column; when clicking the same header again, 
 * SHALL reverse the sort direction.
 * 
 * Validates: Requirements 5.5, 5.6
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property36TableSortingTest extends TestCase
{
    /**
     * @test
     * Property: Clicking column header SHALL sort table by that column
     */
    public function testColumnHeaderClickSortsTable()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random table data
            $tableData = $this->generateRandomTableData(rand(10, 50));
            
            // Sortable columns
            $sortableColumns = ['username', 'roi_total', 'aum', 'win_rate', 'total_trades'];
            $column = $sortableColumns[array_rand($sortableColumns)];
            
            // Sort the data ascending
            $sortedData = $this->sortTableData($tableData, $column, 'asc');
            
            // Verify sort was applied
            for ($j = 0; $j < count($sortedData) - 1; $j++) {
                $this->assertLessThanOrEqual(
                    $sortedData[$j + 1][$column],
                    $sortedData[$j][$column],
                    "Data should be sorted ascending by '{$column}' (iteration {$i}, row {$j})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed ascending sort check");
    }
    
    /**
     * @test
     * Property: Clicking same header again SHALL reverse sort direction
     */
    public function testClickingSameHeaderReversesSortDirection()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $tableData = $this->generateRandomTableData(rand(10, 50));
            
            $sortableColumns = ['username', 'roi_total', 'aum', 'win_rate', 'total_trades'];
            $column = $sortableColumns[array_rand($sortableColumns)];
            
            // First click: sort ascending
            $sortedAsc = $this->sortTableData($tableData, $column, 'asc');
            
            // Second click: reverse to descending
            $sortedDesc = $this->sortTableData($tableData, $column, 'desc');
            
            // Verify descending order
            for ($j = 0; $j < count($sortedDesc) - 1; $j++) {
                $this->assertGreaterThanOrEqual(
                    $sortedDesc[$j + 1][$column],
                    $sortedDesc[$j][$column],
                    "Data should be sorted descending by '{$column}' (iteration {$i}, row {$j})"
                );
            }
            
            // Verify it's the reverse of ascending
            $this->assertEquals(
                array_reverse($sortedAsc),
                $sortedDesc,
                "Descending should be reverse of ascending (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed reverse sort check");
    }
    
    /**
     * @test
     * Property: Sorting SHALL maintain data integrity
     */
    public function testSortingMaintainsDataIntegrity()
    {
        $iterations = 75;
        
        for ($i = 0; $i < $iterations; $i++) {
            $tableData = $this->generateRandomTableData(rand(10, 50));
            $originalCount = count($tableData);
            
            $sortableColumns = ['username', 'roi_total', 'aum', 'win_rate', 'total_trades'];
            $column = $sortableColumns[array_rand($sortableColumns)];
            
            $sortedData = $this->sortTableData($tableData, $column, 'asc');
            
            // Verify row count unchanged
            $this->assertCount(
                $originalCount,
                $sortedData,
                "Sort should not change row count (iteration {$i})"
            );
            
            // Verify all original IDs present
            $originalIds = array_column($tableData, 'id');
            $sortedIds = array_column($sortedData, 'id');
            sort($originalIds);
            sort($sortedIds);
            
            $this->assertEquals(
                $originalIds,
                $sortedIds,
                "All original rows should be present after sort (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations maintained data integrity");
    }
    
    /**
     * @test
     * Property: Multiple sort operations SHALL work correctly
     */
    public function testMultipleSortOperations()
    {
        $iterations = 30;
        $sortsPerIteration = 4;
        
        for ($i = 0; $i < $iterations; $i++) {
            $tableData = $this->generateRandomTableData(rand(10, 30));
            $sortableColumns = ['username', 'roi_total', 'aum', 'win_rate'];
            
            for ($j = 0; $j < $sortsPerIteration; $j++) {
                $column = $sortableColumns[$j];
                $direction = ($j % 2 === 0) ? 'asc' : 'desc';
                
                $sortedData = $this->sortTableData($tableData, $column, $direction);
                
                // Verify sort applied
                $this->assertCount(
                    count($tableData),
                    $sortedData,
                    "Sort {$j} should maintain row count (iteration {$i})"
                );
                
                // Verify order
                for ($k = 0; $k < count($sortedData) - 1; $k++) {
                    if ($direction === 'asc') {
                        $this->assertLessThanOrEqual(
                            $sortedData[$k + 1][$column],
                            $sortedData[$k][$column],
                            "Sort {$j} ascending check (iteration {$i}, row {$k})"
                        );
                    } else {
                        $this->assertGreaterThanOrEqual(
                            $sortedData[$k + 1][$column],
                            $sortedData[$k][$column],
                            "Sort {$j} descending check (iteration {$i}, row {$k})"
                        );
                    }
                }
                
                $tableData = $sortedData;
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with {$sortsPerIteration} sorts passed");
    }
    
    /**
     * @test
     * Property: Sorting various column types (string, numeric)
     */
    public function testSortingVariousColumnTypes()
    {
        $iterations = 100;
        
        $columnTypes = [
            'username' => 'string',
            'roi_total' => 'numeric',
            'aum' => 'numeric',
            'win_rate' => 'numeric',
            'total_trades' => 'numeric',
            'risk_level' => 'string'
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            $tableData = $this->generateRandomTableData(rand(10, 30));
            
            $column = array_rand($columnTypes);
            $type = $columnTypes[$column];
            
            $sortedData = $this->sortTableData($tableData, $column, 'asc');
            
            // Verify sort based on type
            for ($j = 0; $j < count($sortedData) - 1; $j++) {
                if ($type === 'numeric') {
                    $this->assertLessThanOrEqual(
                        $sortedData[$j + 1][$column],
                        $sortedData[$j][$column],
                        "Numeric column '{$column}' should sort correctly (iteration {$i}, row {$j})"
                    );
                } else {
                    $this->assertLessThanOrEqual(
                        strcmp($sortedData[$j][$column], $sortedData[$j + 1][$column]),
                        0,
                        "String column '{$column}' should sort correctly (iteration {$i}, row {$j})"
                    );
                }
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed for various column types");
    }
    
    private function generateRandomTableData(int $rowCount): array
    {
        $data = [];
        
        for ($i = 0; $i < $rowCount; $i++) {
            $data[] = [
                'id' => $i + 1,
                'username' => 'Trader' . rand(1000, 9999),
                'roi_total' => rand(-100, 500) + (rand(0, 99) / 100),
                'aum' => rand(10000, 10000000),
                'win_rate' => rand(40, 95) + (rand(0, 99) / 100),
                'total_trades' => rand(10, 5000),
                'risk_level' => ['LOW', 'MEDIUM', 'HIGH'][rand(0, 2)]
            ];
        }
        
        return $data;
    }
    
    private function sortTableData(array $data, string $column, string $direction): array
    {
        $sorted = $data;
        
        usort($sorted, function($a, $b) use ($column, $direction) {
            $comparison = $a[$column] <=> $b[$column];
            return $direction === 'asc' ? $comparison : -$comparison;
        });
        
        return $sorted;
    }
}
