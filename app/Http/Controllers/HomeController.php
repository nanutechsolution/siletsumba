<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\SlugRedirect;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        // 1. Mengambil artikel hero (artikel terbaru pertama)
        $hero = Article::with(['category', 'user', 'media'])
            ->published()
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->first();
        // 2. Mengambil artikel terbaru (kecuali artikel hero)
        $latestArticles = Article::with(relations: ['category', 'media'])
            ->published()
            ->when($hero, function ($query) use ($hero) {
                return $query->where('id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')

            ->paginate(10)
            ->withQueryString();
        if (max(1, (int) $request->query('page', 1)) > max(1, $latestArticles->lastPage())) {
            abort(404);
        }
        // 2.a Mengambil 5 artikel terbaru untuk sidebar (kecuali hero)
        $latestFive = Article::with(['category', 'media'])
            ->published()
            ->when($hero, function ($query) use ($hero) {
                return $query->where('id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
        // 3. Mengambil artikel terpopuler berdasarkan views
        $trending = Article::with(['category'])
            ->where('status', 'published')
            ->orderBy('views', 'desc')
            ->take(5)
            ->get();

        // 4. Mengambil semua kategori yang memiliki artikel terpublikasi
        $categories = Category::whereHas('articles', function ($q) {
            $q->where('status', 'published');
        })
            ->withCount([
                'articles' => function ($q) {
                    $q->where('status', 'published');
                }
            ])
            ->get();

        // 5. Mengambil 5 berita breaking news terbaru
        $breakingNews = Article::with(['category'])
            ->where('status', 'published')
            ->where('is_breaking', true)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();



        return view('home', compact('hero', 'latestArticles', 'latestFive', 'trending', 'categories', 'breakingNews'));
    }
    public function getArticlesByCategory(string $slug, Request $request): View|RedirectResponse
    {
        // 1. Temukan kategori berdasarkan slug
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            if ($target = SlugRedirect::targetUrl('/kategori/' . $slug)) {
                return redirect()->to($target, 301);
            }

            abort(404);
        }

        // 2. Mengambil artikel hero dari kategori yang dipilih
        $hero = Article::with(['category', 'user', 'media'])
            ->where('category_id', $category->id)
            ->where('status', 'published')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->first();

        // 3. Mengambil artikel terbaru (kecuali hero) dari kategori yang dipilih
        $latestArticles = Article::with(['category', 'media'])
            ->where('category_id', $category->id)
            ->where('status', operator: "published")
            ->when($hero, callback: function ($query) use ($hero) {
                return $query->where('id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();
        if (max(1, (int) $request->query('page', 1)) > max(1, $latestArticles->lastPage())) {
            abort(404);
        }
        // 3.a Mengambil 5 artikel terbaru untuk sidebar (kecuali hero)
        $latestFive = Article::with(['category', 'media'])
            ->where('category_id', $category->id)
            ->where('status', operator: 'published')
            ->when($hero, function ($query) use ($hero) {
                return $query->where('id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
        // 4. Mengambil 5 berita terpopuler
        $trending = Article::with(['category'])
            ->where('status', 'published')
            ->orderBy('views', 'desc')
            ->take(5)
            ->get();

        // 5. Mengambil 5 berita breaking news
        $breakingNews = Article::with(['category'])
            ->where('status', 'published')
            ->where('is_breaking', true)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // 6. Mengambil semua kategori untuk navigasi/sidebar
        $categories = Category::whereHas('articles', function ($query) {
            $query->where('status', 'published');
        })->get();
        return view('home', compact('hero', 'latestArticles', 'trending', 'categories', 'breakingNews', 'latestFive', 'category'));
    }

    public function getByTag($slug, Request $request)
    {
        $tag = Tag::where('slug', $slug)->first();

        if (! $tag) {
            if ($target = SlugRedirect::targetUrl('/tags/' . $slug)) {
                return redirect()->to($target, 301);
            }

            abort(404);
        }

        // 1. Hero article (artikel terbaru dari tag)
        $hero = $tag->articles()
            ->with(['category', 'user', 'media'])
            ->where('status', 'published')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->first();

        // 2. Artikel terbaru kecuali hero
        $latestArticles = $tag->articles()
            ->with(['category', 'media'])
            ->where('status', 'published')
            ->when($hero, function ($query) use ($hero) {
                return $query->where('articles.id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();
        if (max(1, (int) $request->query('page', 1)) > max(1, $latestArticles->lastPage())) {
            abort(404);
        }
        // 2.a Mengambil 5 artikel terbaru untuk sidebar (kecuali hero)
        $latestFive = $tag->articles()
            ->with(['category', 'media'])
            ->where('status', 'published')
            ->when($hero, function ($query) use ($hero) {
                return $query->where('articles.id', '!=', $hero->id);
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
        // 3. Artikel terpopuler (trending)
        $trending = $tag->articles()
            ->trending(5)
            ->get();

        // 4. Semua kategori dengan artikel terpublikasi
        $categories = Category::whereHas('articles', function ($q) {
            $q->where('status', 'published');
        })
            ->withCount([
                'articles' => function ($q) {
                    $q->where('status', 'published');
                }
            ])
            ->get();

        // 5. 5 berita breaking news terbaru
        $breakingNews = $tag->articles()
            ->with(['category', 'user', 'tags'])
            ->where('status', 'published')
            ->where('is_breaking', true)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
        return view('home', compact('hero', 'latestArticles', 'latestFive', 'trending', 'categories', 'breakingNews', 'tag'));
    }
}
