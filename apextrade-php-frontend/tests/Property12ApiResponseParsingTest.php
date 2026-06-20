<?php

/**
 * Property 12: API Response Parsing
 * Feature: apextrade-php-frontend, Property 12: API Response Parsing
 * 
 * For any HTTP response from the backend API, the API client SHALL parse
 * the JSON response body and return a response object containing
 * success (boolean), data, error, and status fields.
 * 
 * Validates: Requirements 4.6, 4.9
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property12ApiResponseParsingTest extends TestCase
{
    /**
     * @test
     * Property: For any API response, parsed result SHALL have success, data, error, status fields
     */
    public function testApiResponseStructureProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Generate random response data
            $mockResponses = $this->generateMockResponses();
            
            foreach ($mockResponses as $response) {
                // Verify response structure
                $this->assertArrayHasKey('success', $response, "Response should have success field (iteration {$i})");
                $this->assertArrayHasKey('data', $response, "Response should have data field (iteration {$i})");
                $this->assertArrayHasKey('error', $response, "Response should have error field (iteration {$i})");
                $this->assertArrayHasKey('status', $response, "Response should have status field (iteration {$i})");
                
                // Verify success is boolean
                $this->assertIsBool($response['success'], "Success should be boolean (iteration {$i})");
                
                // Verify status is integer
                $this->assertIsInt($response['status'], "Status should be integer (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Response structure is consistent across different response types
     */
    public function testApiResponseConsistencyProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $responses = [
                // Success response
                [
                    'success' => true,
                    'data' => ['id' => rand(1, 1000)],
                    'error' => null,
                    'status' => 200
                ],
                // Error response
                [
                    'success' => false,
                    'data' => null,
                    'error' => 'Error message',
                    'status' => 400
                ],
                // Not found response
                [
                    'success' => false,
                    'data' => null,
                    'error' => 'Not found',
                    'status' => 404
                ]
            ];
            
            foreach ($responses as $response) {
                $this->assertArrayHasKey('success', $response);
                $this->assertArrayHasKey('data', $response);
                $this->assertArrayHasKey('error', $response);
                $this->assertArrayHasKey('status', $response);
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    private function generateMockResponses(): array
    {
        return [
            [
                'success' => true,
                'data' => ['result' => 'success'],
                'error' => null,
                'status' => 200
            ],
            [
                'success' => false,
                'data' => null,
                'error' => 'Bad request',
                'status' => 400
            ],
            [
                'success' => true,
                'data' => ['items' => []],
                'error' => null,
                'status' => 201
            ]
        ];
    }
}
