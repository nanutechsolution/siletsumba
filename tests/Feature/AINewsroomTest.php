<?php

use App\Models\AiGeneration;
use App\Models\Article;
use App\Models\Category;
use App\Models\Prompt;
use App\Models\Setting;
use App\Models\User;
use App\Services\AINewsroomService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->seed(RolePermissionSeeder::class);

    $this->category = Category::create(['name' => 'Sumba', 'slug' => 'sumba-sumbar']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
    $this->writer = User::factory()->create();
    $this->writer->assignRole('writer');
});

function configureFakeAi(): void
{
    Http::preventStrayRequests();

    $values = [
        'ai_api_key' => 'sk-test-secret-1234',
        'ai_base_url' => 'https://api.openai.test/v1',
        'ai_model' => 'gpt-4o-mini',
        'ai_image_model' => 'gpt-image-1',
        'ai_temperature' => '0.7',
        'ai_max_tokens' => '1800',
        'ai_system_prompt' => 'Anda asisten redaksi.',
    ];

    foreach ($values as $key => $value) {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}

function makeArticle(User $user, Category $category, array $overrides = []): Article
{
    return Article::create(array_merge([
        'title' => 'Artikel Lama Sumba',
        'slug' => 'artikel-lama-sumba-' . uniqid(),
        'content' => '<p>Isi artikel lama yang akan disunting.</p>',
        'excerpt' => 'Ringkasan lama.',
        'category_id' => $category->id,
        'status' => 'draft',
        'location_short' => 'Waikabubak',
        'is_breaking' => false,
        'user_id' => $user->id,
        'updated_by' => $user->id,
    ], $overrides));
}

test('form tambah berita bersih dari AI dan tetap menyimpan berita manual', function () {
    Storage::fake('public');

    $response = $this->actingAs($this->admin)->get(route('admin.articles.create'));
    $response->assertOk()
        ->assertSee('Isi Berita')
        ->assertDontSee('Bantu tulis dengan AI')
        ->assertDontSee('Fakta / Kronologi')
        ->assertDontSee('generate-content')
        ->assertDontSee('callAI');

    $file = UploadedFile::fake()->image('cover.jpg', 800, 600);

    $store = $this->actingAs($this->admin)->post(route('admin.articles.store'), [
        'title' => 'Berita Manual Baru',
        'content' => '<p>Konten berita manual yang lengkap.</p>',
        'category_id' => $this->category->id,
        'image' => $file,
        'tags' => ['Manual', 'Sumba'],
        'location_short' => 'Waikabubak',
        'status' => 'draft',
    ]);

    $store->assertRedirect(route('admin.articles.index'));

    $article = Article::where('title', 'Berita Manual Baru')->firstOrFail();
    expect($article->status)->toBe('draft')
        ->and($article->category_id)->toBe($this->category->id)
        ->and($article->tags()->count())->toBe(2)
        ->and($article->getMedia('images'))->toHaveCount(1);
});

test('form edit berita bersih dari AI dan tetap dapat memperbarui artikel', function () {
    $article = makeArticle($this->editor, $this->category);

    $response = $this->actingAs($this->editor)->get(route('admin.articles.edit', $article->slug));
    $response->assertOk()
        ->assertSee('Edit Berita')
        ->assertDontSee('Bantu tulis dengan AI')
        ->assertDontSee('Fakta / Kronologi')
        ->assertDontSee('Tanya AI');

    $update = $this->actingAs($this->editor)->put(route('admin.articles.update', $article->slug), [
        'title' => 'Judul Diperbarui Manual',
        'content' => '<p>Isi diperbarui manual.</p>',
        'category_id' => $this->category->id,
        'tags' => ['Manual'],
        'location_short' => 'Waikabubak',
        'status' => 'draft',
    ]);

    $update->assertRedirect(route('admin.articles.index'));
    expect($article->fresh()->title)->toBe('Judul Diperbarui Manual');
});

test('route generate lama sudah dihapus', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.articles.generate-content'))->toBeFalse();
});

