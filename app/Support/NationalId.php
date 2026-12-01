<?php

namespace App\Support;

use RuntimeException;

/**
 * AES-256-GCM for patients.national_id_enc, stored as nonce(12) ‖ tag(16) ‖ ciphertext
 * (same layout as the prototype seed). Decrypt only for ADMIN in GET /reports/patients.
 */
final class NationalId
{
    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('National id encryption failed');
        }

        return $nonce.$tag.$cipher;
    }

    public static function decrypt(?string $sealed): ?string
    {
        if ($sealed === null || strlen($sealed) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($sealed, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($sealed, 0, 12), substr($sealed, 12, 16));

        return $plain === false ? null : $plain;
    }

    private static function key(): string
    {
        $hex = (string) config('jubicare.national_id_key');
        if (! preg_match('/^[0-9a-fA-F]{64}$/', $hex)) {
            throw new RuntimeException('NATIONAL_ID_KEY must be 64 hex characters');
        }

        return hex2bin($hex);
    }
}
