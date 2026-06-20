<?php

require __DIR__ . '/Support/helpers.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'ApexTrade\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

