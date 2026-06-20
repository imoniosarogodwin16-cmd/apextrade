<?php
/**
 * Configuration Test Script
 * This script verifies environment configuration is loaded correctly
 */

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

echo "<h1>ApexTrade Configuration Test</h1>";
echo "<hr>";

echo "<h2>Environment Variables:</h2>";
echo "<pre>";
echo "APP_DEBUG: " . var_export(env('APP_DEBUG'), true) . "\n";
echo "SESSION_SECURE: " . var_export(env('SESSION_SECURE'), true) . "\n";
echo "SSL_VERIFY: " . var_export(env('SSL_VERIFY'), true) . "\n";
echo "API_BASE_URL: " . env('API_BASE_URL') . "\n";
echo "</pre>";

echo "<h2>Config Values:</h2>";
echo "<pre>";
echo "app.debug: " . var_export(config('app.debug'), true) . "\n";
echo "session.cookie_secure: " . var_export(config('session.cookie_secure'), true) . "\n";
echo "api.ssl_verify: " . var_export(config('api.ssl_verify'), true) . "\n";
echo "api.base_url: " . config('api.base_url') . "\n";
echo "</pre>";

echo "<h2>Server Info:</h2>";
echo "<pre>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "HTTP_HOST: " . $_SERVER['HTTP_HOST'] . "\n";
echo "SERVER_PROTOCOL: " . $_SERVER['SERVER_PROTOCOL'] . "\n";
echo "HTTPS: " . ($_SERVER['HTTPS'] ?? 'not set') . "\n";
echo "</pre>";

echo "<h2>PHP Session Settings:</h2>";
echo "<pre>";
echo "session.cookie_secure: " . ini_get('session.cookie_secure') . "\n";
echo "session.cookie_httponly: " . ini_get('session.cookie_httponly') . "\n";
echo "session.cookie_samesite: " . ini_get('session.cookie_samesite') . "\n";
echo "</pre>";

echo "<hr>";
echo "<p><strong>If SESSION_SECURE is 'false' and you still see SSL errors, use HTTP URL:</strong></p>";
echo "<p><a href='http://localhost/apextrading/apextrade-php-frontend/public/'>http://localhost/apextrading/apextrade-php-frontend/public/</a></p>";
?>