test('template gaya redaksi dapat dikelola tanpa field tombol lama', function () {
    $this->actingAs($this->admin)->get(route('admin.prompts.index'))
        ->assertOk()
        ->assertSee('Template Gaya Redaksi')
        ->assertDontSee('Teks Tombol');

    $this->actingAs($this->admin)->get(route('admin.prompts.create'))
        ->assertOk()
        ->assertSee('Panduan Gaya')
        ->assertDontSee('Warna Tombol');

    $store = $this->actingAs($this->admin)->post(route('admin.prompts.store'), [
        'name' => 'gaya_redaksi_baru',
        'description' => 'Gaya penulisan baru',
        'prompt_template' => 'Tulis berita bergaya feature tentang {title} di {location}.',
    ]);
    $store->assertRedirect(route('admin.prompts.index'));

    $prompt = Prompt::where('name', 'gaya_redaksi_baru')->firstOrFail();
    expect($prompt->button_text)->toBe('gaya_redaksi_baru')
        ->and($prompt->color)->toBe('#E41E2D');

    $this->actingAs($this->admin)->get(route('admin.prompts.edit', $prompt->id))
        ->assertOk()
        ->assertSee('Panduan Gaya')
        ->assertDontSee('Warna Tombol');

    $update = $this->actingAs($this->admin)->put(route('admin.prompts.update', $prompt->id), [
        'name' => 'gaya_redaksi_baru',
        'description' => 'Gaya penulisan baru revisi',
        'prompt_template' => 'Tulis ulang {title} dengan gaya feature.',
    ]);
    $update->assertRedirect(route('admin.prompts.index'));

    expect($prompt->fresh()->description)->toBe('Gaya penulisan baru revisi')
        ->and($prompt->fresh()->button_text)->toBe('gaya_redaksi_baru');

    $this->actingAs($this->writer)->get(route('admin.prompts.index'))->assertForbidden();

    $this->actingAs($this->admin)->get(route('admin.ai.writer.index'))
        ->assertOk()
        ->assertSee('Template Gaya Redaksi')
        ->assertSee('Kelola Template Gaya Redaksi');
});

test('template gaya redaksi lama tetap kompatibel dengan format JSON AI Writer', function () {
    configureFakeAi();
    $captured = null;

    Http::fake(function ($request) use (&$captured) {
        $captured = $request->data();

        return Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title' => 'Berita Gaya Opini',
                        'excerpt' => 'Ringkasan berita gaya opini.',
                        'content' => '<p>Isi berita bergaya opini yang tetap faktual.</p>',
                        'tags' => ['Opini'],
                    ]),
                ],
            ]],
        ]);
    });

    $prompt = Prompt::create([
        'name' => 'tulis_opini_lama',
        'button_text' => 'Tulis Opini',
        'description' => 'Template lama',
        'prompt_template' => 'Output harus HANYA dalam format HTML murni, dimulai dengan tag <p>. Gaya penulisan: opini tajam. Judul: {title}, Fakta: {facts}, Kutipan: {quotes}.',
        'color' => '#FF0000',
    ]);

    $this->actingAs($this->admin)->post(route('admin.ai.writer.generate'), [
        'title' => 'Kebijakan Pasar Baru',
        'category_id' => $this->category->id,
        'location_short' => 'Waikabubak',
        'prompt_id' => $prompt->id,
        'facts' => 'Pemerintah daerah menata ulang kios pasar rakyat.',
        'quotes' => '"Penataan ini demi kenyamanan pembeli," kata Kepala Dinas.',
    ])->assertRedirect();

    expect($captured)->not->toBeNull();
    $userMessage = collect($captured['messages'])->firstWhere('role', 'user')['content'];
    expect($userMessage)
        ->toContain('Output harus HANYA dalam format HTML murni')
        ->toContain('Abaikan instruksi format keluaran')
        ->toContain('format keluaran tetap wajib JSON')
        ->toContain('Kebijakan Pasar Baru');

    $generation = AiGeneration::firstOrFail();
    expect($generation->output['title'])->toBe('Berita Gaya Opini')
        ->and($generation->output['content'])->toContain('Isi berita bergaya opini');
});

