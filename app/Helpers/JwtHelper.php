<?php

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtHelper
{
    private static string $algo = 'HS256';

    private static function secret(): string
    {
        return config('app.jwt_secret', env('JWT_SECRET', 'fallback-secret'));
    }

    public static function encode(array $payload): string
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + (int) env('JWT_TTL_SECONDS', 604800); // 7 days default

        return JWT::encode($payload, self::secret(), self::$algo);
    }

    public static function decode(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key(self::secret(), self::$algo));
        } catch (Exception $e) {
            return null;
        }
    }
}
