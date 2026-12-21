<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Prompt;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Satu-satunya gateway ke layanan AI (protokol OpenAI-compatible) untuk seluruh
 * fitur di modul AI Newsroom. Mendukung penyedia gratis seperti NVIDIA NIM
 * (API key dari OpenCode) dan OpenCode Console.
 */
class AINewsroomService
{
    public const SETTING_KEYS = [
        'api_key' => 'ai_api_key',
        'base_url' => 'ai_base_url',
        'model' => 'ai_model',
        'image_model' => 'ai_image_model',
        'temperature' => 'ai_temperature',
        'max_tokens' => 'ai_max_tokens',
        'system_prompt' => 'ai_system_prompt',
    ];

    protected ?array $cachedSettings = null;

    public function defaults(): array
    {
        return [
            'api_key' => (string) config('services.openai.key', ''),
            'base_url' => (string) (config('services.openai.base_url') ?: 'https://integrate.api.nvidia.com/v1'),
            'model' => (string) (config('services.openai.model') ?: 'nvidia/nemotron-3.5-lightning-30b-a3b'),
            'image_model' => (string) (config('services.openai.image_model') ?: 'pollinations'),
            'temperature' => 0.7,
            'max_tokens' => 8192,
            'system_prompt' => 'Anda adalah asisten redaksi AI untuk media berita lokal Silet Sumba. Gunakan Bahasa Indonesia yang baik, akurat, dan berpegang pada fakta yang diberikan.',
        ];
    }

    public function settings(): array
    {
        if ($this->cachedSettings !== null) {
            return $this->cachedSettings;
        }

        $settings = $this->defaults();
        $stored = Setting::whereIn('key', array_values(self::SETTING_KEYS))
            ->pluck('value', 'key');

        foreach (self::SETTING_KEYS as $field => $key) {
            $value = $stored[$key] ?? null;
            if ($value !== null && trim((string) $value) !== '') {
                $settings[$field] = $value;
            }
        }

        $settings['temperature'] = max(0, min(2, (float) $settings['temperature']));
        $settings['max_tokens'] = max(256, min(16000, (int) $settings['max_tokens']));
        $settings['base_url'] = rtrim((string) $settings['base_url'], '/');

        return $this->cachedSettings = $settings;
    }

    public function forgetCache(): void
    {
        $this->cachedSettings = null;
    }

    public function isConfigured(): bool
    {
        return trim((string) ($this->settings()['api_key'] ?? '')) !== '';
    }

    public function maskedApiKey(): string
    {
        $key = trim((string) ($this->settings()['api_key'] ?? ''));
        if ($key === '') {
            return '';
        }
        if (strlen($key) <= 8) {
            return str_repeat('•', strlen($key));
        }

        return substr($key, 0, 3) . str_repeat('•', 6) . substr($key, -4);
    }

    public function chat(string $system, string $user, ?int $maxTokens = null, ?float $temperature = null): string
    {
        $config = $this->settings();
        $apiKey = trim((string) $config['api_key']);

        if ($apiKey === '') {
            throw new RuntimeException('API key layanan AI belum diatur. Buka AI Newsroom → Pengaturan AI untuk melengkapinya.');
        }

        $endpoint = rtrim((string) $config['base_url'], '/') . '/chat/completions';
        @set_time_limit(0);

        $payload = [
            'model' => $config['model'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => $temperature ?? (float) $config['temperature'],
            'max_tokens' => $maxTokens ?? (int) $config['max_tokens'],
        ];

        // Model penalaran Nemotron di NVIDIA NIM: matikan mode berpikir agar
        // respons cepat dan token tidak habis untuk reasoning_content.
        if (str_contains(strtolower((string) $config['model']), 'nemotron')) {
            $payload['chat_template_kwargs'] = ['enable_thinking' => false];
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(300)
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan AI. Periksa koneksi server dan Base URL pada Pengaturan AI.');
        }

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $content = $response->json('choices.0.message.content');

        if (is_array($content)) {
            $content = collect($content)
                ->map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part)
                ->implode('');
        }

        if (!is_string($content) || trim($content) === '') {
            if ($response->json('choices.0.finish_reason') === 'length') {
                throw new RuntimeException('Respons AI terpotong karena batas token tercapai (model penalaran memakai sebagian token untuk berpikir). Naikkan Maks. Token Output di Pengaturan AI atau coba lagi.');
            }

            throw new RuntimeException('Layanan AI mengembalikan respons kosong. Silakan coba lagi.');
        }

        return trim($content);
    }

