<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaImage
{
    /**
     * Baca dimensi asli gambar media dari disk lokal (jika tersedia).
     *
     * @return array{width:int,height:int}|null
     */
    public static function dimensions(?Media $media): ?array
    {
        if (! $media) {
            return null;
        }

        try {
            $path = $media->getPath();
            if ($path && is_file($path)) {
                return self::fromPath($path);
            }
        } catch (\Throwable $e) {
            // Disk remote atau file belum tersedia.
        }

        return null;
    }

    /**
     * @return array{width:int,height:int}|null
     */
    public static function dimensionsFromUrl(?string $url): ?array
    {
        if (! $url) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $localPath = public_path(ltrim($path, '/'));

        return is_file($localPath) ? self::fromPath($localPath) : null;
    }

    /**
     * @return array{width:int,height:int}|null
     */
    private static function fromPath(string $path): ?array
    {
        $size = @getimagesize($path);

        if (! is_array($size) || ($size[0] ?? 0) < 1 || ($size[1] ?? 0) < 1) {
            return null;
        }

        return [
            'width' => (int) $size[0],
            'height' => (int) $size[1],
        ];
    }
}
