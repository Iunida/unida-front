<?php
declare(strict_types=1);

namespace Unida\Security;

/** Tokens aleatórios. No banco guardamos só o hash, nunca o token em si. */
final class Tokens
{
    public static function novo(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