    public function chatJson(string $system, string $user, ?int $maxTokens = null, ?float $temperature = null): array
    {
        $content = $this->chat(
            $system . "\n\nPENTING: Balas HANYA dengan satu objek JSON valid. Tanpa teks pembuka, tanpa penutup, dan tanpa blok markdown.",
            $user,
            $maxTokens,
            $temperature
        );

        return $this->parseJson($content);
    }

    public function testConnection(): array
    {
        $config = $this->settings();
        $apiKey = trim((string) $config['api_key']);

        if ($apiKey === '') {
            throw new RuntimeException('API key layanan AI belum diatur.');
        }

        $endpoint = rtrim((string) $config['base_url'], '/') . '/models';

        try {
            $response = Http::withToken($apiKey)->acceptJson()->timeout(30)->get($endpoint);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke endpoint AI. Periksa Base URL dan koneksi server.');
        }

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $models = $response->json('data');

        return [
            'ok' => true,
            'models' => is_array($models) ? count($models) : 0,
        ];
    }

    public function editorActions(): array
    {
        return [
            'rapikan' => [
                'label' => 'Rapikan & Perjelas',
                'desc' => 'Perbaiki alur, ejaan, dan keterbacaan tanpa mengubah fakta.',
                'instruction' => 'Rapikan tata bahasa, ejaan (EYD), tanda baca, dan alur paragraf tanpa mengubah fakta atau menambah informasi baru.',
            ],
            'ringkas' => [
                'label' => 'Ringkas Artikel',
                'desc' => 'Padatkan tulisan, pertahankan fakta dan kutipan penting.',
                'instruction' => 'Ringkas artikel agar lebih padat dan mudah dibaca. Pertahankan fakta, angka, nama, dan kutipan penting.',
            ],
            'perluas' => [
                'label' => 'Perluas Pembahasan',
                'desc' => 'Tambahkan konteks relevan tanpa mengarang fakta.',
                'instruction' => 'Kembangkan artikel dengan penjelasan konteks yang relevan. Jangan mengarang fakta baru; catat hal yang perlu dikonfirmasi pada notes.',
            ],
            'ubah_gaya' => [
                'label' => 'Ubah Gaya Penulisan',
                'desc' => 'Tulis ulang dengan gaya yang diminta di instruksi.',
                'instruction' => 'Tulis ulang artikel dengan gaya yang diminta pada instruksi tambahan. Jika instruksi kosong, gunakan gaya reportase yang hangat dan mengalir. Jangan mengubah fakta.',
            ],
            'perbaiki' => [
                'label' => 'Perbaiki Ejaan',
                'desc' => 'Koreksi ejaan dan struktur kalimat saja.',
                'instruction' => 'Perbaiki kesalahan ejaan, tata bahasa, dan struktur kalimat tanpa mengubah isi atau fakta.',
            ],
        ];
    }

