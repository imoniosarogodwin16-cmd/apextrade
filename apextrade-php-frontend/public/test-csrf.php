<?php
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (preg_match('/^"(.*)"$/', $value, $matches)) $value = $matches[1];
            elseif (preg_match("/^'(.*)'$/", $value, $matches)) $value = $matches[1];
            $_ENV[$name] = $value;
            putenv("$name=$value");
        }
    }
}
loadEnv(__DIR__ . '/../.env');

class_alias('App\Core\Csrf', 'Csrf');
class_alias('App\Core\Session', 'Session');

use App\Core\Session;
use App\Core\Csrf;

// Start session
Session::start();

echo "<h1>CSRF Debug Test</h1>";

echo "<h2>Session ID: " . htmlspecialchars(session_id()) . "</h2>";

$token = Csrf::generateToken();
echo "<h2>Generated Token:</h2><pre>" . htmlspecialchars($token) . "</pre>";

echo "<h2>Session has token: " . (Session::has('csrf_token') ? "YES" : "NO") . "</h2>";

echo '<h2>Test Form</h2>
<form method="POST" action="test-csrf.php">
    ' . Csrf::field() . '
    <button type="submit" style="padding: 1rem; font-size: 1.125rem;">
        Test Submission
    </button>
</form>';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>POST Request Received</h2>";
    $postToken = $_POST['csrf_token'] ?? '';
    $sessionToken = Session::get('csrf_token');
    
    echo "<p>POST token: " . htmlspecialchars($postToken ?: "empty") . "</p>";
    echo "<p>Session token: " . htmlspecialchars($sessionToken ?: "empty") . "</p>";
    echo "<p>Session ID: " . htmlspecialchars(session_id()) . "</p>";
    
    if (Csrf::validateToken($postToken)) {
        echo "<p style='color: green; font-size: 1.25rem;'>✅ SUCCESS: Token is valid!</p>";
    } else {
        echo "<p style='color: red; font-size: 1.25rem;'>❌ FAILURE: Token is invalid!</p>";
    }
}
?>