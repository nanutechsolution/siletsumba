<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Page;
use App\Observers\ArticleObserver;
use App\Observers\CommentObserver;
use App\Observers\PageObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Article::observe(ArticleObserver::class);
        Comment::observe(CommentObserver::class);
        Page::observe(PageObserver::class);
    }
}
