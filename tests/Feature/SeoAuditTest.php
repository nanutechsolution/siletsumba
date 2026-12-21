<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->category = Category::create([
        'name' => 'Politik',
        'slug' => 'politik',
        'color' => '#E41E2D',
    ]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

function seoArticle(User $user, Category $category, array $overrides = []): Article
{
    return Article::create(array_merge([
        'title' => 'Judul Artikel SEO',
        'slug' => 'judul-artikel-seo-' . uniqid(),
        'content' => '<p>Paragraf pertama berita Sumba.</p><p>Paragraf kedua berita Sumba.</p>',
        'excerpt' => 'Ringkasan berita Sumba untuk pengujian SEO.',
        'category_id' => $category->id,
        'status' => 'published',
        'scheduled_at' => now(),
        'location_short' => 'Waingapu',
        'is_breaking' => false,
        'user_id' => $user->id,
        'views' => 0,
    ], $overrides));
}

test('halaman 404 mengembalikan noindex, tanpa canonical, dan tidak membocorkan metadata artikel', function () {
    seoArticle($this->admin, $this->category, [
        'title' => 'Judul Rahasia Tidak Boleh Bocor',
        'slug' => 'judul-rahasia',
        'views' => 99999,
    ]);

    $response = $this->get('/berita/tidak-ada-slug-xyz');

    $response->assertNotFound();
    $response->assertSee('<meta name="robots" content="noindex, follow">', false);
    $response->assertDontSee('<link rel="canonical"', false);

    $html = $response->getContent();
    preg_match('/<title>(.*?)<\/title>/s', $html, $titleMatches);
    expect($titleMatches[1] ?? '')->toContain('Halaman tidak tersedia');
    expect($titleMatches[1] ?? '')->not->toContain('Judul Rahasia Tidak Boleh Bocor');

    preg_match('/<meta name="description" content="(.*?)">/s', $html, $descriptionMatches);
    expect($descriptionMatches[1] ?? '')->not->toContain('Judul Rahasia Tidak Boleh Bocor');
});

test('halaman pencarian memakai judul dinamis, noindex, dan tanpa canonical', function () {
    seoArticle($this->admin, $this->category, [
        'title' => 'Berita Sumba Terkini',
        'slug' => 'berita-sumba-terkini',
    ]);

    $this->get('/search')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertSee('Pencarian berita');

    $response = $this->get('/search?q=sumba');
    $response->assertOk();
    $response->assertSee('<meta name="robots" content="noindex, follow">', false);
    $response->assertDontSee('<link rel="canonical"', false);
    $response->assertSee('Hasil pencarian: sumba');
    $response->assertSee('Berita Sumba Terkini');
});

test('canonical halaman berpaginasi mempertahankan parameter page', function () {
    foreach (range(1, 12) as $index) {
        seoArticle($this->admin, $this->category, [
            'title' => 'Artikel Halaman ' . $index,
            'slug' => 'artikel-halaman-' . $index,
        ]);
    }

    $this->get('/?page=2')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="' . url('/') . '?page=2">', false);

    $this->get('/kategori/politik?page=2')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="' . route('articles.category', 'politik') . '?page=2">', false);

    $tag = Tag::create(['name' => 'Sumba', 'slug' => 'sumba']);

    foreach (Article::all() as $article) {
        $article->tags()->attach($tag->id);
    }

    $this->get('/tags/sumba?page=2')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="' . route('tags.show', 'sumba') . '?page=2">', false);
});

test('kategori dan tag kosong noindex serta tidak masuk sitemap', function () {
    $emptyCategory = Category::create(['name' => 'Kosong', 'slug' => 'kosong', 'color' => '#000000']);
    $activeTag = Tag::create(['name' => 'Aktif', 'slug' => 'aktif']);
    $emptyTag = Tag::create(['name' => 'Sepi', 'slug' => 'sepi']);
    $article = seoArticle($this->admin, $this->category, [
        'title' => 'Artikel Tag Aktif',
        'slug' => 'artikel-tag-aktif',
    ]);
    $article->tags()->attach($activeTag->id);

    $this->get('/kategori/' . $emptyCategory->slug)
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    $this->get('/kategori/' . $this->category->slug)
        ->assertOk()
        ->assertSee('index, follow');

    $this->get('/tags/' . $emptyTag->slug)
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    $sitemap = $this->get('/sitemap.xml');
    $sitemap->assertOk();
    $xml = $sitemap->getContent();

    expect($xml)->toContain('/kategori/politik');
    expect($xml)->not->toContain('/kategori/kosong');
    expect($xml)->toContain('/tags/aktif');
    expect($xml)->not->toContain('/tags/sepi');

    // Cache sitemap ikut terinvalidasi saat tag baru disimpan.
    $newTag = Tag::create(['name' => 'Baru', 'slug' => 'baru']);
    $article->tags()->attach($newTag->id);
    $article->touch();

    expect($this->get('/sitemap.xml')->getContent())->toContain('/tags/baru');
});

test('halaman artikel memakai lang id, schema NewsArticle, dan tanpa URL penulis mati', function () {
    $article = seoArticle($this->admin, $this->category, [
        'title' => 'Berita Utama Sumba',
        'slug' => 'berita-utama-sumba',
        'excerpt' => 'Ringkasan berita utama Sumba hari ini.',
    ]);
    $tag = Tag::create(['name' => 'Budaya', 'slug' => 'budaya']);
    $article->tags()->attach($tag->id);

    $response = $this->get('/berita/' . $article->slug);
    $response->assertOk();
    $response->assertSee('<html lang="id"', false);
    $response->assertSee('<meta property="og:locale" content="id_ID">', false);
    $response->assertDontSee('/penulis/', false);
    $response->assertDontSee('"url": "' . url('/redaksi') . '"', false);

    $html = $response->getContent();
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    expect($matches[1] ?? '')->not->toBeEmpty();

    $schema = json_decode($matches[1], true);
    expect($schema['@type'])->toBe('NewsArticle');
    expect($schema['mainEntityOfPage']['@id'])->toBe(route('articles.show', $article->slug));
    expect($schema['author']['name'])->toBe($this->admin->name);
    expect($schema['publisher']['logo']['width'] ?? null)->toBeInt();
    expect($schema['publisher']['logo']['height'] ?? null)->toBeInt();
    expect($schema['articleSection'])->toBe('Politik');
    expect($schema['inLanguage'])->toBe('id-ID');
});

test('halaman utama dan arsip memiliki h1 serta artikel memiliki berita terkait', function () {
    $article = seoArticle($this->admin, $this->category, [
        'title' => 'Artikel Pertama',
        'slug' => 'artikel-pertama',
    ]);
    $other = seoArticle($this->admin, $this->category, [
        'title' => 'Artikel Kedua',
        'slug' => 'artikel-kedua',
    ]);

    $this->get('/')->assertOk()->assertSee('<h1', false);
    $this->get('/kategori/politik')->assertOk()->assertSee('<h1', false);

    $tag = Tag::create(['name' => 'Lokal', 'slug' => 'lokal']);
    $article->tags()->attach($tag->id);

    $this->get('/tags/lokal')->assertOk()->assertSee('<h1', false);

    $this->get('/berita/' . $article->slug)
        ->assertOk()
        ->assertSee('Berita terkait')
        ->assertSee($other->title);
});

test('next part mengirim header X-Robots-Tag noindex', function () {
    $article = seoArticle($this->admin, $this->category, [
        'title' => 'Artikel Bertahap',
        'slug' => 'artikel-bertahap',
    ]);

    $this->get('/artikel/' . $article->slug . '/next')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow');
});

test('robots.txt memuat sitemap dan melarang area admin', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain('Sitemap: https://siletsumba.com/sitemap.xml');
    expect($robots)->toContain('Disallow: /admin');
    expect($robots)->toContain('Disallow: /artikel/*/next');
});

