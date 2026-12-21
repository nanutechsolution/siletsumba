<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Page;
use App\Models\SearchLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class FooterServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer(['welcome', 'frontend.pages.show'], function ($view) {
            $footerCategories = Cache::remember('footer_categories', 3600, function () {
                return Category::whereHas('articles', function ($query) {
                    $query->where('status', 'published');
                })
                    ->orderBy('name')
                    ->take(12)
                    ->get();
            });

            $footerPages = Cache::remember('footer_pages', 3600, function () {
                if (method_exists(Page::class, 'scopeFooter')) {
                    return Page::footer()->get();
                }

                return Page::where('show_in_footer', true)
                    ->where('status', 'published')
                    ->get();
            });

            // Popular searches 30 hari terakhir (cache 5 menit)
            $popularSearches = cache()->remember(
                'popular_searches_30d',
                300,
                fn () =>
                SearchLog::where('last_searched_at', '>=', now()->subDays(30))
                    ->orderBy('count', 'desc')
                    ->take(5)
                    ->get()
            );

            $view->with(compact('footerCategories', 'footerPages', 'popularSearches'));
        });
    }
}
