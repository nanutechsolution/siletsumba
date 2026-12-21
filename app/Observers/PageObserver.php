<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\Page;
use App\Models\SlugRedirect;
use Illuminate\Support\Facades\Cache;

class PageObserver
{
    public function updating(Page $page): void
    {
        if ($page->isDirty('slug')) {
            SlugRedirect::recordFor($page, (string) $page->getOriginal('slug'), (string) $page->slug);
        }
    }

    public function saved(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_pages');
    }

    public function deleted(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_pages');
    }

    public function restored(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_pages');
    }

    public function forceDeleted(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_pages');
    }
}
