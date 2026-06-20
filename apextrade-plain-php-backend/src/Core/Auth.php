<?php

namespace ApexTrade\Core;

use PDO;

class Auth
{
    public static function createToken(int $userId, string $name = 'apextrade'): string
    {
        $plain = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plain);
        $expiresAt = gmdate('Y-m-d H:i:s', strtotime('+' . config_value('auth.token_expires_days', 30) . ' days'));

        Database::connection()->prepare(
            'INSERT INTO personal_access_tokens (tokenable_type, tokenable_id, name, token, abilities, expires_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute(['User', $userId, $name, $hash, '["*"]', $expiresAt, now(), now()]);

        return $plain;
    }

    public static function userFromRequest(Request $request): ?array
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        $hash = hash('sha256', $token);
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.* FROM personal_access_tokens t
             JOIN users u ON u.id = t.tokenable_id
             WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > UTC_TIMESTAMP())
             LIMIT 1'
        );
        $stmt->execute([$hash]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $pdo->prepare('UPDATE personal_access_tokens SET last_used_at = ?, updated_at = ? WHERE token = ?')
            ->execute([now(), now(), $hash]);

        return $user;
    }

    public static function logout(Request $request): void
    {
        $token = $request->bearerToken();
        if ($token) {
            Database::connection()->prepare('DELETE FROM personal_access_tokens WHERE token = ?')
                ->execute([hash('sha256', $token)]);
        }
    }
}

