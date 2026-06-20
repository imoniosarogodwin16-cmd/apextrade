<?php

function config_value(string $key, mixed $default = null): mixed
{
    static $config = null;
    $config ??= require dirname(__DIR__, 2) . '/config/config.php';

    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }

    return $value;
}

function now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function public_user(array $user): array
{
    unset($user['password'], $user['remember_token']);
    $user['is_admin'] = (bool) ($user['is_admin'] ?? false);
    return $user;
}

