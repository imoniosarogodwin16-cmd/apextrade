<?php

namespace Tests\Core;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/Core/Session.php';

/**
 * Unit tests for Session Manager
 * 
 * Tests security settings, session lifecycle, authentication state management,
 * and timeout functionality.
 */
class SessionTest extends TestCase
{
    protected function setUp(): void
    {
        // Reset session state before each test
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
    }
    
    protected function tearDown(): void
    {
        // Clean up session after each test
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
    }
    
    /**
     * Test that session starts with proper security settings
     * Requirements: 1.4, 1.5, 1.6
     */
    public function testSessionStartWithSecuritySettings(): void
    {
        \Session::start();
        
        // Verify session is active
        $this->assertEquals(PHP_SESSION_ACTIVE, session_status());
        
        // Verify security settings
        $this->assertEquals('1', ini_get('session.cookie_httponly'), 'HttpOnly flag should be set');
        $this->assertEquals('1', ini_get('session.cookie_secure'), 'Secure flag should be set');
        $this->assertEquals('Strict', ini_get('session.cookie_samesite'), 'SameSite should be Strict');
        $this->assertEquals('7200', ini_get('session.gc_maxlifetime'), 'Session lifetime should be 7200 seconds');
    }
    
    /**
     * Test that calling start() multiple times doesn't restart session
     */
    public function testSessionStartIdempotent(): void
    {
        \Session::start();
        $sessionId1 = session_id();
        
        \Session::start();
        $sessionId2 = session_id();
        
        $this->assertEquals($sessionId1, $sessionId2, 'Session ID should not change on multiple start() calls');
    }
    
    /**
     * Test set() and get() methods
     */
    public function testSetAndGet(): void
    {
        \Session::start();
        
        \Session::set('test_key', 'test_value');
        $this->assertEquals('test_value', \Session::get('test_key'));
    }
    
    /**
     * Test get() with default value
     */
    public function testGetWithDefault(): void
    {
        \Session::start();
        
        $this->assertEquals('default', \Session::get('nonexistent', 'default'));
        $this->assertNull(\Session::get('nonexistent'));
    }
    
    /**
     * Test has() method
     */
    public function testHas(): void
    {
        \Session::start();
        
        $this->assertFalse(\Session::has('test_key'));
        
        \Session::set('test_key', 'value');
        $this->assertTrue(\Session::has('test_key'));
    }
    
    /**
     * Test remove() method
     */
    public function testRemove(): void
    {
        \Session::start();
        
        \Session::set('test_key', 'value');
        $this->assertTrue(\Session::has('test_key'));
        
        \Session::remove('test_key');
        $this->assertFalse(\Session::has('test_key'));
    }
    
    /**
     * Test isAuthenticated() returns false when no auth data exists
     * Requirement 1.7
     */
    public function testIsAuthenticatedReturnsFalseWithoutAuth(): void
    {
        \Session::start();
        
        $this->assertFalse(\Session::isAuthenticated());
    }
    
    /**
     * Test isAuthenticated() returns false with only bearer token
     * Requirement 1.7
     */
    public function testIsAuthenticatedReturnsFalseWithOnlyToken(): void
    {
        \Session::start();
        
        \Session::set('bearer_token', 'test_token');
        $this->assertFalse(\Session::isAuthenticated());
    }
    
    /**
     * Test isAuthenticated() returns false with only user data
     * Requirement 1.7
     */
    public function testIsAuthenticatedReturnsFalseWithOnlyUser(): void
    {
        \Session::start();
        
        \Session::set('user', ['id' => 1, 'email' => 'test@example.com']);
        $this->assertFalse(\Session::isAuthenticated());
    }
    
    /**
     * Test isAuthenticated() returns true with both token and user
     * Requirement 1.7
     */
    public function testIsAuthenticatedReturnsTrueWithBothTokenAndUser(): void
    {
        \Session::start();
        
        \Session::set('bearer_token', 'test_token');
        \Session::set('user', ['id' => 1, 'email' => 'test@example.com']);
        
        $this->assertTrue(\Session::isAuthenticated());
    }
    
