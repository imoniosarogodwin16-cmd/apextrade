<?php

// Load global helper functions
require_once __DIR__ . '/Helpers/functions.php';
require_once __DIR__ . '/Helpers/sanitizer.php';
require_once __DIR__ . '/Helpers/validators.php';

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'App\\Controllers\\' => __DIR__ . '/Controllers/',
        'App\\Core\\' => __DIR__ . '/Core/',
        'App\\Middleware\\' => __DIR__ . '/Middleware/',
        'App\\Helpers\\' => __DIR__ . '/Helpers/',
        'App\\Services\\' => __DIR__ . '/Services/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
});