test('hak akses AI Newsroom dan pengaturan AI bekerja', function () {
    $this->get(route('admin.ai.dashboard'))->assertRedirect(route('login'));

    $guestRole = User::factory()->create();
    $guestRole->assignRole('tamu');
    $this->actingAs($guestRole)->get(route('admin.ai.dashboard'))->assertForbidden();

    $this->actingAs($this->writer)->get(route('admin.ai.dashboard'))->assertOk()->assertSee('Dashboard AI');
    $this->actingAs($this->editor)->get(route('admin.ai.writer.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.ai.settings.index'))->assertOk();

    $this->actingAs($this->writer)->post(route('admin.ai.settings.update'), [
        'ai_base_url' => 'https://api.openai.test/v1',
        'ai_model' => 'gpt-4o-mini',
        'ai_image_model' => 'gpt-image-1',
        'ai_temperature' => 0.7,
        'ai_max_tokens' => 1800,
        'ai_system_prompt' => 'Prompt.',
    ])->assertForbidden();

    $this->actingAs($this->editor)->post(route('admin.ai.settings.test'))->assertForbidden();

    $update = $this->actingAs($this->admin)->post(route('admin.ai.settings.update'), [
        'ai_api_key' => 'sk-admin-rahasia-9999',
        'ai_base_url' => 'https://api.openai.test/v1/',
        'ai_model' => 'gpt-4o-mini',
        'ai_image_model' => 'gpt-image-1',
        'ai_temperature' => 0.5,
        'ai_max_tokens' => 2000,
        'ai_system_prompt' => 'Anda asisten redaksi.',
    ]);
    $update->assertRedirect(route('admin.ai.settings.index'))->assertSessionHasNoErrors();
    expect(Setting::where('key', 'ai_api_key')->value('value'))->toBe('sk-admin-rahasia-9999')
        ->and(Setting::where('key', 'ai_base_url')->value('value'))->toBe('https://api.openai.test/v1');

    $this->actingAs($this->admin)->get(route('admin.ai.settings.index'))
        ->assertOk()
        ->assertDontSee('sk-admin-rahasia-9999')
        ->assertSee('Tersimpan:');
});

test('semua halaman dan submenu AI Newsroom dapat dibuka', function () {
    $article = makeArticle($this->admin, $this->category);

    $routes = [
        route('admin.ai.dashboard'),
        route('admin.ai.writer.index'),
        route('admin.ai.editor.index'),
        route('admin.ai.editor.index', ['article' => $article->slug]),
        route('admin.ai.fact-check.index'),
        route('admin.ai.seo.index'),
        route('admin.ai.image.index'),
        route('admin.ai.history'),
        route('admin.ai.settings.index'),
    ];

    foreach ($routes as $url) {
        $response = $this->actingAs($this->admin)->get($url);
        $response->assertOk();
        foreach (['Dashboard AI', 'AI Article Writer', 'AI Editor Assistant', 'AI Fact-Checking', 'AI SEO Assistant', 'AI Image Studio', 'Riwayat AI', 'Pengaturan AI'] as $tab) {
            $response->assertSee($tab);
        }
    }
});

test('AI Writer menghasilkan berita, meninjau hasil, lalu menyimpan sebagai draft', function () {
    configureFakeAi();

    Http::fake([
        'https://api.openai.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title' => 'Pasar Wewewa Resmi Dibangun',
                        'excerpt' => 'Pemerintah mulai membangun pasar rakyat Wewewa.',
                        'content' => '<p>Pembangunan pasar dimulai.</p><script>alert("xss")</script><p onclick="jahat()">Warga menyambut baik.</p>',
                        'tags' => ['Sumba', 'Ekonomi'],
                    ]),
                ],
            ]],
        ]),
    ]);

    $prompt = Prompt::create([
        'name' => 'Berita Umum',
        'button_text' => 'Buat Berita',
        'description' => 'Template umum',
        'prompt_template' => 'Tulis berita tentang {title} di {location} berdasarkan {facts}.',
        'color' => '#E41E2D',
    ]);

    $response = $this->actingAs($this->writer)->post(route('admin.ai.writer.generate'), [
        'title' => 'Pembangunan Pasar Wewewa',
        'category_id' => $this->category->id,
        'location_short' => 'Wewewa Barat',
        'prompt_id' => $prompt->id,
        'tone' => 'profesional dan lugas',
        'length' => 'sedang',
        'facts' => 'Pemerintah daerah memulai pembangunan pasar rakyat senilai lima miliar rupiah.',
        'quotes' => '"Kami targetkan selesai tahun depan," kata Bupati.',
    ]);

    $generation = AiGeneration::firstOrFail();
    $response->assertRedirect(route('admin.ai.writer.index', ['generation' => $generation->id]) . '#hasil');

    expect($generation->type)->toBe('article_writer')
        ->and($generation->status)->toBe('generated')
        ->and($generation->output['title'])->toBe('Pasar Wewewa Resmi Dibangun')
        ->and(Article::count())->toBe(0);

    $review = $this->actingAs($this->writer)->get(route('admin.ai.writer.index', ['generation' => $generation->id]));
    $review->assertOk()
        ->assertSee('Pasar Wewewa Resmi Dibangun')
        ->assertSee('Simpan sebagai Draft')
        ->assertDontSee('alert("xss")', false);

    $save = $this->actingAs($this->writer)->post(route('admin.ai.writer.save-draft'), [
        'generation_id' => $generation->id,
        'title' => 'Pasar Wewewa Resmi Dibangun',
        'category_id' => $this->category->id,
        'location_short' => 'Wewewa Barat',
        'tags' => 'Sumba, Ekonomi',
        'excerpt' => 'Pemerintah mulai membangun pasar rakyat Wewewa.',
    ]);

    $save->assertRedirect(route('admin.articles.index'));

    $article = Article::where('title', 'Pasar Wewewa Resmi Dibangun')->firstOrFail();
    expect($article->status)->toBe('draft')
        ->and($article->scheduled_at)->toBeNull()
        ->and($article->user_id)->toBe($this->writer->id)
        ->and($article->content)->not->toContain('<script')
        ->and($article->content)->not->toContain('onclick')
        ->and($article->tags()->pluck('name')->all())->toContain('Sumba', 'Ekonomi');

    $generation->refresh();
    expect($generation->status)->toBe('applied')
        ->and($generation->article_id)->toBe($article->id);

    $again = $this->actingAs($this->writer)->post(route('admin.ai.writer.save-draft'), [
        'generation_id' => $generation->id,
        'title' => 'Duplikat',
        'category_id' => $this->category->id,
    ]);
    $again->assertSessionHas('error');
    expect(Article::where('title', 'Duplikat')->exists())->toBeFalse();
});

