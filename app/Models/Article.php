<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Article extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes {
        LogsActivity::buildChanges as protected buildLoggedChanges;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('article')
            ->logOnly([
                'title',
                'slug',
                'status',
                'scheduled_at',
                'excerpt',
                'content',
                'category_id',
                'is_breaking',
                'location_short',
                'user_id',
                'published_by',
                'updated_by',
            ])
            ->logOnlyDirty()
            ->dontLogIfAttributesChangedOnly(['views'])
            ->dontLogEmptyChanges();
    }

    /**
     * Ringkas konten HTML agar log tidak menyimpan seluruh isi artikel.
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

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'slug',
        'status',
        'scheduled_at',
        'content',
        'excerpt',
        'category_id',
        'is_breaking',
        'location_short',
        'user_id',
        'views',
        'published_by',
        'updated_by',
    ];
    protected $casts = [
        'scheduled_at' => 'datetime',
        'is_breaking' => 'boolean',
    ];
    protected $dates = ['deleted_at'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ArticleImage::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'article_tag', 'article_id', 'tag_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    // public function getFullContentWithAdsAttribute()
    // {
    //     $domain = 'siletsumba.com';

    //     if ($this->location_short) {
    //         $prefix = "<strong>{$this->location_short}, <span style='color:red;'>{$domain}</span></strong> - ";
    //     } else {
    //         $prefix = "<strong><span style='color:red;'>{$domain}</span></strong> - ";
    //     }

    //     // ambil konten asli
    //     $content = $this->content;

    //     // masukkan prefix di paragraf pertama
    //     if (str_starts_with($content, '<p>')) {
    //         $content = preg_replace('/^<p>/', "<p>{$prefix}", $content, 1);
    //     } else {
    //         $content = $prefix . $content;
    //     }

    //     // pecah tiap paragraf
    //     $paragraphs = explode('</p>', $content);
    //     $insertAfter = floor(count($paragraphs) / 2); // posisi tengah

    //     $newContent = '';
    //     foreach ($paragraphs as $index => $p) {
    //         if (trim($p) !== '') {
    //             $newContent .= $p . '</p>';
    //         }

    //         // sisipkan iklan di tengah
    //         if ($index == $insertAfter) {
    //             $newContent .= '
    //         <div style="margin: 20px 0;">
    //             <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1183290597740176"
    //                 crossorigin="anonymous"></script>
    //             <ins class="adsbygoogle"
    //                 style="display:block; text-align:center;"
    //                 data-ad-layout="in-article"
    //                 data-ad-format="fluid"
    //                 data-ad-client="ca-pub-1183290597740176"
    //                 data-ad-slot="6029088503"></ins>
    //             <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
    //         </div>';
    //         }
    //     }

    //     return $newContent;
    // }
    public function getFullContentWithAdsAttribute()
    {
        $domain = 'siletsumba.com';

        if ($this->location_short) {
            $lokasi = e((string) $this->location_short);
            $prefix = "<strong>{$lokasi}, <span style='color:red;'>{$domain}</span></strong> - ";
        } else {
            $prefix = "<strong><span style='color:red;'>{$domain}</span></strong> - ";
        }

        $content = $this->content;

        // tambahkan prefix di paragraf pertama
        if (str_starts_with($content, '<p>')) {
            $content = preg_replace('/^<p>/', "<p>{$prefix}", $content, 1);
        } else {
            $content = $prefix . $content;
        }

        // pisahkan per paragraf
        $paragraphs = array_filter(explode('</p>', $content), fn($p) => trim(strip_tags($p)) !== '');

        // template iklan (script AdSense dimuat sekali dari layout utama)
        $adsHtml = <<<HTML
<div style="margin: 20px 0;">
    <ins class="adsbygoogle"
        style="display:block; text-align:center;"
        data-ad-layout="in-article"
        data-ad-format="fluid"
        data-ad-client="ca-pub-1183290597740176"
        data-ad-slot="6029088503"></ins>
    <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
</div>
HTML;

        $newContent = '';
        foreach ($paragraphs as $index => $p) {
            $newContent .= trim($p) . '</p>';

            // sisipkan iklan setelah paragraf ke-2, 4, 7, 10, dst
            if (in_array($index + 1, [2, 4, 7, 10, 13, 16])) {
                $newContent .= $adsHtml;
            }
        }

        return $newContent;
    }

    public function getFullContentAttribute()
    {
        $domain = 'siletsumba.com';

        if ($this->location_short) {
            $lokasi = e((string) $this->location_short);
            $prefix = "<strong>{$lokasi}, <span style='color:red;'>{$domain}</span></strong> - ";
        } else {
            $prefix = "<strong><span style='color:red;'>{$domain}</span></strong> - ";
        }

        // masukkan prefix ke dalam <p> pertama jika ada
        if (str_starts_with($this->content, '<p>')) {
            return preg_replace('/^<p>/', "<p>{$prefix}", $this->content, 1);
        }

        // jika tidak ada <p>, tambahkan prefix di depan
        return $prefix . $this->content;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Buat slug unik (tetap memperhitungkan artikel yang sudah di-soft delete).
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug($title) ?: 'berita';
        $slug = $base;
        $counter = 1;

        while (
            static::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
    public function getIsPublishedAttribute($value)
    {
        if (!is_null($this->status)) {
            return $this->status === 'published';
        }
        return (bool) $value;
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('responsive')
            ->quality(80)
            ->nonQueued()
            ->withResponsiveImages();
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->format('webp')
            ->quality(70)
            ->nonQueued();
    }
    public function registerMediaConversionsdss(?Media $media = null): void
    {
        // Responsive max fit (biar aman portrait/landscape)
        $this->addMediaConversion('400')
            ->fit(Fit::Max, 400, 400)
            ->format('webp')
            ->quality(80)
            ->nonQueued();

        $this->addMediaConversion('800')
            ->fit(Fit::Max, 800, 800)
            ->format('webp')
            ->quality(80)
            ->nonQueued();

        $this->addMediaConversion('1200')
            ->fit(Fit::Max, 1200, 1200)
            ->format('webp')
            ->quality(80)
            ->nonQueued();

        // Thumbnail square (khusus, opsional)
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->format('webp')
            ->quality(70)
            ->nonQueued();
    }


    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeTrending($query, $limit = 5)
    {
        return $query->published()
            ->orderBy('views', 'desc')
            ->take($limit);
    }
}
