<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\Article;
use App\Models\SlugRedirect;
use Illuminate\Support\Facades\Cache;

class ArticleObserver
{
    public function updating(Article $article): void
    {
        if ($article->isDirty('slug')) {
            SlugRedirect::recordFor($article, (string) $article->getOriginal('slug'), (string) $article->slug);
        }
    }

    public function saved(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }

    public function deleted(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }

    public function restored(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }

    public function forceDeleted(Article $article): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }
}
