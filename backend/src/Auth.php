<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Auth
{
    public static function issueToken(int $userId): string
    {
        $c = Database::config();
        return Jwt::encode(['sub' => $userId, 'iat' => time(), 'exp' => time() + $c['jwt_ttl']], $c['jwt_secret']);
    }

    /** Returns the signed-in user row, or null. Never trusts anything but a valid signature. */
    public static function user(Request $req, PDO $pdo): ?array
    {
        $token = $req->bearer();
        if ($token === null) {
            return null;
        }
        $payload = Jwt::decode($token, Database::config()['jwt_secret']);
        if ($payload === null) {
            return null;
        }
        $st = $pdo->prepare('SELECT id, email, name FROM users WHERE id = ?');
        $st->execute([(int) $payload['sub']]);
        $u = $st->fetch();
        return $u ? ['id' => (int) $u['id'], 'email' => $u['email'], 'name' => $u['name']] : null;
    }

    /** For protected routes (checkout, order history). */
    public static function require(Request $req, PDO $pdo): array
    {
        return self::user($req, $pdo) ?? throw new HttpException(401, 'Please sign in to continue');
    }
}