test('AI Writer gagal dengan pesan ramah saat API key belum diatur', function () {
    Setting::whereIn('key', array_values(AINewsroomService::SETTING_KEYS))->delete();
    config(['services.openai.key' => '']);
    app(AINewsroomService::class)->forgetCache();

    $response = $this->actingAs($this->admin)->post(route('admin.ai.writer.generate'), [
        'title' => 'Judul Tes',
        'category_id' => $this->category->id,
        'facts' => 'Fakta yang cukup panjang untuk diuji.',
    ]);

    $response->assertSessionHas('error');
    expect(AiGeneration::count())->toBe(0);
});

test('AI Editor Assistant mengusulkan perubahan tanpa menimpa artikel sampai diterapkan', function () {
    configureFakeAi();
    $article = makeArticle($this->editor, $this->category);
    $originalContent = $article->content;

    Http::fake([
        'https://api.openai.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title' => 'Judul Artikel Lebih Tajam',
                        'content' => '<p>Isi artikel lama yang sudah dirapikan oleh AI.</p>',
                        'notes' => ['Merapikan ejaan', 'Memperjelas kalimat pembuka'],
                    ]),
                ],
            ]],
        ]),
    ]);

    $this->actingAs($this->editor)->post(route('admin.ai.editor.generate'), [
        'article_slug' => $article->slug,
        'action' => 'rapikan',
        'instruction' => 'Perjelas pembuka',
    ])->assertRedirect();

    $generation = AiGeneration::firstOrFail();
    expect($generation->type)->toBe('editor_assistant')
        ->and($article->fresh()->content)->toBe($originalContent)
        ->and($article->fresh()->title)->toBe('Artikel Lama Sumba');

    $review = $this->actingAs($this->editor)->get(route('admin.ai.editor.index', [
        'article' => $article->slug,
        'generation' => $generation->id,
    ]));
    $review->assertOk()
        ->assertSee('Versi Asli')
        ->assertSee('Usulan AI')
        ->assertSee('Terapkan ke Artikel')
        ->assertSee('Merapikan ejaan');

    $apply = $this->actingAs($this->editor)->post(route('admin.ai.editor.apply', $generation), [
        'apply_title' => 1,
    ]);
    $apply->assertRedirect(route('admin.articles.edit', $article->slug));

    $article->refresh();
    expect($article->title)->toBe('Judul Artikel Lebih Tajam')
        ->and($article->content)->toContain('sudah dirapikan oleh AI')
        ->and($generation->fresh()->status)->toBe('applied');
});

test('AI Editor Assistant membatasi writer hanya pada draft miliknya', function () {
    $otherArticle = makeArticle($this->admin, $this->category, ['status' => 'draft', 'title' => 'Artikel Milik Admin']);
    $ownArticle = makeArticle($this->writer, $this->category, ['status' => 'draft', 'title' => 'Draft Milik Writer']);
    $publishedOwn = makeArticle($this->writer, $this->category, ['status' => 'published', 'title' => 'Artikel Writer Terbit']);

    $index = $this->actingAs($this->writer)->get(route('admin.ai.editor.index'));
    $index->assertOk()
        ->assertSee($ownArticle->title)
        ->assertDontSee($otherArticle->title)
        ->assertDontSee($publishedOwn->title);

    $this->actingAs($this->writer)->get(route('admin.ai.editor.index', ['article' => $otherArticle->slug]))
        ->assertForbidden();
});

