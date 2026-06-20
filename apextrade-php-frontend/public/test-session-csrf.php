<?php
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

use App\Core\Session;
use App\Core\Csrf;

Session::start();

echo "<h1>Session & CSRF Test</h1>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>POST Request Received</h2>";
    echo "<pre>";
    echo "Posted CSRF Token: " . ($_POST['csrf_token'] ?? 'NONE') . "\n";
    echo "Session CSRF Token: " . Session::get('csrf_token') . "\n";
    echo "Tokens Match: " . (Csrf::validateToken($_POST['csrf_token'] ?? '') ? 'YES' : 'NO') . "\n";
    echo "</pre>";
    
    echo "<h3>POST Data:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
}

echo "<h2>Current Session Data:</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "CSRF Token in Session: " . Session::get('csrf_token') . "\n";
echo "</pre>";

$token = Csrf::generateToken();
echo "<h2>Generated CSRF Token:</h2>";
echo "<pre>$token</pre>";

echo "<h2>Test Form:</h2>";
?>
<form method="POST" action="">
    <?= Csrf::field() ?>
    <input type="text" name="test_field" value="test value" placeholder="Test field">
    <button type="submit">Submit with CSRF Token</button>
</form>

<h3>Session Cookie Info:</h3>
<pre>
<?php
echo "Cookies:\n";
print_r($_COOKIE);
?>
</pre>
