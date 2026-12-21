<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Validasi ketat upload gambar raster: tolak SVG, cek ekstensi, MIME,
 * dan pastikan isi file benar-benar gambar raster yang dapat dibaca.
 */
class SafeRasterImage implements ValidationRule
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_GIF,
        IMAGETYPE_WEBP,
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('Berkas :attribute tidak valid.');

            return;
        }

        $extension = strtolower((string) $value->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $fail('Format :attribute harus JPG, PNG, GIF, atau WebP. SVG tidak diizinkan.');

            return;
        }

        $mime = strtolower((string) ($value->getMimeType() ?? ''));
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            $fail('Tipe konten :attribute tidak diizinkan.');

            return;
        }

        $path = $value->getRealPath();
        if (! $path || ! is_file($path)) {
            $fail('Berkas :attribute tidak dapat dibaca.');

            return;
        }

        $info = @getimagesize($path);
        if ($info === false || ! in_array($info[2] ?? null, self::ALLOWED_IMAGE_TYPES, true)) {
            $fail('Isi berkas :attribute bukan gambar yang valid.');
        }
    }
}
