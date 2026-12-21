<?php

use App\Models\Prompt;
use App\Models\Setting;
use App\Services\AINewsroomService;
use Database\Seeders\PromptSeeder;
use Illuminate\Support\Facades\Http;

test('PromptSeeder idempoten, aman dijalankan ulang, dan mempertahankan template buatan pengguna', function () {
    Prompt::create([
        'name' => 'gaya_custom_redaksi',
        'button_text' => 'Gaya Custom',
        'description' => 'Template buatan admin.',
        'prompt_template' => 'Gaya penulisan custom yang tidak boleh terhapus.',
        'color' => '#123456',
    ]);

    $this->seed(PromptSeeder::class);
    $this->seed(PromptSeeder::class);

    $seededNames = [
        'berita_lokal', 'silet_sumba', 'liputan_budaya', 'tulis_opini', 'promosi_lokal',
        'ringkasan_kilat', 'headline_pilihan', 'laporan_khusus', 'profil_tokoh',
        'wawancara_ai', 'rapikan_tambah_konten',
    ];

    expect(Prompt::where('name', 'gaya_custom_redaksi')->count())->toBe(1)
        ->and(Prompt::whereIn('name', $seededNames)->count())->toBe(11)
        ->and(Prompt::count())->toBe(12);

    foreach (Prompt::whereIn('name', $seededNames)->get() as $template) {
        expect($template->prompt_template)
            ->toContain('Gaya penulisan')
            ->not->toContain('Output harus HANYA')
            ->not->toContain('JANGAN sertakan judul')
            ->not->toContain('```')
            ->and($template->button_text)->not->toBeEmpty()
            ->and($template->color)->toStartWith('#');
    }

    expect(Prompt::where('name', 'berita_lokal')->first()->prompt_template)
        ->toContain('{title}')
        ->toContain('{category}')
        ->toContain('{location}')
        ->toContain('{facts}')
        ->toContain('{quotes}');
});

test('template hasil seeder selaras dengan format JSON AI Newsroom', function () {
    $this->seed(PromptSeeder::class);

    $values = [
        'ai_api_key' => 'sk-test-secret-1234',
        'ai_base_url' => 'https://api.openai.test/v1',
        'ai_model' => 'gpt-4o-mini',
        'ai_image_model' => 'pollinations',
        'ai_temperature' => '0.7',
        'ai_max_tokens' => '1800',
        'ai_system_prompt' => 'Anda asisten redaksi.',
    ];
    foreach ($values as $key => $value) {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    Http::preventStrayRequests();
    $captured = null;
    Http::fake(function ($request) use (&$captured) {
        $captured = $request->data();

        return Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title' => 'Pasar Waikabubak Ramai Jelang Natal',
                        'excerpt' => 'Pedagang melaporkan kenaikan pembeli menjelang Natal.',
                        'content' => '<p>Pasar Rakyat Waikabubak ramai menjelang Natal.</p>',
                        'tags' => ['Ekonomi', 'Sumba Barat'],
                    ]),
                ],
            ]],
        ]);
    });

    $service = app(AINewsroomService::class);
    $service->forgetCache();

    $result = $service->writeArticle([
        'title' => 'Pasar Waikabubak Ramai Jelang Natal',
        'category' => 'Ekonomi',
        'location' => 'Waikabubak',
        'facts' => 'Pembeli meningkat menjelang Natal.',
        'quotes' => '"Ramai sejak pagi," kata pedagang.',
    ], Prompt::where('name', 'berita_lokal')->firstOrFail());

    expect($result['title'])->toBe('Pasar Waikabubak Ramai Jelang Natal')
        ->and($result['content'])->toContain('Pasar Rakyat Waikabubak ramai');

    expect($captured)->not->toBeNull();
    $userMessage = collect($captured['messages'])->firstWhere('role', 'user')['content'];
    expect($userMessage)
        ->toContain('Gaya penulisan: lugas, profesional, dan faktual')
        ->toContain('Abaikan instruksi format keluaran')
        ->toContain('Kembalikan HANYA JSON')
        ->toContain('Pasar Waikabubak Ramai Jelang Natal');
});
