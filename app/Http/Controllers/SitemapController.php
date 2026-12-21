<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public const CACHE_KEY = 'sitemap.xml';

    public function __invoke(): Response
    {
        $xml = Cache::remember(self::CACHE_KEY, now()->addHours(6), function () {
            $sitemap = Sitemap::create();

            // Homepage
            $sitemap->add(
                Url::create(url('/'))
                    ->setPriority(1.0)
                    ->setChangeFrequency('daily')
            );

            // Artikel yang sudah terbit saja
            Article::published()
                ->orderByDesc('updated_at')
                ->get()
                ->each(function (Article $article) use ($sitemap) {
                    $sitemap->add(
                        Url::create(route('articles.show', $article->slug))
                            ->setLastModificationDate($article->updated_at)
                            ->setPriority(0.8)
                            ->setChangeFrequency('daily')
                    );
                });

            // Kategori yang memiliki artikel terbit
            Category::whereHas('articles', function ($query) {
                $query->where('status', 'published');
            })
                ->orderBy('name')
                ->get()
                ->each(function (Category $category) use ($sitemap) {
                    $sitemap->add(
                        Url::create(route('articles.category', $category->slug))
                            ->setLastModificationDate($category->updated_at)
                            ->setPriority(0.7)
                            ->setChangeFrequency('weekly')
                    );
                });

            // Tag yang memiliki artikel terbit
            Tag::whereHas('articles', function ($query) {
                $query->where('status', 'published');
            })
                ->orderBy('name')
                ->get()
                ->each(function (Tag $tag) use ($sitemap) {
                    $sitemap->add(
                        Url::create(route('tags.show', $tag->slug))
                            ->setLastModificationDate($tag->updated_at)
                            ->setPriority(0.5)
                            ->setChangeFrequency('weekly')
                    );
                });

            // Halaman statis yang sudah terbit
            Page::where('status', 'published')
                ->get()
                ->each(function (Page $page) use ($sitemap) {
                    $sitemap->add(
                        Url::create(route('page.show', $page->slug))
                            ->setLastModificationDate($page->updated_at)
                            ->setPriority(0.6)
                            ->setChangeFrequency('monthly')
                    );
                });

            return $sitemap->render();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