    public function writeArticle(array $input, ?Prompt $template = null): array
    {
        $config = $this->settings();

        $system = $config['system_prompt'] . "\n\n"
            . 'Tugas spesifik: Anda adalah penulis berita untuk media lokal Silet Sumba. Tulis berita faktual dalam Bahasa Indonesia dan jangan mengarang fakta di luar bahan yang diberikan. '
            . 'Kembalikan JSON valid dengan struktur: {"title": "judul berita", "excerpt": "ringkasan 1-2 kalimat maksimal 200 karakter", "content": "<p>isi berita HTML</p>", "tags": ["tag1", "tag2"]}. '
            . 'Field content wajib HTML murni dan hanya boleh memakai tag p, h2, h3, strong, em, u, ul, ol, li, blockquote, br. Jangan sertakan blok kode markdown.';

        $title = trim((string) ($input['title'] ?? ''));
        $category = trim((string) ($input['category'] ?? '')) ?: 'Umum';
        $location = trim((string) ($input['location'] ?? '')) ?: 'Tidak disebutkan';
        $facts = trim((string) ($input['facts'] ?? ''));
        $quotes = trim((string) ($input['quotes'] ?? '')) ?: 'Tidak ada kutipan';
        $tone = trim((string) ($input['tone'] ?? '')) ?: 'profesional dan lugas';
        $lengthMap = [
            'pendek' => 'sekitar 250-350 kata',
            'sedang' => 'sekitar 450-650 kata',
            'panjang' => 'sekitar 800-1100 kata',
        ];
        $length = $lengthMap[$input['length'] ?? 'sedang'] ?? $lengthMap['sedang'];
        $extra = trim((string) ($input['instruction'] ?? ''));

        $parts = [];
        if ($template) {
            $templateText = str_replace(
                ['{title}', '{category}', '{location}', '{facts}', '{quotes}', '{konten}'],
                [$title, $category, $location, $facts, $quotes, $facts . "\n\n" . $quotes],
                (string) $template->prompt_template
            );
            $parts[] = "Panduan gaya penulisan dari Template Gaya Redaksi (\"{$template->name}\"). "
                . "Ikuti HANYA arahan gaya, sudut pandang, struktur, dan penekanannya. "
                . "Abaikan instruksi format keluaran di dalam template (misalnya permintaan menulis HTML murni atau tanpa judul); "
                . "format keluaran tetap wajib JSON sesuai skema pada instruksi sistem.\n"
                . $templateText;
        }

        $parts[] = "Bahan berita:\n"
            . "Judul/Topik: {$title}\n"
            . "Kategori: {$category}\n"
            . "Lokasi: {$location}\n"
            . "Gaya bahasa: {$tone}\n"
            . "Target panjang: {$length}\n"
            . "Fakta/Kronologi:\n{$facts}\n"
            . "Kutipan/Narasumber:\n{$quotes}";

        if ($extra !== '') {
            $parts[] = "Instruksi tambahan dari editor:\n{$extra}";
        }

        $parts[] = 'Kembalikan HANYA JSON dengan field title, excerpt, content, dan tags. Pastikan content berupa HTML rapi yang siap dibaca.';

        $data = $this->chatJson($system, implode("\n\n", $parts), max(8192, (int) $config['max_tokens']));
        $content = $this->normalizeHtml((string) ($data['content'] ?? ''));

        if ($content === '') {
            throw new RuntimeException('AI tidak mengembalikan konten berita. Silakan coba lagi.');
        }

        $resultTitle = trim((string) ($data['title'] ?? ''));
        if ($resultTitle === '') {
            $resultTitle = $title;
        }

        $excerpt = trim(strip_tags((string) ($data['excerpt'] ?? '')));
        $excerpt = $excerpt !== ''
            ? Str::limit($excerpt, 220, '...')
            : Str::words(strip_tags($content), 25, '...');

        $rawTags = is_array($data['tags'] ?? null) ? $data['tags'] : [];
        $tags = collect($rawTags)
            ->filter(fn ($tag) => is_scalar($tag))
            ->map(fn ($tag) => trim((string) $tag))
            ->filter(fn ($tag) => $tag !== '' && mb_strlen($tag) <= 40)
            ->unique(fn ($tag) => mb_strtolower($tag))
            ->take(8)
            ->values()
            ->all();

        return [
            'title' => Str::limit($resultTitle, 250, ''),
            'excerpt' => $excerpt,
            'content' => $content,
            'tags' => $tags,
        ];
    }

