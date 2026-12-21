<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FonnteService
{
    /**
     * Apakah token Fonnte tersedia dari konfigurasi (bukan dari env langsung,
     * agar aman saat config di-cache dan token tidak bocor ke tempat lain).
     */
    public static function isConfigured(): bool
    {
        return filled(config('services.fonnte.token'));
    }

    public static function send($phone, $message): ?array
    {
        $token = config('services.fonnte.token');

        if (blank($token) || blank($phone)) {
            return [
                'status' => false,
                'reason' => 'Konfigurasi Fonnte atau nomor tujuan belum lengkap.',
            ];
        }

        $response = Http::withHeaders([
            'Authorization' => (string) $token,
        ])
            ->timeout((int) config('services.fonnte.timeout', 10))
            ->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'message' => $message,
            ]);

        $json = $response->json();

        if (! is_array($json)) {
            return [
                'status' => false,
                'reason' => 'Respons Fonnte tidak valid (HTTP ' . $response->status() . ').',
            ];
        }

        return $json;
    }

    public static function wasSuccessful(?array $result): bool
    {
        return is_array($result) && ($result['status'] ?? false) === true;
    }

    /**
     * Normalisasi nomor Indonesia ke format 628xxxxxxxxx untuk Fonnte.
     * Mengembalikan null bila nomor tidak valid.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return preg_match('/^62[0-9]{8,14}$/', $digits) === 1 ? $digits : null;
    }

    public static function isValidPhone(?string $phone): bool
    {
        return self::normalizePhone($phone) !== null;
    }
}
