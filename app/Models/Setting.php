<?php

namespace App\Models;

use App\Support\SensitiveKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Setting extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity {
        LogsActivity::buildChanges as protected buildLoggedChanges;
    }

    public const CACHE_KEY = 'site_settings_payload';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('setting')
            ->logOnly(['key', 'value'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Samarkan nilai pengaturan sensitif (mis. ai_api_key) sebelum disimpan ke log.
     */
    protected function buildChanges(string $processingEvent): array
    {
        $changes = $this->buildLoggedChanges($processingEvent);

        $oldKey = (string) ($changes['old']['key'] ?? '');
        $newKey = (string) ($changes['attributes']['key'] ?? $this->key ?? '');

        $oldSensitive = SensitiveKey::isSensitive($oldKey !== '' ? $oldKey : $newKey);
        $newSensitive = SensitiveKey::isSensitive($newKey !== '' ? $newKey : $oldKey);

        if ($oldSensitive && array_key_exists('value', $changes['old'] ?? [])) {
            $changes['old']['value'] = SensitiveKey::REDACTED;
        }

        if ($newSensitive && array_key_exists('value', $changes['attributes'] ?? [])) {
            $changes['attributes']['value'] = $processingEvent === 'updated'
                ? SensitiveKey::UPDATED
                : SensitiveKey::REDACTED;
        }

        return $changes;
    }

    protected $fillable = [
        'key',
        'value',
    ];

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->format('webp')
            ->quality(70)
            ->nonQueued();
    }
}
