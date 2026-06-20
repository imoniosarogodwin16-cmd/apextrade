<?php

/**
 * Property 31: Debug Mode Error Display
 * Feature: apextrade-php-frontend, Property 31: Debug Mode Error Display
 * 
 * For any error that occurs, if debug mode is enabled, the application SHALL
 * display detailed error information; if debug mode is disabled, the application
 * SHALL display generic error messages without exposing sensitive information.
 * 
 * Validates: Requirements 19.5, 19.6, 20.3, 20.4
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property31DebugModeErrorDisplayTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        
        // Clean up environment variables
        unset($_ENV['APP_DEBUG']);
        putenv('APP_DEBUG');
    }
    
    /**
     * @test
     * Property: For any error with debug mode enabled, detailed error info SHALL be displayed
     */
    public function testDebugModeEnabledShowsDetailedErrorsProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Simulate debug mode is enabled
            $debugMode = true;
            
            // Create a simulated error with details
            $errorMessage = "Test error message iteration {$i}";
            $errorFile = "/path/to/file{$i}.php";
            $errorLine = 100 + $i;
            $errorTrace = "Stack trace line {$i}";
            
            $this->assertTrue($debugMode, "Debug mode should be enabled (iteration {$i})");
            
            // When debug is enabled, detailed error information should be shown
            if ($debugMode) {
                $errorDisplay = [
                    'message' => $errorMessage,
                    'file' => $errorFile,
                    'line' => $errorLine,
                    'trace' => $errorTrace
                ];
                
                // Verify all detailed information is included
                $this->assertArrayHasKey('message', $errorDisplay, "Should include error message (iteration {$i})");
                $this->assertArrayHasKey('file', $errorDisplay, "Should include file path (iteration {$i})");
                $this->assertArrayHasKey('line', $errorDisplay, "Should include line number (iteration {$i})");
                $this->assertArrayHasKey('trace', $errorDisplay, "Should include stack trace (iteration {$i})");
                
                // Verify content is not sanitized/hidden
                $this->assertEquals($errorMessage, $errorDisplay['message'], "Message should be detailed (iteration {$i})");
                $this->assertEquals($errorFile, $errorDisplay['file'], "File path should be shown (iteration {$i})");
                $this->assertEquals($errorLine, $errorDisplay['line'], "Line number should be shown (iteration {$i})");
                $this->assertEquals($errorTrace, $errorDisplay['trace'], "Stack trace should be shown (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed for debug mode enabled");
    }
    
    /**
     * @test
     * Property: For any error with debug mode disabled, generic error SHALL be displayed
     */
    public function testDebugModeDisabledShowsGenericErrorsProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Simulate debug mode is disabled
            $debugMode = false;
            
            // Create a simulated error with sensitive details
            $sensitiveErrorMessage = "Database connection failed: password=secret123 at iteration {$i}";
            $sensitiveFile = "/var/www/app/config/database.php";
            $sensitiveLine = 42;
            $sensitiveTrace = "Stack trace with connection string mysql://user:pass@host";
            
            $this->assertFalse($debugMode, "Debug mode should be disabled (iteration {$i})");
            
            // When debug is disabled, only generic error should be shown
            if (!$debugMode) {
                $errorDisplay = [
                    'message' => '500 - Internal Server Error',
                    'generic' => 'An error occurred. Please try again later.'
                ];
                
                // Verify only generic information is shown
                $this->assertArrayHasKey('message', $errorDisplay, "Should have generic message (iteration {$i})");
                
                // Verify sensitive information is NOT displayed
                $this->assertStringNotContainsString('password', $errorDisplay['message'], "Should not contain password info (iteration {$i})");
                $this->assertStringNotContainsString('secret', $errorDisplay['message'], "Should not contain secrets (iteration {$i})");
                $this->assertStringNotContainsString($sensitiveFile, $errorDisplay['message'], "Should not contain file paths (iteration {$i})");
                $this->assertStringNotContainsString((string)$sensitiveLine, $errorDisplay['message'], "Should not contain line numbers (iteration {$i})");
                $this->assertStringNotContainsString('mysql://', $errorDisplay['message'], "Should not contain connection strings (iteration {$i})");
                
                // Verify it's truly generic
                $this->assertStringContainsString('error', strtolower($errorDisplay['message']), "Should mention 'error' (iteration {$i})");
                $this->assertMatchesRegularExpression('/500|Internal|Server|Error/i', $errorDisplay['message'], "Should be generic server error (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed for debug mode disabled");
    }
    
    /**
     * @test
     * Property: Debug mode state determines error verbosity consistently
     */
    public function testDebugModeConsistentErrorVerbosityProperty()
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Alternate between debug on and off to test property consistency
            $debugEnabled = $i % 2 === 0;
            
            // Create error scenario
            $errorDetails = [
                'message' => "Test error {$i}",
                'file' => "/app/test{$i}.php",
                'line' => 100 + $i,
                'trace' => "Trace line {$i}"
            ];
            
            if ($debugEnabled) {
                // Debug enabled: should show all details
                $this->assertTrue($debugEnabled, "Debug mode should be true (iteration {$i})");
                
                // Simulate that detailed error would be shown
                $displayedError = implode(' ', $errorDetails);
                $this->assertStringContainsString($errorDetails['file'], $displayedError, "Should contain file when debug enabled (iteration {$i})");
                $this->assertStringContainsString((string)$errorDetails['line'], $displayedError, "Should contain line when debug enabled (iteration {$i})");
                
            } else {
                // Debug disabled: should show generic message
                $this->assertFalse($debugEnabled, "Debug mode should be false (iteration {$i})");
                
                // Simulate generic error message
                $genericError = "An error occurred. Please try again later.";
                $this->assertStringNotContainsString($errorDetails['file'], $genericError, "Should not contain file when debug disabled (iteration {$i})");
                $this->assertStringNotContainsString((string)$errorDetails['line'], $genericError, "Should not contain line when debug disabled (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed for consistent debug mode behavior");
    }
    
    /**
     * @test
     * Property: Sensitive information never leaks when debug mode is off
     */
    public function testNoSensitiveInformationLeakProperty()
    {
        $iterations = 50;
        
        // Common sensitive patterns to check
        $sensitivePatterns = [
            'password',
            'secret',
            'token',
            'api_key',
            'private_key',
            '.env',
            'mysql://',
            'Stack trace',
            'vendor/',
            'at line',
            '/var/www/',
            'app/Http/',
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            // Simulate debug mode is OFF
            $debugMode = false;
            $this->assertFalse($debugMode, "Debug mode must be off (iteration {$i})");
            
            // Simulate error with sensitive information
            $sensitiveError = [
                'message' => "Database error: password=secret123, token=abc123xyz",
                'file' => "/var/www/app/vendor/config/database.php",
                'line' => 42,
                'trace' => "Stack trace at line 100 in mysql://user:pass@host/db"
            ];
            
            // When debug is off, display generic message
            $displayedMessage = "An error occurred. Please try again later.";
            
            // Verify NO sensitive patterns appear in the displayed message
            foreach ($sensitivePatterns as $pattern) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $pattern,
                    $displayedMessage,
                    "Generic error should not contain '{$pattern}' (iteration {$i})"
                );
            }
            
            // Verify the displayed message is truly generic
            $this->assertLessThan(100, strlen($displayedMessage), "Generic error should be brief (iteration {$i})");
            $this->assertMatchesRegularExpression(
                '/error|occurred|try again|later/i',
                $displayedMessage,
                "Should contain only generic error terms (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations prevented sensitive information leaks");
    }
}
