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
            $name = trim($name); $value = trim($value);
            if (preg_match('/^"(.*)"$/', $value, $m)) $value = $m[1];
            elseif (preg_match("/^'(.*)'$/", $value, $m)) $value = $m[1];
            $_ENV[$name] = $value; putenv("$name=$value");
        }
    }
}
loadEnv(__DIR__ . '/../.env');

class_alias('App\Core\Csrf', 'Csrf');
class_alias('App\Core\View', 'View');
class_alias('App\Core\Session', 'Session');
class_alias('App\Core\Router', 'Router');

use App\Core\Session;
use App\Controllers\AuthController;
use App\Core\ApiClient;

Session::start();

$apiBaseUrl = getenv('API_BASE_URL') ?: 'http://localhost:8081/api/v1';
$api = new ApiClient($apiBaseUrl);
$controller = new AuthController($api);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->register();
} else {
    echo $controller->showRegister();
}
