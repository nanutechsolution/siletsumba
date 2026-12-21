<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\AIEditorController;
use App\Http\Controllers\Admin\AIFactCheckController;
use App\Http\Controllers\Admin\AIImageController;
use App\Http\Controllers\Admin\AINewsroomController;
use App\Http\Controllers\Admin\AISeoController;
use App\Http\Controllers\Admin\AISettingsController;
use App\Http\Controllers\Admin\AIWriterController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PromptController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Models\Article;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/berita/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/tag/{slug}', [ArticleController::class, 'show'])->name('tags.show');
Route::get('/search', [ArticleController::class, 'search'])->name('articles.search');
Route::get('/kategori/{slug}', [HomeController::class, 'getArticlesByCategory'])
    ->name('articles.category');
Route::post('comments', [CommentController::class, 'store'])->name('comments.store');
Route::get('/tags/{slug}', [HomeController::class, 'getByTag'])->name('tags.show');
Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');
Route::get('/artikel/{slug}/next', [ArticleController::class, 'nextPart'])->name('articles.next_part');

Route::get('/sitemap.xml', function () {
    return Cache::remember('sitemap', now()->addHours(6), function () {
        $sitemap = Sitemap::create();
        // Homepage
        $sitemap->add(Url::create('/')
            ->setPriority(1.0)
            ->setChangeFrequency('daily'));

        // Artikel (ambil dari database)
        Article::where('is_published', true)->get()->each(function ($article) use ($sitemap) {
            $sitemap->add(
                Url::create("/berita/{$article->slug}")
                    ->setLastModificationDate($article->updated_at)
                    ->setPriority(0.8)
                    ->setChangeFrequency('daily')
            );
        });
        // Halaman statis (opsional)
        Page::all()->each(function ($page) use ($sitemap) {
            $sitemap->add(
                Url::create("/page/{$page->slug}")
                    ->setLastModificationDate($page->updated_at)
                    ->setPriority(0.6)
                    ->setChangeFrequency('monthly')
            );
        });

        return $sitemap->toResponse(request());
    });
});

// Route::middleware(['auth', 'role:admin|editor|writer|super-admin'])->prefix('admin')->name('admin.')->group(function () {
//     Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
//     Route::get('roles/data', [RoleController::class, 'data'])->name('roles.data');
//     Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
//     Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
//     Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
//     Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
//     Route::get('/users', [UserController::class, 'index'])->name('users.index');
//     Route::post('/users/{user}/roles', [UserController::class, 'assignRoles'])->name('users.roles');
//     Route::post('/users/{user}/permissions', [UserController::class, 'assignPermissions'])->name('users.permissions');
//     Route::post('users', [UserController::class, 'store'])->name('users.store');
//     Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
//     Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
//     Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
//     Route::resource('categories', AdminCategoryController::class);
//     Route::delete('berita/mass-delete', [AdminArticleController::class, 'massDestroy'])->name('articles.destroy.mass');
//     Route::post('berita/{slug}/like', [ArticleController::class, 'like'])->name('articles.like');
//     Route::post('berita/generate-content', [AdminArticleController::class, 'generateContent'])->name('articles.generate-content'); // Tambahkan baris ini
//     Route::resource('prompts', PromptController::class);
//     Route::resource('comments', AdminCommentController::class)->except(['show', 'create', 'store']);
//     Route::post('comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
//     Route::post('comments/{comment}/reject', [AdminCommentController::class, 'reject'])->name('comments.reject');
//     Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
//     Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
//     Route::resource('tags', TagController::class);
//     Route::resource('ads', AdController::class);
//     Route::resource('pages', AdminPageController::class);
//     Route::resource('articles', AdminArticleController::class);
//     Route::put('articles/{article:slug}/unpublish', [AdminArticleController::class, 'unpublish'])
//         ->name('articles.unpublish');
//     Route::get('/articles/preview/{slug}', [AdminArticleController::class, 'preview'])
//         ->name('articles.preview');

