<?php

namespace App\Support;

class SensitiveKey
{
    public const REDACTED = '[disembunyikan]';

    public const UPDATED = '[diperbarui]';

    /**
     * Nama atribut/konfigurasi yang tidak boleh nilai aslinya masuk ke log.
     *
     * @var array<int, string>
     */
    private const EXACT = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_code',
        'otp',
        'otp_code',
        'token',
        'api_token',
        'access_token',
        'refresh_token',
        'secret',
        'api_key',
        'private_key',
    ];

    /**
     * Potongan nama yang selalu dianggap sensitif.
     *
     * @var array<int, string>
     */
    private const FRAGMENTS = [
        'password',
        'two_factor',
        'remember_token',
        'api_key',
        'secret',
        'private_key',
        'otp',
        'access_token',
        'refresh_token',
        'auth_token',
    ];

    public static function isSensitive(?string $key): bool
    {
        if ($key === null) {
            return false;
        }

        $normalized = strtolower(trim($key));

        if ($normalized === '') {
            return false;
        }

        if (in_array($normalized, self::EXACT, true)) {
            return true;
        }

        foreach (self::FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        // Hindari salah tangkap "ai_max_tokens" (plural), tetap tangkap *_token.
        return str_ends_with($normalized, '_token') || str_ends_with($normalized, '-token');
    }
}