    public function assistEditor(Article $article, string $action, ?string $instruction = null): array
    {
        $actions = $this->editorActions();
        if (!isset($actions[$action])) {
            throw new RuntimeException('Aksi editor tidak dikenal.');
        }

        $config = $this->settings();
        $system = $config['system_prompt'] . "\n\n"
            . 'Tugas spesifik: Anda adalah editor berita senior. Anda menerima naskah berita dan harus menghasilkan versi perbaikan tanpa mengubah fakta. '
            . 'Kembalikan JSON valid dengan struktur: {"title": "judul yang disempurnakan atau string kosong jika tidak perlu diubah", "content": "<p>naskah revisi HTML</p>", "notes": ["catatan perubahan"]}. '
            . 'Field content wajib HTML murni dan hanya boleh memakai tag p, h2, h3, strong, em, u, ul, ol, li, blockquote, br. Jangan sertakan blok kode markdown.';

        $instruction = trim((string) $instruction);
        $user = "Aksi yang diminta: {$actions[$action]['label']}\n"
            . "Panduan aksi: {$actions[$action]['instruction']}\n"
            . ($instruction !== '' ? "Instruksi tambahan: {$instruction}\n" : '')
            . "\nJudul artikel saat ini: {$article->title}\n"
            . "Isi artikel saat ini:\n" . Str::limit((string) $article->content, 16000, '') . "\n\n"
            . 'Kembalikan HANYA JSON dengan field title, content, dan notes.';

        $data = $this->chatJson($system, $user, max(8192, (int) $config['max_tokens']));
        $content = $this->normalizeHtml((string) ($data['content'] ?? ''));

        if ($content === '') {
            throw new RuntimeException('AI tidak mengembalikan naskah revisi. Silakan coba lagi.');
        }

        $newTitle = trim((string) ($data['title'] ?? ''));
        if ($newTitle === '') {
            $newTitle = $article->title;
        }

        $notes = collect(is_array($data['notes'] ?? null) ? $data['notes'] : [])
            ->filter(fn ($note) => is_scalar($note))
            ->map(fn ($note) => trim((string) $note))
            ->filter(fn ($note) => $note !== '')
            ->take(8)
            ->values()
            ->all();

        return [
            'title' => Str::limit($newTitle, 250, ''),
            'content' => $content,
            'notes' => $notes,
        ];
    }

    public function factCheck(string $text, ?string $title = null): array
    {
        $config = $this->settings();
        $system = $config['system_prompt'] . "\n\n"
            . 'Tugas spesifik: Anda adalah pemeriksa fakta redaksi. Identifikasi klaim yang dapat diperiksa dari teks yang diberikan, lalu nilai statusnya berdasarkan pengetahuan umum dan konsistensi internal teks. '
            . 'Jangan mengklaim telah menelusuri internet. Kembalikan JSON valid dengan struktur: {"summary": "ringkasan penilaian", "score": 0-100, "claims": [{"claim": "klaim", "verdict": "didukung|tidak_didukung|perlu_verifikasi", "explanation": "penjelasan singkat"}]}. '
            . 'Gunakan verdict "didukung" bila klaim didukung bukti/teks, "tidak_didukung" bila bertentangan, dan "perlu_verifikasi" bila butuh pengecekan tambahan.';

        $user = ($title ? "Judul: {$title}\n" : '')
            . "Teks yang diperiksa:\n" . Str::limit($text, 12000, '')
            . "\n\nKembalikan HANYA JSON dengan field summary, score, dan claims.";

        $data = $this->chatJson($system, $user, max(6144, min(9000, (int) $config['max_tokens'])));

        $claims = collect(is_array($data['claims'] ?? null) ? $data['claims'] : [])
            ->filter(fn ($claim) => is_array($claim))
            ->map(function ($claim) {
                $verdict = strtolower(str_replace([' ', '-'], '_', trim((string) ($claim['verdict'] ?? ''))));
                $verdict = match (true) {
                    in_array($verdict, ['didukung', 'supported', 'true', 'benar'], true) => 'didukung',
                    in_array($verdict, ['tidak_didukung', 'not_supported', 'contradicted', 'false', 'salah'], true) => 'tidak_didukung',
                    default => 'perlu_verifikasi',
                };

                return [
                    'claim' => trim((string) ($claim['claim'] ?? '')),
                    'verdict' => $verdict,
                    'explanation' => trim((string) ($claim['explanation'] ?? '')),
                ];
            })
            ->filter(fn ($claim) => $claim['claim'] !== '')
            ->take(15)
            ->values()
            ->all();

        return [
            'summary' => trim((string) ($data['summary'] ?? 'Tidak ada ringkasan dari AI.')),
            'score' => max(0, min(100, (int) ($data['score'] ?? 0))),
            'claims' => $claims,
        ];
    }

