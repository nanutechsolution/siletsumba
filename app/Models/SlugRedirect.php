<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SlugRedirect extends Model
{
    protected $fillable = [
        'old_path',
        'new_path',
        'redirectable_type',
        'redirectable_id',
    ];

    public function redirectable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Prefix URL publik untuk setiap model yang memiliki slug.
     */
    public static function prefixFor(Model $model): ?string
    {
        return match (true) {
            $model instanceof Article => '/berita/',
            $model instanceof Category => '/kategori/',
            $model instanceof Tag => '/tags/',
            $model instanceof Page => '/page/',
            default => null,
        };
    }

    /**
     * Catat redirect 301 ketika slug publik berubah.
     */
    public static function recordFor(Model $model, string $oldSlug, string $newSlug): void
    {
        $prefix = static::prefixFor($model);

        if (! $prefix || $oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return;
        }

        $oldPath = $prefix . $oldSlug;
        $newPath = $prefix . $newSlug;

        // Jika slug berubah kembali ke URL yang pernah menjadi tujuan, hapus
        // redirect lama agar tidak membentuk loop.
        static::query()->where('old_path', $newPath)->delete();

        // Runtuhkan rantai redirect: A -> B lalu B -> C menjadi A -> C.
        static::query()
            ->where('new_path', $oldPath)
            ->update(['new_path' => $newPath, 'updated_at' => now()]);

        static::query()->updateOrCreate(
            ['old_path' => $oldPath],
            [
                'new_path' => $newPath,
                'redirectable_type' => $model->getMorphClass(),
                'redirectable_id' => $model->getKey(),
            ]
        );
    }

    /**
     * Kembalikan path tujuan 301 yang valid, atau null bila target tidak lagi
     * tersedia untuk publik (draft, dihapus, atau soft-deleted).
     */
    public static function targetUrl(string $path): ?string
    {
        $redirect = static::query()->where('old_path', $path)->first();

        if (! $redirect) {
            return null;
        }

        $target = $redirect->redirectable;

        if (! $target) {
            $redirect->delete();

            return null;
        }

        if ($target instanceof Article && $target->status !== 'published') {
            return null;
        }

        if ($target instanceof Page && $target->status !== 'published') {
            return null;
        }

        $prefix = static::prefixFor($target);

        if (! $prefix || empty($target->slug)) {
            return null;
        }

        $currentPath = $prefix . $target->slug;

        if ($currentPath !== $redirect->new_path) {
            $redirect->update(['new_path' => $currentPath]);
        }

        if ($currentPath === $path) {
            return null;
        }

        return $currentPath;
    }
}