test('perubahan slug artikel, kategori, tag, dan halaman membuat redirect 301', function () {
    $article = seoArticle($this->admin, $this->category, [
        'title' => 'Judul Lama',
        'slug' => 'judul-lama',
    ]);

    $payload = [
        'title' => 'Judul Baru',
        'content' => '<p>Konten artikel yang sudah diperbarui.</p>',
        'category_id' => $this->category->id,
        'location_short' => 'Waingapu',
        'status' => 'published',
        'tags' => [],
    ];

    $this->actingAs($this->admin)
        ->put(route('admin.articles.update', $article->slug), $payload)
        ->assertRedirect(route('admin.articles.index'));

    expect($article->fresh()->slug)->toBe('judul-baru');

    $this->get('/berita/judul-lama')
        ->assertStatus(301)
        ->assertRedirect('/berita/judul-baru');

    // Rantai redirect diruntuhkan ke tujuan akhir.
    $this->actingAs($this->admin)
        ->put(route('admin.articles.update', 'judul-baru'), array_merge($payload, ['title' => 'Judul Final']))
        ->assertRedirect(route('admin.articles.index'));

    expect($article->fresh()->slug)->toBe('judul-final');

    $this->get('/berita/judul-lama')->assertStatus(301)->assertRedirect('/berita/judul-final');
    $this->get('/berita/judul-baru')->assertStatus(301)->assertRedirect('/berita/judul-final');

    // Target draft tidak boleh di-redirect.
    $article->fresh()->update(['status' => 'draft']);
    $this->get('/berita/judul-lama')->assertNotFound();

    // Kategori
    $this->actingAs($this->admin)
        ->put(route('admin.categories.update', $this->category->slug), [
            'name' => 'Politik Sumba',
            'color' => '#E41E2D',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $this->get('/kategori/politik')->assertStatus(301)->assertRedirect('/kategori/politik-sumba');

    // Tag
    $tag = Tag::create(['name' => 'Lama', 'slug' => 'lama']);
    $this->actingAs($this->admin)
        ->put(route('admin.tags.update', $tag->id), ['name' => 'Tag Baru'])
        ->assertRedirect(route('admin.tags.index'));

    $this->get('/tags/lama')->assertStatus(301)->assertRedirect('/tags/tag-baru');

    // Halaman statis
    $page = Page::create([
        'title' => 'Halaman Lama',
        'slug' => 'halaman-lama',
        'content' => '<p>Isi halaman lama.</p>',
        'status' => 'published',
        'show_in_footer' => false,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.pages.update', $page->id), [
            'title' => 'Halaman Baru',
            'content' => '<p>Isi halaman baru.</p>',
            'status' => 'published',
            'show_in_footer' => 0,
        ])
        ->assertRedirect(route('admin.pages.index'));

    $this->get('/page/halaman-lama')->assertStatus(301)->assertRedirect('/page/halaman-baru');
});
