<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Services\AINewsroomService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

    $this->category = Category::create([
        'name' => 'Politik',
        'slug' => 'politik',
        'color' => '#E41E2D',
    ]);

    $this->writer = User::factory()->create();
    $this->writer->assignRole('writer');

    $this->otherWriter = User::factory()->create();
    $this->otherWriter->assignRole('writer');

    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    $this->viewer = User::factory()->create();

    Storage::fake('public');
});

function sprint0Article(User $user, Category $category, array $overrides = []): Article
{
    return Article::create(array_merge([
        'title' => 'Judul Artikel Sprint 0',
        'slug' => 'judul-artikel-sprint-0-' . uniqid(),
        'content' => '<p>Konten awal artikel.</p>',
        'excerpt' => 'Ringkasan artikel awal.',
        'category_id' => $category->id,
        'status' => 'draft',
        'scheduled_at' => null,
        'location_short' => 'Waingapu',
        'is_breaking' => false,
        'user_id' => $user->id,
        'views' => 0,
    ], $overrides));
}

function sprint0UpdatePayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'title' => 'Judul Artikel Diperbarui',
        'content' => '<p>Konten artikel yang sudah diperbarui.</p>',
        'category_id' => $category->id,
        'location_short' => 'Waingapu',
        'status' => 'draft',
        'tags' => [],
    ], $overrides);
}

test('writer dapat mengubah draft miliknya sendiri', function () {
    $article = sprint0Article($this->writer, $this->category);

    $response = $this->actingAs($this->writer)->put(
        route('admin.articles.update', $article->slug),
        sprint0UpdatePayload($this->category, ['title' => 'Draft Saya Diperbarui'])
    );

    $response->assertRedirect(route('admin.articles.index'));
    $response->assertSessionHasNoErrors();

    $article->refresh();
    expect($article->title)->toBe('Draft Saya Diperbarui');
    expect($article->status)->toBe('draft');
    expect($article->content)->toContain('Konten artikel yang sudah diperbarui.');
});

