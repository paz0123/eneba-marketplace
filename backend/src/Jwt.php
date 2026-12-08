<?php
declare(strict_types=1);

namespace App;

/**
 * HS256 JSON Web Token, hand-written (~30 lines) so there is no dependency to explain away.
 * token = base64url(header) . base64url(payload) . base64url(HMAC-SHA256(header.payload, secret))
 * The server stores nothing: it only needs the secret to verify a token it issued earlier.
 */
final class Jwt
{
    public static function encode(array $payload, string $secret): string
    {
        $head = self::b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $body = self::b64(json_encode($payload, JSON_THROW_ON_ERROR));
        return "$head.$body." . self::b64(hash_hmac('sha256', "$head.$body", $secret, true));
    }

    /** Returns the payload, or null if the token is malformed, tampered with, or expired. */
    public static function decode(string $token, string $secret): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$head, $body, $sig] = $parts;
        $expected = self::b64(hash_hmac('sha256', "$head.$body", $secret, true));
        if (!hash_equals($expected, $sig)) {         // constant-time compare: no timing leaks
            return null;
        }
        $payload = json_decode((string) base64_decode(strtr($body, '-_', '+/')), true);
        if (!is_array($payload) || ($payload['exp'] ?? 0) < time()) {
            return null;
        }
        return $payload;
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
