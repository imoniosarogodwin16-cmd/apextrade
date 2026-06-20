<?php

use ApexTrade\Core\Request;

error_log("=== BACKEND INDEX.PHP START ===");

require dirname(__DIR__) . '/src/autoload.php';

error_log("Autoload complete");

// Debug logging
error_log('Request URI: ' . ($_SERVER['REQUEST_URI'] ?? 'none'));
error_log('Request Path parsed: ' . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
$allowedOrigins = config_value('cors.allowed_origins', ['*']);
if (in_array('*', $allowedOrigins, true) || in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Credentials: true');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

error_log("Loading routes...");
$router = require dirname(__DIR__) . '/routes.php';
error_log("Routes loaded, creating Request object...");
$request = new Request();
error_log("Request object created, dispatching...");
$router->dispatch($request);
error_log("=== BACKEND INDEX.PHP END ===");