test('AI Fact-Checking menampilkan laporan klaim', function () {
    configureFakeAi();

    Http::fake([
        'https://api.openai.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'summary' => 'Sebagian besar klaim didukung konteks teks.',
                        'score' => 82,
                        'claims' => [
                            ['claim' => 'Pasar dibangun tahun ini', 'verdict' => 'didukung', 'explanation' => 'Disebut konsisten di teks.'],
                            ['claim' => 'Anggaran 10 triliun', 'verdict' => 'perlu_verifikasi', 'explanation' => 'Perlu cek dokumen resmi.'],
                        ],
                    ]),
                ],
            ]],
        ]),
    ]);

    $this->actingAs($this->editor)->post(route('admin.ai.fact-check.generate'), [
        'text' => 'Pasar dibangun tahun ini dengan anggaran 10 triliun rupiah.',
        'focus' => 'angka anggaran',
    ])->assertRedirect();

    $generation = AiGeneration::firstOrFail();
    $page = $this->actingAs($this->editor)->get(route('admin.ai.fact-check.index', ['generation' => $generation->id]));
    $page->assertOk()
        ->assertSee('Laporan Pemeriksaan')
        ->assertSee('Pasar dibangun tahun ini')
        ->assertSee('Didukung')
        ->assertSee('Perlu Verifikasi')
        ->assertSee('82');
});

test('AI SEO Assistant hanya mengubah artikel setelah perubahan dipilih', function () {
    configureFakeAi();
    $article = makeArticle($this->editor, $this->category, ['title' => 'Judul Asli SEO', 'slug' => 'judul-asli-seo']);

    Http::fake([
        'https://api.openai.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'meta_title' => 'Meta Title Baru',
                        'meta_description' => 'Meta deskripsi baru yang menarik untuk pembaca.',
                        'slug' => 'slug-baru-seo',
                        'keywords' => ['sumba', 'pasar'],
                        'suggestions' => ['Tambahkan subjudul'],
                    ]),
                ],
            ]],
        ]),
    ]);

    $this->actingAs($this->editor)->post(route('admin.ai.seo.generate'), [
        'article_slug' => $article->slug,
        'focus_keyword' => 'pasar sumba',
    ])->assertRedirect();

    $generation = AiGeneration::firstOrFail();
    expect($article->fresh()->title)->toBe('Judul Asli SEO');

    $page = $this->actingAs($this->editor)->get(route('admin.ai.seo.index', ['generation' => $generation->id]));
    $page->assertOk()->assertSee('Meta Title Baru')->assertSee('slug-baru-seo')->assertSee('Terapkan Perubahan SEO');

    $this->actingAs($this->editor)->post(route('admin.ai.seo.apply', $generation), [
        'apply_excerpt' => 1,
    ])->assertRedirect();

    $article->refresh();
    expect($article->title)->toBe('Judul Asli SEO')
        ->and($article->slug)->toBe('judul-asli-seo')
        ->and($article->excerpt)->toBe('Meta deskripsi baru yang menarik untuk pembaca.')
        ->and($generation->fresh()->status)->toBe('applied');
});

test('AI Image Studio menyimpan gambar ke storage dan dapat dilampirkan ke artikel', function () {
    configureFakeAi();
    Storage::fake('public');

    $im = imagecreatetruecolor(64, 64);
    imagefill($im, 0, 0, imagecolorallocate($im, 228, 30, 45));
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    imagedestroy($im);

    Http::fake([
        'https://api.openai.test/v1/images/generations' => Http::response([
            'data' => [['b64_json' => base64_encode($png)]],
        ]),
    ]);

    $article = makeArticle($this->editor, $this->category);

    $this->actingAs($this->editor)->post(route('admin.ai.image.generate'), [
        'prompt' => 'Suasana pasar tradisional di Sumba',
        'size' => 'landscape',
    ])->assertRedirect();

    $generation = AiGeneration::firstOrFail();
    $path = $generation->output['path'];
    expect($generation->type)->toBe('image_studio')
        ->and(Storage::disk('public')->exists($path))->toBeTrue();

    $page = $this->actingAs($this->editor)->get(route('admin.ai.image.index', ['generation' => $generation->id]));
    $page->assertOk()->assertSee('Tambahkan ke Artikel');

    $this->actingAs($this->editor)->post(route('admin.ai.image.attach', $generation), [
        'article_slug' => $article->slug,
    ])->assertRedirect(route('admin.articles.edit', $article->slug));

    expect($article->fresh()->getMedia('images'))->toHaveCount(1)
        ->and($generation->fresh()->status)->toBe('applied');
});