test('writer gagal mengubah artikel milik penulis lain atau artikel terbit miliknya', function () {
    $otherDraft = sprint0Article($this->otherWriter, $this->category, ['title' => 'Milik Penulis Lain']);
    $ownPublished = sprint0Article($this->writer, $this->category, [
        'title' => 'Milik Saya Sudah Terbit',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);

    $this->actingAs($this->writer)
        ->put(route('admin.articles.update', $otherDraft->slug), sprint0UpdatePayload($this->category))
        ->assertForbidden();

    $this->actingAs($this->writer)
        ->put(route('admin.articles.update', $ownPublished->slug), sprint0UpdatePayload($this->category))
        ->assertForbidden();

    expect($otherDraft->fresh()->title)->toBe('Milik Penulis Lain');
    expect($ownPublished->fresh()->title)->toBe('Milik Saya Sudah Terbit');
    expect($ownPublished->fresh()->status)->toBe('published');
});

test('writer gagal menerbitkan artikel langsung atau mengubah breaking news', function () {
    $basePayload = [
        'title' => 'Upaya Terbit Langsung',
        'content' => '<p>Konten uji penerbitan langsung.</p>',
        'category_id' => $this->category->id,
        'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        'tags' => ['Politik'],
        'location_short' => 'Waingapu',
        'status' => 'published',
    ];

    $this->actingAs($this->writer)
        ->post(route('admin.articles.store'), $basePayload)
        ->assertForbidden();

    expect(Article::where('title', 'Upaya Terbit Langsung')->exists())->toBeFalse();

    $draft = sprint0Article($this->writer, $this->category);

    $this->actingAs($this->writer)
        ->put(route('admin.articles.update', $draft->slug), sprint0UpdatePayload($this->category, [
            'status' => 'published',
        ]))
        ->assertForbidden();

    expect($draft->fresh()->status)->toBe('draft');

    $this->actingAs($this->writer)
        ->put(route('admin.articles.update', $draft->slug), sprint0UpdatePayload($this->category, [
            'status' => 'draft',
            'is_breaking' => 1,
        ]))
        ->assertForbidden();

    expect($draft->fresh()->is_breaking)->toBeFalse();
});

test('writer gagal menghapus artikel yang sudah terbit', function () {
    $published = sprint0Article($this->writer, $this->category, [
        'title' => 'Artikel Terbit Tidak Boleh Dihapus Writer',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);

    $this->actingAs($this->writer)
        ->delete(route('admin.articles.destroy', $published->slug))
        ->assertForbidden();

    expect(Article::whereKey($published->id)->exists())->toBeTrue();
    expect($published->fresh()->deleted_at)->toBeNull();
});

test('editor, admin, dan super-admin memiliki kewenangan editorial sesuai hierarki', function (string $role) {
    $draft = sprint0Article($this->writer, $this->category, ['title' => 'Draft Untuk Redaksi']);
    $actor = match ($role) {
        'editor' => $this->editor,
        'admin' => $this->admin,
        'super-admin' => $this->superAdmin,
    };

    $this->actingAs($actor)
        ->put(route('admin.articles.update', $draft->slug), sprint0UpdatePayload($this->category, [
            'status' => 'published',
            'is_breaking' => 1,
        ]))
        ->assertRedirect(route('admin.articles.index'))
        ->assertSessionHasNoErrors();

    $draft->refresh();
    expect($draft->status)->toBe('published');
    expect($draft->is_breaking)->toBeTrue();

    $this->actingAs($actor)
        ->put(route('admin.articles.unpublish', $draft->slug))
        ->assertRedirect(route('admin.articles.index'));

    expect($draft->fresh()->status)->toBe('draft');

    $this->actingAs($actor)
        ->delete(route('admin.articles.destroy', $draft->slug))
        ->assertRedirect(route('admin.articles.index'));

    expect(Article::whereKey($draft->id)->exists())->toBeFalse();
})->with(['editor', 'admin', 'super-admin']);

test('writer tidak boleh unpublish dan pengguna tanpa role tidak boleh mengakses manajemen artikel', function () {
    $published = sprint0Article($this->writer, $this->category, [
        'title' => 'Artikel Terbit',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);

    $this->actingAs($this->writer)
        ->put(route('admin.articles.unpublish', $published->slug))
        ->assertForbidden();

    expect($published->fresh()->status)->toBe('published');

    $this->actingAs($this->viewer)
        ->get(route('admin.articles.index'))
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->get(route('admin.articles.create'))
        ->assertForbidden();

    expect(Route::has('admin.articles.show'))->toBeFalse();
});

test('konten artikel manual disanitasi dari payload XSS namun HTML sah dipertahankan', function () {
    $payload = '<p>Paragraf aman pertama.</p>'
        . '<script>alert("xss")</script>'
        . '<p onclick="alert(1)">Paragraf <strong>tebal</strong> dan <em>miring</em>.</p>'
        . '<p><a href="javascript:alert(2)" onmouseover="alert(3)">tautan jahat</a> '
        . '<a href="https://siletsumba.com/berita/aman" target="_blank">tautan aman</a></p>'
        . '<ul><li>Daftar satu</li><li>Daftar dua</li></ul>'
        . '<img src="https://siletsumba.com/foto.jpg" alt="Foto" onerror="alert(4)">'
        . '<iframe src="https://evil.test">fallback</iframe>'
        . '<p class="ql-align-center" style="color:red">Paragraf tengah</p>';

    $response = $this->actingAs($this->editor)->post(route('admin.articles.store'), [
        'title' => 'Artikel Uji Sanitasi XSS',
        'content' => $payload,
        'category_id' => $this->category->id,
        'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        'tags' => ['Politik'],
        'location_short' => 'Waingapu',
        'status' => 'published',
    ]);

    $response->assertRedirect(route('admin.articles.index'));
    $response->assertSessionHasNoErrors();

    $article = Article::where('title', 'Artikel Uji Sanitasi XSS')->firstOrFail();
    $content = $article->content;

    expect($content)->not->toContain('<script');
    expect($content)->not->toContain('onclick');
    expect($content)->not->toContain('onerror');
    expect($content)->not->toContain('onmouseover');
    expect($content)->not->toContain('javascript:');
    expect($content)->not->toContain('<iframe');
    expect($content)->not->toContain('style="color:red"');

    expect($content)->toContain('<p>Paragraf aman pertama.</p>');
    expect($content)->toContain('<strong>tebal</strong>');
    expect($content)->toContain('<em>miring</em>');
    expect($content)->toContain('href="https://siletsumba.com/berita/aman"');
    expect($content)->toContain('rel="noopener noreferrer"');
    expect($content)->toContain('<ul><li>Daftar satu</li>');
    expect($content)->toContain('src="https://siletsumba.com/foto.jpg"');
    expect($content)->toContain('class="ql-align-center"');

    expect($article->getFirstMedia('images'))->not->toBeNull();

    $this->get(route('articles.show', $article->slug))
        ->assertOk()
        ->assertDontSee('alert("xss")', false)
        ->assertDontSee('onerror="alert(4)"', false);
});

test('update artikel juga menyimpan hasil sanitasi dan menangani slug unik', function () {
    $existing = sprint0Article($this->admin, $this->category, [
        'title' => 'Judul Sudah Ada',
        'slug' => 'judul-sudah-ada',
    ]);
    $article = sprint0Article($this->writer, $this->category);

    $this->actingAs($this->editor)
        ->put(route('admin.articles.update', $article->slug), sprint0UpdatePayload($this->category, [
            'title' => 'Judul Sudah Ada',
            'content' => '<p>Aman</p><script>alert(5)</script><p onmouseenter="alert(6)">Isi</p>',
        ]))
        ->assertRedirect(route('admin.articles.index'))
        ->assertSessionHasNoErrors();

    $article->refresh();
    expect($article->slug)->not->toBe($existing->slug);
    expect($article->slug)->toStartWith('judul-sudah-ada-');
    expect($article->content)->not->toContain('<script');
    expect($article->content)->not->toContain('onmouseenter');
    expect($article->content)->toContain('<p>Aman</p>');
});

test('sanitasi AI Newsroom memakai filter terpusat yang sama', function () {
    $service = app(AINewsroomService::class);

    $clean = $service->sanitizeHtml(
        '<p>Judul AI</p><script>alert("ai")</script><img src="https://siletsumba.com/a.jpg" onerror="alert(1)">'
            . '<p><a href="data:text/html,<script>alert(1)</script>">tautan</a></p>'
    );

    expect($clean)->not->toContain('<script');
    expect($clean)->not->toContain('onerror');
    expect($clean)->not->toContain('data:text/html');
    expect($clean)->toContain('<p>Judul AI</p>');
    expect($clean)->toContain('src="https://siletsumba.com/a.jpg"');
});

test('upload SVG ditolak pada artikel dan logo pengaturan', function () {
    $svg = UploadedFile::fake()->createWithContent(
        'berbahaya.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script></svg>'
    );

    $this->actingAs($this->editor)->post(route('admin.articles.store'), [
        'title' => 'Artikel Dengan SVG',
        'content' => '<p>Konten artikel uji upload SVG.</p>',
        'category_id' => $this->category->id,
        'image' => $svg,
        'tags' => ['Politik'],
        'location_short' => 'Waingapu',
        'status' => 'draft',
    ])->assertSessionHasErrors('image');

    expect(Article::where('title', 'Artikel Dengan SVG')->exists())->toBeFalse();

    $logoSvg = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(3)</script></svg>'
    );

    $this->actingAs($this->admin)->post(route('admin.settings.update'), [
        'site_name' => 'Silet Sumba',
        'site_logo_url' => $logoSvg,
    ])->assertSessionHasErrors('site_logo_url');

    expect(Setting::where('key', 'site_logo_url')->first()?->hasMedia('site_logo_url') ?? false)->toBeFalse();
});

test('upload gambar raster valid diterima dan pengaturan whitelist menolak key asing', function () {
    $this->actingAs($this->editor)->post(route('admin.articles.store'), [
        'title' => 'Artikel Dengan Gambar Valid',
        'content' => '<p>Konten artikel dengan gambar valid.</p>',
        'category_id' => $this->category->id,
        'image' => UploadedFile::fake()->image('foto-valid.png', 640, 480),
        'tags' => ['Gambar Valid'],
        'location_short' => 'Waingapu',
        'status' => 'draft',
    ])->assertRedirect(route('admin.articles.index'))->assertSessionHasNoErrors();

    $article = Article::where('title', 'Artikel Dengan Gambar Valid')->firstOrFail();
    expect($article->getFirstMedia('images'))->not->toBeNull();
    expect(Tag::where('slug', 'gambar-valid')->exists())->toBeTrue();

    $this->actingAs($this->admin)->post(route('admin.settings.update'), [
        'site_name' => 'Silet Sumba Baru',
        'evil_key' => 'nilai berbahaya',
    ])->assertRedirect(route('admin.settings.index'));

    expect(Setting::where('key', 'site_name')->value('value'))->toBe('Silet Sumba Baru');
    expect(Setting::where('key', 'evil_key')->exists())->toBeFalse();
});

test('draft, scheduled, rejected, dan archived tidak dapat diakses lewat nextPart', function (string $status) {
    $article = sprint0Article($this->writer, $this->category, [
        'title' => 'Artikel Status ' . $status,
        'status' => $status,
        'scheduled_at' => $status === 'scheduled' ? now()->addDay() : null,
    ]);

    $this->get(route('articles.next_part', $article->slug))->assertNotFound();
    $this->get(route('articles.show', $article->slug))->assertNotFound();
})->with(['draft', 'scheduled', 'rejected', 'archived']);

test('artikel published tetap dapat diakses lewat nextPart dan halaman publik', function () {
    $article = sprint0Article($this->writer, $this->category, [
        'title' => 'Artikel Terbit Publik',
        'status' => 'published',
        'scheduled_at' => now(),
        'content' => '<p>Paragraf satu.</p><p>Paragraf dua.</p><p>Paragraf tiga.</p>',
    ]);

    $this->get(route('articles.next_part', $article->slug))->assertOk();
    $this->get(route('articles.show', $article->slug))->assertOk();
});

test('kategori yang masih memiliki artikel tidak terhapus dan artikel lama tetap aman', function () {
    $article = sprint0Article($this->admin, $this->category, [
        'title' => 'Artikel Di Kategori Terlindungi',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.categories.destroy', $this->category->slug))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('error');

    expect(Category::whereKey($this->category->id)->exists())->toBeTrue();
    expect(Article::whereKey($article->id)->exists())->toBeTrue();
    expect($article->fresh()->deleted_at)->toBeNull();

    // Proteksi model: delete langsung pun tidak menghapus kategori/artikel.
    $modelDeleteResult = $this->category->delete();
    expect($modelDeleteResult)->toBeFalse();
    expect(Category::whereKey($this->category->id)->exists())->toBeTrue();
    expect(Article::whereKey($article->id)->exists())->toBeTrue();

    // Proteksi database: FK category_id tidak lagi cascade.
    $categoryId = $this->category->id;
    expect(fn () => DB::table('categories')->where('id', $categoryId)->delete())
        ->toThrow(\Illuminate\Database\QueryException::class);
    expect(Article::whereKey($article->id)->exists())->toBeTrue();

    $emptyCategory = Category::create(['name' => 'Kategori Kosong', 'slug' => 'kategori-kosong']);
    $this->actingAs($this->admin)
        ->delete(route('admin.categories.destroy', $emptyCategory->slug))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect(Category::whereKey($emptyCategory->id)->exists())->toBeFalse();
});

test('sitemap mengembalikan HTTP 200 XML valid, hanya artikel terbit, dan cache terinvalidasi', function () {
    $published = sprint0Article($this->admin, $this->category, [
        'title' => 'Artikel Sitemap Terbit',
        'slug' => 'artikel-sitemap-terbit',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);
    $draft = sprint0Article($this->admin, $this->category, [
        'title' => 'Artikel Sitemap Draft',
        'slug' => 'artikel-sitemap-draft',
        'status' => 'draft',
    ]);
    $page = Page::create([
        'title' => 'Halaman Sitemap',
        'slug' => 'halaman-sitemap',
        'content' => '<p>Halaman statis.</p>',
        'status' => 'published',
        'show_in_footer' => false,
    ]);

    $first = $this->get('/sitemap.xml');
    $first->assertOk();
    $first->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = $first->getContent();
    expect(simplexml_load_string($xml))->not->toBeFalse();
    expect($xml)->toContain($published->slug);
    expect($xml)->toContain($page->slug);
    expect($xml)->not->toContain($draft->slug);

    $newArticle = sprint0Article($this->admin, $this->category, [
        'title' => 'Artikel Baru Setelah Cache',
        'slug' => 'artikel-baru-setelah-cache',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);
    $newPage = Page::create([
        'title' => 'Halaman Baru Setelah Cache',
        'slug' => 'halaman-baru-setelah-cache',
        'content' => '<p>Halaman baru.</p>',
        'status' => 'published',
        'show_in_footer' => false,
    ]);

    $second = $this->get('/sitemap.xml');
    $second->assertOk();
    expect($second->getContent())->toContain($newArticle->slug);
    expect($second->getContent())->toContain($newPage->slug);
});

test('homepage tetap HTTP 200 tanpa setting logo dan memakai fallback yang tersedia', function () {
    Setting::query()->delete();

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('images/logo-fallback.png');
    $response->assertSee('favicon.ico');
    $response->assertSee('images/og-default.png');
    $response->assertDontSee('application/ld+json', false);
    $response->assertDontSee('og:image" content=""', false);
});

test('preview artikel dibatasi untuk pemilik draft dan redaksi', function () {
    $ownDraft = sprint0Article($this->writer, $this->category, ['title' => 'Draft Preview Sendiri']);
    $otherDraft = sprint0Article($this->otherWriter, $this->category, ['title' => 'Draft Preview Orang Lain']);

    $this->actingAs($this->writer)
        ->get(route('admin.articles.preview', $ownDraft->slug))
        ->assertOk();

    $this->actingAs($this->writer)
        ->get(route('admin.articles.preview', $otherDraft->slug))
        ->assertForbidden();

    $this->actingAs($this->editor)
        ->get(route('admin.articles.preview', $otherDraft->slug))
        ->assertOk();
});

test('mass delete artikel hanya untuk redaksi', function () {
    $writerDraft = sprint0Article($this->writer, $this->category, ['title' => 'Draft Mass Delete']);
    $otherArticle = sprint0Article($this->otherWriter, $this->category, ['title' => 'Artikel Mass Delete']);

    $this->actingAs($this->writer)
        ->delete(route('admin.articles.destroy.mass'), [
            'selected_articles' => [$writerDraft->slug, $otherArticle->slug],
        ])
        ->assertForbidden();

    expect(Article::whereKey($writerDraft->id)->exists())->toBeTrue();
    expect(Article::whereKey($otherArticle->id)->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->delete(route('admin.articles.destroy.mass'), [
            'selected_articles' => [$otherArticle->slug],
        ])
        ->assertRedirect(route('admin.articles.index'));

    expect(Article::whereKey($otherArticle->id)->exists())->toBeFalse();
});

test('konten halaman statis juga disanitasi dari XSS', function () {
    $this->actingAs($this->admin)->post(route('admin.pages.store'), [
        'title' => 'Halaman Uji Sanitasi',
        'content' => '<h2>Judul Halaman</h2><p>Isi halaman.</p><script>alert("page")</script>'
            . '<p onclick="alert(1)"><a href="javascript:alert(2)">tautan</a></p>',
        'status' => 'published',
        'show_in_footer' => 0,
    ])->assertRedirect(route('admin.pages.index'))->assertSessionHasNoErrors();

    $page = Page::where('title', 'Halaman Uji Sanitasi')->firstOrFail();

    expect($page->content)->toContain('<h2>Judul Halaman</h2>');
    expect($page->content)->toContain('<p>Isi halaman.</p>');
    expect($page->content)->not->toContain('<script');
    expect($page->content)->not->toContain('onclick');
    expect($page->content)->not->toContain('javascript:');
});

test('halaman artikel memakai meta aman saat logo belum diatur', function () {
    Setting::query()->delete();
    $article = sprint0Article($this->admin, $this->category, [
        'title' => 'Artikel Meta Tanpa Logo',
        'status' => 'published',
        'scheduled_at' => now(),
    ]);

    $response = $this->get(route('articles.show', $article->slug));

    $response->assertOk();
    $response->assertSee('images/logo-fallback.png');
    $response->assertSee('images/og-default.png');
    $response->assertSee('application/ld+json', false);
    $response->assertDontSee('href=""', false);
});
