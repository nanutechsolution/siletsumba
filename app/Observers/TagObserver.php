<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\SlugRedirect;
use App\Models\Tag;
use Illuminate\Support\Facades\Cache;

class TagObserver
{
    public function updating(Tag $tag): void
    {
        if ($tag->isDirty('slug')) {
            SlugRedirect::recordFor($tag, (string) $tag->getOriginal('slug'), (string) $tag->slug);
        }
    }

    public function saved(Tag $tag): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function deleted(Tag $tag): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }
}
