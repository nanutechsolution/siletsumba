<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Page extends Model
{
    use LogsActivity {
        LogsActivity::buildChanges as protected buildLoggedChanges;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('page')
            ->logOnly(['title', 'slug', 'status', 'show_in_footer', 'content'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Ringkas konten HTML agar log tidak menyimpan seluruh isi halaman.
     */
    protected function buildChanges(string $processingEvent): array
    {
        $changes = $this->buildLoggedChanges($processingEvent);

        foreach (['attributes', 'old'] as $bucket) {
            if (isset($changes[$bucket]['content']) && is_string($changes[$bucket]['content'])) {
                $text = strip_tags($changes[$bucket]['content']);
                $text = trim((string) preg_replace('/\s+/', ' ', $text));
                $changes[$bucket]['content'] = Str::limit($text, 120);
            }
        }

        return $changes;
    }

    protected $fillable = [
        'title',
        'slug',
        'content',
        'status',
        'show_in_footer',
    ];


    public function scopeFooter($query)
    {
        return $query->where('show_in_footer', 1)
            ->where('status', 'published');
    }
}
