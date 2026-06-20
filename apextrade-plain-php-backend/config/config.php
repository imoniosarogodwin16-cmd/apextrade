<?php

if (!function_exists('env_value')) {
    function env_value(string $key, mixed $default = null): mixed
    {
        static $loaded = false;

        if (!$loaded) {
            $envFile = dirname(__DIR__) . '/.env';
            if (is_file($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                        continue;
                    }

                    [$name, $value] = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim($value, " \t\n\r\0\x0B\"'");
                    $_ENV[$name] = $value;
                    putenv($name . '=' . $value);
                }
            }
            $loaded = true;
        }

        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            default => $value,
        };
    }
}

return [
    'app' => [
        'name' => env_value('APP_NAME', 'ApexTrade'),
        'env' => env_value('APP_ENV', 'production'),
        'debug' => env_value('APP_DEBUG', false),
        'url' => env_value('APP_URL', 'http://localhost:8081'),
    ],
    'database' => [
        'host' => env_value('DB_HOST', '127.0.0.1'),
        'port' => env_value('DB_PORT', '3306'),
        'database' => env_value('DB_DATABASE', 'apextrade'),
        'username' => env_value('DB_USERNAME', 'root'),
        'password' => env_value('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'cors' => [
        'allowed_origins' => array_filter(array_map('trim', explode(',', (string) env_value('CORS_ALLOWED_ORIGINS', '*')))),
    ],
    'auth' => [
        'token_expires_days' => (int) env_value('TOKEN_EXPIRES_DAYS', 30),
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'storage' => dirname(__DIR__) . '/storage',
        'uploads' => dirname(__DIR__) . '/storage/uploads',
        'logs' => dirname(__DIR__) . '/storage/logs',
    ],
    'okx' => [
        'api_key' => env_value('OKX_API_KEY', ''),
        'api_secret' => env_value('OKX_API_SECRET', ''),
        'passphrase' => env_value('OKX_API_PASSPHRASE', ''),
        'api_url' => env_value('OKX_API_URL', 'https://www.okx.com'),
    ],
];
