<?php

namespace App\Support;

use RuntimeException;

class IdentifierFingerprint
{
    public static function make(string $identifier): string
    {
        $key = config('safegate.hmac_key');

        if (! is_string($key) || ! preg_match('/\A[0-9a-f]{64}\z/', $key)) {
            throw new RuntimeException('SAFEGATE_HMAC_KEY moet een hexadecimale sleutel van 32 bytes zijn.');
        }

        return hash_hmac('sha256', $identifier, hex2bin($key));
    }
}
