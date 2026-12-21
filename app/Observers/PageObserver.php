<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;

class PageObserver
{
    public function saved(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function deleted(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function restored(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function forceDeleted(Page $page): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }
}
