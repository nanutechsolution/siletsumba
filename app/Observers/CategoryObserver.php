<?php

namespace App\Observers;

use App\Http\Controllers\SitemapController;
use App\Models\Category;
use App\Models\SlugRedirect;
use Illuminate\Support\Facades\Cache;

class CategoryObserver
{
    public function updating(Category $category): void
    {
        if ($category->isDirty('slug')) {
            SlugRedirect::recordFor($category, (string) $category->getOriginal('slug'), (string) $category->slug);
        }
    }

    public function saved(Category $category): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }

    public function deleted(Category $category): void
    {
        Cache::forget(SitemapController::CACHE_KEY);
        Cache::forget('footer_categories');
    }
}
