<?php

/**
 * Session Manager Test
 * Tests the Session class functionality
 */

// Must start session handling BEFORE any output
require_once __DIR__ . '/src/Core/Session.php';

// Initialize test results
$tests = [];
$passed = 0;
$failed = 0;

// Test 1: Session security settings
try {
    Session::start();
    
    $httpOnly = ini_get('session.cookie_httponly') === '1';
    $secure = ini_get('session.cookie_secure') === '1';
    $sameSite = ini_get('session.cookie_samesite') === 'Strict';
    $lifetime = ini_get('session.gc_maxlifetime') === '7200';
    $sessionActive = session_status() === PHP_SESSION_ACTIVE;
    
    if ($httpOnly && $secure && $sameSite && $lifetime && $sessionActive) {
        $tests[] = ['name' => 'Session security settings', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Session security settings', 'result' => 'FAIL', 'details' => 
            "HttpOnly: " . ($httpOnly ? 'OK' : 'FAIL') . ", " .
            "Secure: " . ($secure ? 'OK' : 'FAIL') . ", " .
            "SameSite: " . ($sameSite ? 'OK' : 'FAIL') . ", " .
            "Lifetime: " . ($lifetime ? 'OK' : 'FAIL') . ", " .
            "Active: " . ($sessionActive ? 'OK' : 'FAIL')
        ];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Session security settings', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 2: Set and get
try {
    Session::set('test_key', 'test_value');
    $value = Session::get('test_key');
    
    if ($value === 'test_value') {
        $tests[] = ['name' => 'Set and get', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Set and get', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Set and get', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 3: Get with default
try {
    $value = Session::get('nonexistent', 'default_value');
    
    if ($value === 'default_value') {
        $tests[] = ['name' => 'Get with default', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Get with default', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Get with default', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 4: Has
try {
    $before = Session::has('new_key');
    Session::set('new_key', 'value');
    $after = Session::has('new_key');
    
    if (!$before && $after) {
        $tests[] = ['name' => 'Has method', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Has method', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Has method', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 5: Remove
try {
    Session::set('remove_key', 'value');
    $before = Session::has('remove_key');
    Session::remove('remove_key');
    $after = Session::has('remove_key');
    
    if ($before && !$after) {
        $tests[] = ['name' => 'Remove method', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Remove method', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Remove method', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 6: isAuthenticated without data
try {
    // Clear any auth data
    Session::remove('bearer_token');
    Session::remove('user');
    
    $result = Session::isAuthenticated();
    
    if ($result === false) {
        $tests[] = ['name' => 'isAuthenticated without data', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'isAuthenticated without data', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'isAuthenticated without data', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 7: isAuthenticated with only token
try {
    Session::set('bearer_token', 'token');
    Session::remove('user');
    
    $result = Session::isAuthenticated();
    
    if ($result === false) {
        $tests[] = ['name' => 'isAuthenticated with only token', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'isAuthenticated with only token', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'isAuthenticated with only token', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 8: isAuthenticated with both token and user
try {
    Session::set('bearer_token', 'token');
    Session::set('user', ['id' => 1, 'email' => 'test@example.com']);
    
    $result = Session::isAuthenticated();
    
    if ($result === true) {
        $tests[] = ['name' => 'isAuthenticated with token and user', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'isAuthenticated with token and user', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'isAuthenticated with token and user', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 9: setAuth stores data
try {
    Session::clearAuth();  // Clear first
    
    $token = 'test_token_123';
    $user = ['id' => 1, 'email' => 'user@example.com'];
    
    Session::setAuth($token, $user);
    
    $tokenMatch = Session::get('bearer_token') === $token;
    $userMatch = Session::get('user') === $user;
    $isAuth = Session::isAuthenticated();
    
    if ($tokenMatch && $userMatch && $isAuth) {
        $tests[] = ['name' => 'setAuth stores data', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'setAuth stores data', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'setAuth stores data', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 10: clearAuth removes data
try {
    Session::set('bearer_token', 'token');
    Session::set('user', ['id' => 1]);
    
    $before = Session::isAuthenticated();
    Session::clearAuth();
    $after = Session::isAuthenticated();
    
    $tokenRemoved = !Session::has('bearer_token');
    $userRemoved = !Session::has('user');
    
    if ($before && !$after && $tokenRemoved && $userRemoved) {
        $tests[] = ['name' => 'clearAuth removes data', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'clearAuth removes data', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'clearAuth removes data', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Test 11: last_activity tracking
try {
    $hasLastActivity = Session::has('last_activity');
    $lastActivity = Session::get('last_activity');
    $isRecent = is_int($lastActivity) && $lastActivity > (time() - 10);
    
    if ($hasLastActivity && $isRecent) {
        $tests[] = ['name' => 'last_activity tracking', 'result' => 'PASS'];
        $passed++;
    } else {
        $tests[] = ['name' => 'last_activity tracking', 'result' => 'FAIL'];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'last_activity tracking', 'result' => 'ERROR', 'details' => $e->getMessage()];
    $failed++;
}

// Now output results
echo "Running Session Manager Tests\n";
echo "==============================\n\n";

foreach ($tests as $test) {
    $symbol = $test['result'] === 'PASS' ? '✓' : '✗';
    echo "Test: {$test['name']}... {$symbol} {$test['result']}\n";
    if (isset($test['details'])) {
        echo "  Details: {$test['details']}\n";
    }
}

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