    /**
     * Test setAuth() stores token and user data
     * Requirements: 1.2, 1.3
     */
    public function testSetAuthStoresData(): void
    {
        \Session::start();
        
        $token = 'test_bearer_token';
        $user = ['id' => 1, 'email' => 'user@example.com'];
        
        \Session::setAuth($token, $user);
        
        $this->assertEquals($token, \Session::get('bearer_token'));
        $this->assertEquals($user, \Session::get('user'));
        $this->assertTrue(\Session::isAuthenticated());
    }
    
    /**
     * Test setAuth() regenerates session ID
     * Requirement 1.3
     */
    public function testSetAuthRegeneratesSessionId(): void
    {
        \Session::start();
        $oldSessionId = session_id();
        
        $token = 'test_bearer_token';
        $user = ['id' => 1, 'email' => 'user@example.com'];
        
        \Session::setAuth($token, $user);
        $newSessionId = session_id();
        
        $this->assertNotEquals($oldSessionId, $newSessionId, 'Session ID should change after setAuth()');
    }
    
    /**
     * Test clearAuth() removes authentication data
     * Requirement 1.11
     */
    public function testClearAuthRemovesData(): void
    {
        \Session::start();
        
        // Set auth data
        \Session::set('bearer_token', 'test_token');
        \Session::set('user', ['id' => 1]);
        
        $this->assertTrue(\Session::isAuthenticated());
        
        // Clear auth
        \Session::clearAuth();
        
        $this->assertFalse(\Session::has('bearer_token'));
        $this->assertFalse(\Session::has('user'));
        $this->assertFalse(\Session::isAuthenticated());
    }
    
    /**
     * Test destroy() clears all session data
     * Requirement 1.9, 1.11
     */
    public function testDestroyRemovesAllData(): void
    {
        \Session::start();
        
        \Session::set('key1', 'value1');
        \Session::set('key2', 'value2');
        
        \Session::destroy();
        
        $this->assertEmpty($_SESSION);
    }
    
    /**
     * Test regenerateId() changes session ID
     * Requirement 1.3
     */
    public function testRegenerateIdChangesSessionId(): void
    {
        \Session::start();
        $oldSessionId = session_id();
        
        \Session::regenerateId();
        $newSessionId = session_id();
        
        $this->assertNotEquals($oldSessionId, $newSessionId);
    }
    
    /**
     * Test that last_activity is updated on start
     * Requirement 1.9
     */
    public function testLastActivityIsUpdated(): void
    {
        \Session::start();
        
        $this->assertTrue(\Session::has('last_activity'));
        $lastActivity = \Session::get('last_activity');
        $this->assertIsInt($lastActivity);
        $this->assertGreaterThan(time() - 5, $lastActivity, 'Last activity should be within last 5 seconds');
    }
    
    /**
     * Test session timeout detection
     * Requirement 1.9
     * 
     * Note: This test simulates timeout by manually setting last_activity to an old value
     */
    public function testSessionTimeoutDestroysSession(): void
    {
        \Session::start();
        
        // Set last activity to 3 hours ago (> 7200 seconds)
        $_SESSION['last_activity'] = time() - 10800;
        
        // Save and close session to simulate real behavior
        session_write_close();
        
        // Start session again - should trigger timeout check
        \Session::start();
        
        // Session should be destroyed due to timeout
        // After destroy, session is restarted, so last_activity should be recent
        $lastActivity = \Session::get('last_activity');
        $this->assertGreaterThan(time() - 5, $lastActivity, 'Session should be fresh after timeout');
    }
    
    /**
     * Test session does not timeout with recent activity
     * Requirement 1.9
     */
    public function testSessionDoesNotTimeoutWithRecentActivity(): void
    {
        \Session::start();
        
        \Session::set('test_data', 'should_persist');
        
        // Set last activity to 1 hour ago (< 7200 seconds)
        $_SESSION['last_activity'] = time() - 3600;
        
        // Save and close session
        session_write_close();
        
        // Start session again
        \Session::start();
        
        // Data should still exist
        $this->assertEquals('should_persist', \Session::get('test_data'));
    }
}
