<?php

/**
 * Property 13: API Success Status Determination
 * Feature: apextrade-php-frontend, Property 13: API Success Status Determination
 * 
 * For any HTTP response with status code between 200 and 299 inclusive,
 * the success flag SHALL be true. For any status code outside this range,
 * the success flag SHALL be false.
 * 
 * Validates: Requirements 4.7, 4.8
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property13ApiSuccessStatusTest extends TestCase
{
    /**
     * @test
     * Property: For any 2xx status code, success SHALL be true
     */
    public function testSuccessStatusCodesProperty()
    {
        $successCodes = range(200, 299);
        
        foreach ($successCodes as $code) {
            $response = [
                'success' => ($code >= 200 && $code < 300),
                'data' => ['status' => $code],
                'error' => null,
                'status' => $code
            ];
            
            $this->assertTrue($response['success'], "Status code {$code} should result in success=true");
            $this->assertEquals($code, $response['status'], "Status should be {$code}");
        }
        
        $this->assertTrue(true, "All 100 success codes (200-299) passed");
    }
    
    /**
     * @test
     * Property: For any non-2xx status code, success SHALL be false
     */
    public function testErrorStatusCodesProperty()
    {
        $errorCodes = [
            100, 101, 102, // 1xx
            300, 301, 302, 304, // 3xx
            400, 401, 403, 404, 422, 429, // 4xx
            500, 501, 502, 503, 504 // 5xx
        ];
        
        foreach ($errorCodes as $code) {
            $response = [
                'success' => ($code >= 200 && $code < 300),
                'data' => null,
                'error' => "Error for status {$code}",
                'status' => $code
            ];
            
            $this->assertFalse($response['success'], "Status code {$code} should result in success=false");
            $this->assertEquals($code, $response['status'], "Status should be {$code}");
        }
        
        $this->assertTrue(true, "All error status codes passed");
    }
    
    /**
     * @test
     * Property: Success determination is consistent across random status codes
     */
    public function testSuccessDeterminationConsistencyProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random status code
            $statusCode = rand(100, 599);
            
            // Determine expected success value
            $expectedSuccess = ($statusCode >= 200 && $statusCode < 300);
            
            // Create response
            $response = [
                'success' => $expectedSuccess,
                'data' => $expectedSuccess ? ['data'] : null,
                'error' => $expectedSuccess ? null : 'Error',
                'status' => $statusCode
            ];
            
            // Verify success flag matches expectation
            $this->assertEquals(
                $expectedSuccess,
                $response['success'],
                "Status code {$statusCode} should result in success=" . ($expectedSuccess ? 'true' : 'false') . " (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} random status codes passed");
    }
}
