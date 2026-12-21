<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Tag;
use App\Observers\ArticleObserver;
use App\Observers\CategoryObserver;
use App\Observers\CommentObserver;
use App\Observers\PageObserver;
use App\Observers\TagObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Category::observe(CategoryObserver::class);
        Comment::observe(CommentObserver::class);
        Page::observe(PageObserver::class);
        Tag::observe(TagObserver::class);

        // Audit log: catat sesi masuk/keluar pengguna (termasuk admin & redaksi).
        Event::listen(Login::class, function (Login $event) {
            if (! $event->user) {
                return;
            }

            try {
                activity('auth')
                    ->causedBy($event->user)
                    ->event('login')
                    ->withProperties([
                        'ip' => request()->ip(),
                        'user_agent' => Str::limit((string) request()->userAgent(), 255),
                    ])
                    ->log('Masuk ke portal');
            } catch (\Throwable $e) {
                // Audit log tidak boleh menggagalkan proses login.
            }
        });

        Event::listen(Logout::class, function (Logout $event) {
            if (! $event->user) {
                return;
            }

            try {
                activity('auth')
                    ->causedBy($event->user)
                    ->event('logout')
                    ->withProperties(['ip' => request()->ip()])
                    ->log('Keluar dari portal');
            } catch (\Throwable $e) {
                // Audit log tidak boleh menggagalkan proses logout.
            }
        });
    }
}
