<?php
// Test session status
require_once __DIR__ . '/../src/autoload.php';

\App\Core\Session::start();

echo "<h1>Session Test</h1>";
echo "<hr>";

if (\App\Core\Session::has('user')) {
    echo "✅ User is logged in<br>";
    $user = \App\Core\Session::get('user');
    echo "<pre>";
    print_r($user);
    echo "</pre>";
} else {
    echo "❌ User is NOT logged in<br>";
    echo "<p>Session data:</p>";
    echo "<pre>";
    print_r($_SESSION ?? []);
    echo "</pre>";
}

echo "<hr>";
echo "<p>If you're not logged in, <a href='/apextrade/apextrade-php-frontend/public/login'>go to login</a></p>";
echo "<p>If you are logged in, <a href='/apextrade/apextrade-php-frontend/public/traders'>go to traders page</a></p>";
