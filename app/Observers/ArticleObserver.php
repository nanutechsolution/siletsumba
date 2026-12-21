<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\Article;
use Illuminate\Support\Facades\Cache;

class ArticleObserver
{
    public function saved(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function deleted(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function restored(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }

    public function forceDeleted(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
    }
}