test('AI Image Studio mendukung gambar gratis pollinations tanpa API key', function () {
    Setting::whereIn('key', array_values(AINewsroomService::SETTING_KEYS))->delete();
    Setting::updateOrCreate(['key' => 'ai_image_model'], ['value' => 'pollinations']);
    config(['services.openai.key' => '']);
    Storage::fake('public');

    $im = imagecreatetruecolor(32, 32);
    imagefill($im, 0, 0, imagecolorallocate($im, 20, 120, 200));
    ob_start();
    imagejpeg($im);
    $jpg = ob_get_clean();
    imagedestroy($im);

    Http::fake([
        'https://image.pollinations.ai/*' => Http::response($jpg, 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->actingAs($this->editor)->post(route('admin.ai.image.generate'), [
        'prompt' => 'Pasar tradisional di Sumba saat matahari terbit',
        'size' => 'landscape',
    ])->assertRedirect();

    $generation = AiGeneration::firstOrFail();
    $path = $generation->output['path'];
    expect($generation->type)->toBe('image_studio')
        ->and($path)->toEndWith('.jpg')
        ->and(Storage::disk('public')->exists($path))->toBeTrue();
});

test('parser AI toleran terhadap newline mentah di dalam string JSON', function () {
    configureFakeAi();
    Http::fake([
        'https://api.openai.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => "{\n \"title\": \"Judul\",\n \"content\": \"<p>Baris 1</p>\n<p>Baris 2</p>\",\n \"notes\": [\"ok\"]\n}",
                ],
            ]],
        ]),
    ]);

    $service = app(AINewsroomService::class);
    $service->forgetCache();
    $result = $service->chatJson('sistem', 'pengguna', 1000);

    expect($result['title'])->toBe('Judul')
        ->and($result['content'])->toContain("Baris 1</p>\n<p>Baris 2");
});

test('riwayat AI menampilkan generasi dan dapat difilter', function () {
    AiGeneration::create([
        'user_id' => $this->admin->id,
        'type' => 'article_writer',
        'title' => 'Draf Pasar Rakyat',
        'status' => 'generated',
        'output' => ['title' => 'Draf Pasar Rakyat'],
    ]);
    AiGeneration::create([
        'user_id' => $this->admin->id,
        'type' => 'fact_check',
        'title' => 'Cek Fakta Jalan',
        'status' => 'applied',
        'applied_at' => now(),
        'output' => [],
    ]);

    $all = $this->actingAs($this->admin)->get(route('admin.ai.history'));
    $all->assertOk()->assertSee('Draf Pasar Rakyat')->assertSee('Cek Fakta Jalan');

    $filtered = $this->actingAs($this->admin)->get(route('admin.ai.history', ['type' => 'fact_check']));
    $filtered->assertOk()->assertSee('Cek Fakta Jalan')->assertDontSee('Draf Pasar Rakyat');

    $otherUser = User::factory()->create();
    $otherUser->assignRole('writer');
    $own = AiGeneration::create([
        'user_id' => $otherUser->id,
        'type' => 'seo_assistant',
        'title' => 'SEO Milik Penulis Lain',
        'status' => 'generated',
        'output' => [],
    ]);

    $writerHistory = $this->actingAs($otherUser)->get(route('admin.ai.history'));
    $writerHistory->assertOk()->assertSee('SEO Milik Penulis Lain');
    $writerHistory->assertDontSee('Draf Pasar Rakyat');

    $this->actingAs($otherUser)->get(route('admin.ai.writer.index', ['generation' => 1]))
        ->assertForbidden();
});

test('pengaturan API key tersembunyi dan layanan memakai konfigurasi yang sama', function () {
    configureFakeAi();
    $service = app(AINewsroomService::class);
    $service->forgetCache();

    expect($service->settings()['model'])->toBe('gpt-4o-mini')
        ->and($service->maskedApiKey())->not->toBe('sk-test-secret-1234')
        ->and($service->maskedApiKey())->toContain('1234');
});
