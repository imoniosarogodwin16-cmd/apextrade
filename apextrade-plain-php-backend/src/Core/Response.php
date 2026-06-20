<?php

namespace ApexTrade\Core;

class Response
{
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    }

    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        $payload = ['error' => ['message' => $message, 'code' => $status]];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }
        self::json($payload, $status);
    }
}