// });
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {

    // ========================================================
    // 1. AKSES UMUM (Semua Role: Admin, Super-Admin, Editor, Writer)
    // ========================================================
    Route::middleware(['role:admin|editor|writer|super-admin'])->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

        // Manajemen Artikel & Kategori & Tag
        Route::resource('articles', AdminArticleController::class);
        Route::resource('categories', AdminCategoryController::class);
        Route::resource('tags', TagController::class);

        // Fitur Spesifik Artikel
        Route::delete('berita/mass-delete', [AdminArticleController::class, 'massDestroy'])->name('articles.destroy.mass');
        Route::post('berita/{slug}/like', [ArticleController::class, 'like'])->name('articles.like');
        Route::put('articles/{article:slug}/unpublish', [AdminArticleController::class, 'unpublish'])->name('articles.unpublish');
        Route::get('/articles/preview/{slug}', [AdminArticleController::class, 'preview'])->name('articles.preview');

        // ========================================================
        // AI NEWSROOM — satu-satunya pusat fitur AI redaksi
        // ========================================================
        Route::prefix('ai-newsroom')->name('ai.')->group(function () {
            Route::get('/', [AINewsroomController::class, 'dashboard'])->name('dashboard');

            // AI Article Writer
            Route::get('writer', [AIWriterController::class, 'index'])->name('writer.index');
            Route::post('writer/generate', [AIWriterController::class, 'generate'])->name('writer.generate');
            Route::post('writer/save-draft', [AIWriterController::class, 'saveDraft'])->name('writer.save-draft');

            // AI Editor Assistant
            Route::get('editor', [AIEditorController::class, 'index'])->name('editor.index');
            Route::post('editor/generate', [AIEditorController::class, 'generate'])->name('editor.generate');
            Route::post('editor/{generation}/apply', [AIEditorController::class, 'apply'])->name('editor.apply');

            // AI Fact-Checking
            Route::get('fact-check', [AIFactCheckController::class, 'index'])->name('fact-check.index');
            Route::post('fact-check', [AIFactCheckController::class, 'generate'])->name('fact-check.generate');

            // AI SEO Assistant
            Route::get('seo', [AISeoController::class, 'index'])->name('seo.index');
            Route::post('seo', [AISeoController::class, 'generate'])->name('seo.generate');
            Route::post('seo/{generation}/apply', [AISeoController::class, 'apply'])->name('seo.apply');

            // AI Image Studio
            Route::get('image', [AIImageController::class, 'index'])->name('image.index');
            Route::post('image', [AIImageController::class, 'generate'])->name('image.generate');
            Route::post('image/{generation}/attach', [AIImageController::class, 'attach'])->name('image.attach');

            // Riwayat AI
            Route::get('history', [AINewsroomController::class, 'history'])->name('history');

            // Pengaturan AI (satu-satunya halaman konfigurasi API AI)
            Route::get('settings', [AISettingsController::class, 'index'])->name('settings.index');
            Route::post('settings', [AISettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test', [AISettingsController::class, 'test'])->name('settings.test');
        });
    });

    // ========================================================
    // 2. AKSES MENENGAH (Hanya Admin, Super-Admin, & Editor)
    // * Writer TIDAK BISA mengakses grup ini
    // ========================================================
    Route::middleware(['role:admin|super-admin|editor'])->group(function () {
        // Halaman, Iklan, & Prompts
        Route::resource('pages', AdminPageController::class);
        Route::resource('ads', AdController::class);
        Route::resource('prompts', PromptController::class);

        // Moderasi Komentar
        Route::resource('comments', AdminCommentController::class)->except(['show', 'create', 'store']);
        Route::post('comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::post('comments/{comment}/reject', [AdminCommentController::class, 'reject'])->name('comments.reject');
    });

    // ========================================================
    // 3. AKSES STRICT (Hanya Admin & Super-Admin)
    // * Writer & Editor TIDAK BISA mengakses grup ini
    // ========================================================
    Route::middleware(['role:admin|super-admin'])->group(function () {
        // User Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/roles', [UserController::class, 'assignRoles'])->name('users.roles');
        Route::post('/users/{user}/permissions', [UserController::class, 'assignPermissions'])->name('users.permissions');

        // Role & Permission Management
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/data', [RoleController::class, 'data'])->name('roles.data');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');

        // Settings
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/berita/{slug}/like', [ArticleController::class, 'like'])->name('articles.like');
});

require __DIR__ . '/auth.php';
