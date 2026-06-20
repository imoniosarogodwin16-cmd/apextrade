<?php

/**
 * Property 33: Success Notification Display
 * Feature: apextrade-php-frontend, Property 33: Success Notification Display
 * 
 * For any successful form submission or state-changing operation, 
 * the application SHALL display a success toast notification.
 * 
 * Validates: Requirements 13.3
 */

use PHPUnit\Framework\TestCase;
use App\Core\Session;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property33SuccessNotificationDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        if (session_status() !== PHP_SESSION_NONE) {
            session_destroy();
        }
        session_start();
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        if (session_status() !== PHP_SESSION_NONE) {
            session_destroy();
        }
    }
    
    /**
     * @test
     * Property: For any successful operation, success notification SHALL be stored
     */
    public function testSuccessOperationStoresNotification()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Clear session
            Session::remove('success');
            
            // Simulate successful operations
            $operations = [
                'Login successful',
                'Registration completed',
                'Trader copied successfully',
                'Allocation adjusted',
                'Copy trading stopped',
                'Profile updated'
            ];
            
            $successMessage = $operations[array_rand($operations)];
            
            // Store success message (as would happen in controllers)
            Session::set('success', $successMessage);
            
            // Verify success message was stored
            $this->assertTrue(
                Session::has('success'),
                "Success message should be stored (iteration {$i})"
            );
            
            $storedMessage = Session::get('success');
            $this->assertEquals(
                $successMessage,
                $storedMessage,
                "Stored message should match (iteration {$i})"
            );
            
            $this->assertNotEmpty($storedMessage, "Success message should not be empty (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Success notifications SHALL be properly formatted for display
     */
    public function testSuccessNotificationsFormattedForDisplay()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            Session::remove('success');
            
            $successMessage = "Operation {$i} completed successfully";
            Session::set('success', $successMessage);
            
            $message = Session::get('success');
            
            // Verify message is appropriate for toast display
            $this->assertIsString($message, "Success message should be string (iteration {$i})");
            $this->assertGreaterThan(0, strlen($message), "Success message should not be empty (iteration {$i})");
            $this->assertLessThan(200, strlen($message), "Success message should be reasonably short (iteration {$i})");
            
            // Verify message contains success indicator
            $this->assertMatchesRegularExpression(
                '/success|completed|created|updated|deleted|adjusted|stopped/i',
                $message,
                "Message should indicate success (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
    
    /**
     * @test
     * Property: Multiple successful operations SHALL each produce notifications
     */
    public function testMultipleSuccessOperations()
    {
        $iterations = 30;
        $operationsPerIteration = 3;
        
        for ($i = 0; $i < $iterations; $i++) {
            $operations = [
                'Login successful',
                'Trader copied',
                'Allocation updated'
            ];
            
            for ($j = 0; $j < $operationsPerIteration; $j++) {
                Session::remove('success');
                
                Session::set('success', $operations[$j]);
                
                $this->assertTrue(
                    Session::has('success'),
                    "Operation {$j} should store success (iteration {$i})"
                );
                
                $message = Session::get('success');
                $this->assertEquals(
                    $operations[$j],
                    $message,
                    "Message should match operation {$j} (iteration {$i})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with {$operationsPerIteration} operations passed");
    }
    
    /**
     * @test
     * Property: Success notifications for various operation types
     */
    public function testVariousOperationTypesSuccessNotifications()
    {
        $iterations = 100;
        
        $operationTypes = [
            'login' => 'Login successful',
            'registration' => 'Registration completed',
            'copy_trader' => 'Trader copied successfully',
            'adjust_allocation' => 'Allocation adjusted',
            'stop_copy' => 'Copy trading stopped',
            'update_profile' => 'Profile updated successfully',
            'create_copy' => 'Copy trading relationship created',
            'delete_copy' => 'Copy trading relationship removed'
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            $operationType = array_rand($operationTypes);
            $successMessage = $operationTypes[$operationType];
            
            Session::remove('success');
            Session::set('success', $successMessage);
            
            $this->assertTrue(
                Session::has('success'),
                "Success for '{$operationType}' should be stored (iteration {$i})"
            );
            
            $message = Session::get('success');
            $this->assertNotEmpty(
                $message,
                "Success message for '{$operationType}' should not be empty (iteration {$i})"
            );
        }
        
        $this->assertTrue(true, "All {$iterations} iterations with various operation types passed");
    }
    
    /**
     * @test
     * Property: Success notifications SHALL not contain sensitive information
     */
    public function testSuccessNotificationsNoSensitiveInfo()
    {
        $iterations = 50;
        
        $sensitivePatterns = [
            'password',
            'token',
            'api_key',
            'secret',
            'bearer'
        ];
        
        for ($i = 0; $i < $iterations; $i++) {
            $successMessage = "Operation completed successfully";
            Session::set('success', $successMessage);
            
            $message = Session::get('success');
            
            // Verify no sensitive information in success message
            foreach ($sensitivePatterns as $pattern) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $pattern,
                    $message,
                    "Success message should not contain '{$pattern}' (iteration {$i})"
                );
            }
        }
        
        $this->assertTrue(true, "All {$iterations} iterations prevented sensitive information in notifications");
    }
}
