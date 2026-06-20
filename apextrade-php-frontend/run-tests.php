<?php

/**
 * Simple test runner for Session Manager
 * This is a basic test runner since PHPUnit dependencies are not installed
 */

// Start output buffering to prevent header issues
ob_start();

// Include the Session class
require_once __DIR__ . '/src/Core/Session.php';

$output = "Running Session Manager Tests\n";
$output .= "==============================\n\n";

$passed = 0;
$failed = 0;

function testSessionSecuritySettings() {
    global $passed, $failed, $output;
    
    echo "Test: Session starts with security settings... ";
    
    // Clean session
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    
    $httpOnly = ini_get('session.cookie_httponly') === '1';
    $secure = ini_get('session.cookie_secure') === '1';
    $sameSite = ini_get('session.cookie_samesite') === 'Strict';
    $lifetime = ini_get('session.gc_maxlifetime') === '7200';
    
    if ($httpOnly && $secure && $sameSite && $lifetime && session_status() === PHP_SESSION_ACTIVE) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        echo "  HttpOnly: " . ($httpOnly ? 'OK' : 'FAIL') . "\n";
        echo "  Secure: " . ($secure ? 'OK' : 'FAIL') . "\n";
        echo "  SameSite: " . ($sameSite ? 'OK' : 'FAIL') . "\n";
        echo "  Lifetime: " . ($lifetime ? 'OK' : 'FAIL') . "\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testSetAndGet() {
    global $passed, $failed;
    
    echo "Test: Set and get session values... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    Session::set('test_key', 'test_value');
    
    if (Session::get('test_key') === 'test_value') {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testHas() {
    global $passed, $failed;
    
    echo "Test: Has method checks key existence... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    
    $before = !Session::has('test_key');
    Session::set('test_key', 'value');
    $after = Session::has('test_key');
    
    if ($before && $after) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testRemove() {
    global $passed, $failed;
    
    echo "Test: Remove deletes session value... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    Session::set('test_key', 'value');
    $before = Session::has('test_key');
    
    Session::remove('test_key');
    $after = !Session::has('test_key');
    
    if ($before && $after) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testIsAuthenticatedWithoutData() {
    global $passed, $failed;
    
    echo "Test: isAuthenticated returns false without data... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    
    if (!Session::isAuthenticated()) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testIsAuthenticatedWithBothTokenAndUser() {
    global $passed, $failed;
    
    echo "Test: isAuthenticated returns true with token and user... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    Session::set('bearer_token', 'test_token');
    Session::set('user', ['id' => 1, 'email' => 'test@example.com']);
    
    if (Session::isAuthenticated()) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testSetAuthStoresData() {
    global $passed, $failed;
    
    echo "Test: setAuth stores bearer token and user data... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    
    $token = 'test_bearer_token';
    $user = ['id' => 1, 'email' => 'user@example.com'];
    
    Session::setAuth($token, $user);
    
    $tokenMatch = Session::get('bearer_token') === $token;
    $userMatch = Session::get('user') === $user;
    $isAuth = Session::isAuthenticated();
    
    if ($tokenMatch && $userMatch && $isAuth) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        echo "  Token match: " . ($tokenMatch ? 'OK' : 'FAIL') . "\n";
        echo "  User match: " . ($userMatch ? 'OK' : 'FAIL') . "\n";
        echo "  Is authenticated: " . ($isAuth ? 'OK' : 'FAIL') . "\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testSetAuthRegeneratesSessionId() {
    global $passed, $failed;
    
    echo "Test: setAuth regenerates session ID... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    $oldSessionId = session_id();
    
    Session::setAuth('token', ['id' => 1]);
    $newSessionId = session_id();
    
    if ($oldSessionId !== $newSessionId) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL (Session IDs are the same)\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testClearAuthRemovesData() {
    global $passed, $failed;
    
    echo "Test: clearAuth removes authentication data... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    Session::set('bearer_token', 'test_token');
    Session::set('user', ['id' => 1]);
    
    $beforeAuth = Session::isAuthenticated();
    Session::clearAuth();
    $afterAuth = !Session::isAuthenticated();
    $tokenRemoved = !Session::has('bearer_token');
    $userRemoved = !Session::has('user');
    
    if ($beforeAuth && $afterAuth && $tokenRemoved && $userRemoved) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

function testLastActivityUpdated() {
    global $passed, $failed;
    
    echo "Test: last_activity is updated on start... ";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    
    Session::start();
    
    $hasLastActivity = Session::has('last_activity');
    $lastActivity = Session::get('last_activity');
    $isRecent = is_int($lastActivity) && $lastActivity > (time() - 5);
    
    if ($hasLastActivity && $isRecent) {
        echo "✓ PASS\n";
        $passed++;
    } else {
        echo "✗ FAIL\n";
        $failed++;
    }
    
    session_write_close();
    $_SESSION = [];
}

// Run all tests
testSessionSecuritySettings();
testSetAndGet();
testHas();
testRemove();
testIsAuthenticatedWithoutData();
testIsAuthenticatedWithBothTokenAndUser();
testSetAuthStoresData();
testSetAuthRegeneratesSessionId();
testClearAuthRemovesData();
testLastActivityUpdated();

// Summary
echo "\n==============================\n";
echo "Test Results:\n";
echo "  Passed: $passed\n";
echo "  Failed: $failed\n";
echo "  Total:  " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\n✓ All tests passed!\n";
    exit(0);
} else {
    echo "\n✗ Some tests failed.\n";
    exit(1);
}