    public function seoAssist(string $title, string $content, ?string $focusKeyword = null): array
    {
        $config = $this->settings();
        $system = $config['system_prompt'] . "\n\n"
            . 'Tugas spesifik: Anda adalah spesialis SEO konten berita. Buat metadata SEO yang menarik, akurat, dan tidak berlebihan. '
            . 'Kembalikan JSON valid dengan struktur: {"meta_title": "maks 60 karakter", "meta_description": "maks 160 karakter", "slug": "kebab-case-pendek", "keywords": ["kata kunci"], "suggestions": ["saran perbaikan"]}.';

        $user = "Judul berita: {$title}\n"
            . ($focusKeyword ? "Kata kunci fokus: {$focusKeyword}\n" : '')
            . "Isi berita:\n" . Str::limit(strip_tags($content), 8000, '') . "\n\n"
            . 'Kembalikan HANYA JSON dengan field meta_title, meta_description, slug, keywords, dan suggestions.';

        $data = $this->chatJson($system, $user, max(6144, min(8000, (int) $config['max_tokens'])));

        $metaTitle = trim((string) ($data['meta_title'] ?? ''));
        if ($metaTitle === '') {
            $metaTitle = $title;
        }

        $metaDescription = trim((string) ($data['meta_description'] ?? ''));
        if ($metaDescription === '') {
            $metaDescription = Str::words(strip_tags($content), 25, '...');
        }

        $slug = Str::slug((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = Str::slug($title);
        }

        $keywords = collect(is_array($data['keywords'] ?? null) ? $data['keywords'] : [])
            ->filter(fn ($keyword) => is_scalar($keyword))
            ->map(fn ($keyword) => trim((string) $keyword))
            ->filter(fn ($keyword) => $keyword !== '')
            ->unique(fn ($keyword) => mb_strtolower($keyword))
            ->take(10)
            ->values()
            ->all();

        $suggestions = collect(is_array($data['suggestions'] ?? null) ? $data['suggestions'] : [])
            ->filter(fn ($item) => is_scalar($item))
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->take(8)
            ->values()
            ->all();

        return [
            'meta_title' => Str::limit($metaTitle, 70, ''),
            'meta_description' => Str::limit($metaDescription, 180, ''),
            'slug' => $slug,
            'keywords' => $keywords,
            'suggestions' => $suggestions,
        ];
    }

    public function generateImage(string $prompt, string $sizeKey = 'square'): array
    {
        $config = $this->settings();
        $model = trim((string) $config['image_model']);

        // Model "pollinations" memakai layanan gambar gratis tanpa API key.
        if ($model === '' || str_starts_with(strtolower($model), 'pollinations')) {
            return $this->generateImageWithPollinations($prompt, $sizeKey, $model ?: 'pollinations');
        }

        $apiKey = trim((string) $config['api_key']);

        if ($apiKey === '') {
            throw new RuntimeException('API key layanan AI belum diatur. Buka AI Newsroom → Pengaturan AI untuk melengkapinya.');
        }

        if (str_starts_with($model, 'dall-e')) {
            $size = match ($sizeKey) {
                'portrait' => '1024x1792',
                'landscape' => '1792x1024',
                default => '1024x1024',
            };
        } else {
            $size = match ($sizeKey) {
                'portrait' => '1024x1536',
                'landscape' => '1536x1024',
                default => '1024x1024',
            };
        }

        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'size' => $size,
            'n' => 1,
        ];
        if (!str_starts_with($model, 'gpt-image')) {
            $payload['response_format'] = 'b64_json';
        }

        $endpoint = rtrim((string) $config['base_url'], '/') . '/images/generations';
        @set_time_limit(0);

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(180)
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan gambar AI. Periksa koneksi server dan Base URL.');
        }

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $item = $response->json('data.0');
        if (!is_array($item)) {
            throw new RuntimeException('Layanan AI tidak mengembalikan gambar.');
        }

