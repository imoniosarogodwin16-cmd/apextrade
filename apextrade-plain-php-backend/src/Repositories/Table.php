<?php

namespace ApexTrade\Repositories;

use ApexTrade\Core\Database;
use PDO;

class Table
{
    public static function find(string $table, int|string $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function firstWhere(string $table, string $column, mixed $value): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM {$table} WHERE {$column} = ? LIMIT 1");
        $stmt->execute([$value]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', $columns), $placeholders);
        Database::connection()->prepare($sql)->execute(array_values($data));
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(string $table, int|string $id, array $data): void
    {
        $sets = implode(', ', array_map(fn ($column) => "{$column} = ?", array_keys($data)));
        Database::connection()->prepare("UPDATE {$table} SET {$sets} WHERE id = ?")
            ->execute([...array_values($data), $id]);
    }

    public static function delete(string $table, int|string $id): void
    {
        Database::connection()->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
    }
}

