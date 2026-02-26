<?php

namespace App\Support;

class ApiKeyGenerator
{
    public static function generatePlaintext(): string
    {
        return 'ff_'.bin2hex(random_bytes(20));
    }

    public static function hash(string $plaintext): string
    {
        return hash('sha256', $plaintext);
    }

    public static function prefix(string $plaintext): string
    {
        return substr($plaintext, 0, 12);
    }
}