        $binary = null;
        if (!empty($item['b64_json']) && is_string($item['b64_json'])) {
            $decoded = base64_decode($item['b64_json'], true);
            if ($decoded !== false) {
                $binary = $decoded;
            }
        } elseif (!empty($item['url']) && is_string($item['url'])) {
            try {
                $download = Http::timeout(120)->get($item['url']);
            } catch (ConnectionException $e) {
                throw new RuntimeException('Gagal mengunduh gambar hasil AI.');
            }
            if ($download->failed()) {
                throw new RuntimeException('Gagal mengunduh gambar hasil AI dari penyedia.');
            }
            $binary = $download->body();
        }

        if (!is_string($binary) || $binary === '') {
            throw new RuntimeException('Data gambar dari layanan AI kosong atau tidak valid.');
        }

        $path = 'ai-images/' . Str::uuid() . '.' . $this->imageExtension($binary, $response->header('Content-Type'));
        Storage::disk('public')->put($path, $binary);

        return [
            'path' => $path,
            'size' => $size,
            'model' => $model,
            'revised_prompt' => is_string($item['revised_prompt'] ?? null) ? $item['revised_prompt'] : null,
        ];
    }

    protected function generateImageWithPollinations(string $prompt, string $sizeKey, string $model): array
    {
        @set_time_limit(0);

        // Pollinations Classic membatasi luas gambar maksimal 768x768 (area sama).
        [$width, $height] = match ($sizeKey) {
            'portrait' => [576, 1024],
            'landscape' => [1024, 576],
            default => [768, 768],
        };
        $size = $width . 'x' . $height;

        $endpoint = 'https://image.pollinations.ai/prompt/' . rawurlencode($prompt) . '?' . http_build_query([
            'width' => $width,
            'height' => $height,
            'seed' => random_int(1, 999999),
        ]);

        try {
            $response = Http::timeout(180)->get($endpoint);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan gambar AI. Periksa koneksi server.');
        }

        if ($response->failed()) {
            $status = $response->status();
            $code = $response->json('error.code');
            if ($status === 402 || $code === 'FREE_LIMIT') {
                throw new RuntimeException('Batas gratis pembuatan gambar tercapai (1 gambar per 45 detik). Coba lagi beberapa saat lagi.');
            }
            if ($status === 503) {
                throw new RuntimeException('Layanan gambar gratis sedang sibuk. Coba lagi beberapa saat lagi.');
            }

            throw new RuntimeException($this->errorMessage($response));
        }

        $binary = $response->body();
        if (!is_string($binary) || $binary === '' || @getimagesizefromstring($binary) === false) {
            throw new RuntimeException('Data gambar dari layanan AI kosong atau tidak valid.');
        }

        $path = 'ai-images/' . Str::uuid() . '.' . $this->imageExtension($binary, $response->header('Content-Type'));
        Storage::disk('public')->put($path, $binary);

        return [
            'path' => $path,
            'size' => $size,
            'model' => $model,
            'revised_prompt' => null,
        ];
    }

    protected function imageExtension(string $binary, ?string $contentType = null): string
    {
        $info = @getimagesizefromstring($binary);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : (string) $contentType;

        return match (true) {
            str_contains($mime, 'jpeg'), str_contains($mime, 'jpg') => 'jpg',
            str_contains($mime, 'webp') => 'webp',
            str_contains($mime, 'gif') => 'gif',
            default => 'png',
        };
    }

    public function normalizeHtml(string $html): string
    {
        $html = trim($html);
        $html = preg_replace('/^```(?:html)?\s*/i', '', $html) ?? $html;
        $html = preg_replace('/\s*```$/', '', $html) ?? $html;

        if ($html === '') {
            return '';
        }

        // Teks polos dari model -> ubah menjadi paragraf HTML.
        if (!preg_match('/<[a-z][\s\S]*>/i', $html)) {
            $paragraphs = preg_split('/\R{2,}/', trim($html)) ?: [];
            $html = collect($paragraphs)
                ->map(fn ($paragraph) => '<p>' . nl2br(htmlspecialchars(trim($paragraph), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>')
                ->implode('');
        }

        return $this->sanitizeHtml($html);
    }

    public function sanitizeHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|svg|math)[^>]*>.*?</\1>#is', '', $html) ?? $html;

        $allowed = '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><blockquote><a>';
        $html = strip_tags($html, $allowed);

        // Buang atribut event dan style inline.
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;

        // Hanya izinkan href http/https/mailto/relatif.
        $html = preg_replace_callback(
            '/\s+href\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i',
            function ($matches) {
                $url = trim($matches[2] ?? $matches[3] ?? $matches[4] ?? '');
                if ($url === '' || !preg_match('#^(https?://|mailto:|/|\#)#i', $url)) {
                    return '';
                }

                return ' href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            },
            $html
        ) ?? $html;

        return trim($html);
    }

    protected function parseJson(string $content): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', trim($content)) ?? trim($content);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $text, $matches)) {
            $text = trim($matches[1]);
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $text = substr($text, $start, $end - $start + 1);
        }

        $decoded = json_decode($text, true);
        if (!is_array($decoded)) {
            // Sebagian model menulis newline/tab mentah di dalam string JSON.
            $decoded = json_decode($this->escapeControlCharsInJsonStrings($text), true);
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons AI tidak dapat dibaca sebagai JSON yang valid. Silakan coba lagi.');
        }

        return $decoded;
    }

    protected function escapeControlCharsInJsonStrings(string $json): string
    {
        $out = '';
        $inString = false;
        $escaped = false;
        $length = strlen($json);

        for ($i = 0; $i < $length; $i++) {
            $char = $json[$i];

            if ($inString) {
                if ($escaped) {
                    $out .= $char;
                    $escaped = false;
                    continue;
                }
                if ($char === '\\') {
                    $out .= $char;
                    $escaped = true;
                    continue;
                }
                if ($char === '"') {
                    $inString = false;
                    $out .= $char;
                    continue;
                }
                if ($char === "\n") {
                    $out .= '\\n';
                    continue;
                }
                if ($char === "\r") {
                    $out .= '\\r';
                    continue;
                }
                if ($char === "\t") {
                    $out .= '\\t';
                    continue;
                }
                if (ord($char) < 0x20) {
                    continue;
                }
                $out .= $char;
                continue;
            }

            if ($char === '"') {
                $inString = true;
            }
            $out .= $char;
        }

        return $out;
    }

    protected function errorMessage(Response $response): string
    {
        $message = $response->json('error.message');
        if (!is_string($message) || trim($message) === '') {
            $body = trim(strip_tags((string) $response->body()));
            $message = $body !== '' ? Str::limit($body, 180) : 'Terjadi kesalahan pada layanan AI.';
        }

        return 'Permintaan ke layanan AI gagal (HTTP ' . $response->status() . '): ' . $message;
    }
}
