<?php

namespace ApexTrade\Core;

class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly array $query;
    public readonly array $body;
    public readonly array $files;
    public ?array $user = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        
        // Strip subfolder prefix (e.g., /apextrade/apextrade-plain-php-backend/public)
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        
        error_log("=== BACKEND REQUEST DEBUG ===");
        error_log("Original URI: " . $uri);
        error_log("Script Name: " . ($_SERVER['SCRIPT_NAME'] ?? 'none'));
        error_log("Script Dir: " . $scriptDir);
        
        // Use strpos instead of str_starts_with for PHP 7.4 compatibility
        if ($scriptDir !== '' && strpos($uri, $scriptDir) === 0) {
            $uri = substr($uri, strlen($scriptDir));
            error_log("Stripped URI: " . $uri);
        }
        
        $this->path = '/' . trim($uri, '/');
        error_log("Final Path: " . $this->path);
        error_log("============================");
        
        $this->query = $_GET;
        $this->files = $_FILES;
        $this->body = $this->readBody();
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $this->body)) {
                $data[$key] = $this->body[$key];
            }
        }
        return $data;
    }

    public function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    private function readBody(): array
    {
        if ($this->method === 'GET') {
            return [];
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $decoded = json_decode(file_get_contents('php://input'), true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }
}

