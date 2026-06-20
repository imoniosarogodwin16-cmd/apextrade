<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Database;
use ApexTrade\Core\Request;
use ApexTrade\Core\Response;
use PDO;

abstract class BaseController
{
    protected function pdo(): PDO
    {
        return Database::connection();
    }

    protected function json(array $payload, int $status = 200): void
    {
        Response::json($payload, $status);
    }

    protected function error(string $message, int $status = 400, array $errors = []): void
    {
        Response::error($message, $status, $errors);
    }

    protected function requireFields(Request $request, array $fields): ?array
    {
        $errors = [];
        foreach ($fields as $field) {
            $value = $request->input($field);
            if ($value === null || $value === '') {
                $errors[$field][] = 'The ' . $field . ' field is required.';
            }
        }

        if ($errors !== []) {
            $this->error('Validation failed', 422, $errors);
            return null;
        }

        return $request->only($fields);
    }

    protected function paginate(string $table, array $where = [], string $orderBy = 'id', string $direction = 'desc', int $perPage = 20, int $page = 1): array
    {
        $direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $params = [];
        $clauses = [];

        foreach ($where as $clause => $value) {
            $clauses[] = $clause;
            if (is_array($value)) {
                $params = [...$params, ...$value];
            } else {
                $params[] = $value;
            }
        }

        $whereSql = $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
        $count = $this->pdo()->prepare("SELECT COUNT(*) FROM {$table}{$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->pdo()->prepare("SELECT * FROM {$table}{$whereSql} ORDER BY {$orderBy} {$direction} LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(),
            'meta' => [
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => (int) max(1, ceil($total / $perPage)),
                ],
            ],
        ];
    }
}

