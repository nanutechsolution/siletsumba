<x-admin-layout title="Pengaturan AI">
    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="Pengaturan AI"
        description="Satu konfigurasi layanan AI untuk seluruh fitur AI Newsroom: Writer, Editor, Fact-Checking, SEO, dan Image Studio. Mendukung penyedia gratis seperti NVIDIA NIM (via OpenCode) dan OpenCode Console.">
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    @if (!$canEdit)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-stone-200 bg-stone-50 p-4 text-stone-700 dark:border-stone-800 dark:bg-white/[0.03] dark:text-stone-200" role="status">
            <x-admin.icon name="lock" class="mt-0.5 h-5 w-5 shrink-0 text-stone-400" />
            <p class="text-[13px] leading-relaxed">
                Anda dapat melihat konfigurasi AI, tetapi hanya <span class="font-semibold">Admin / Super Admin</span> yang dapat mengubah pengaturan ini.
            </p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        <section class="min-w-0 xl:col-span-8" aria-labelledby="ai-settings-form-title">
            <form action="{{ route('admin.ai.settings.update') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="Menyimpan...">
                @csrf
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="ai-settings-form-title" class="adm-section-title">Konfigurasi Layanan AI</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Nilai di sini menimpa konfigurasi default dari file .env.</p>
                    </div>
                    <span class="adm-chip shrink-0 {{ $configured ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                        {{ $configured ? 'Siap digunakan' : 'Belum lengkap' }}
                    </span>
                </div>

                @if ($canEdit)
                    <div class="mb-5 rounded-xl border border-stone-200/80 bg-stone-50/70 p-3.5 dark:border-stone-800 dark:bg-white/[0.02]"
                        x-data="{
                            active: '',
                            apply(name) {
                                const preset = {
                                    nvidia: { base: 'https://integrate.api.nvidia.com/v1', model: 'nvidia/nemotron-3.5-lightning-30b-a3b', image: 'pollinations' },
                                    opencode: { base: 'https://opencode.ai/inference/openai/v1', model: 'deepseek-v4.1-flash-free', image: 'pollinations' }
                                }[name];
                                if (!preset) return;
                                this.$refs.baseUrl.value = preset.base;
                                this.$refs.model.value = preset.model;
                                this.$refs.imageModel.value = preset.image;
                                this.active = name;
                            }
                        }">
                        <p class="mb-2.5 text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Preset Penyedia Gratis</p>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <button type="button" @click="active = 'nvidia'" class="flex-1 rounded-xl border px-3 py-2.5 text-left transition"
                                :class="active === 'nvidia' ? 'border-silet-red bg-white ring-1 ring-silet-red dark:bg-white/[0.04]' : 'border-stone-200 bg-white hover:border-stone-300 dark:border-stone-800 dark:bg-white/[0.03] dark:hover:border-stone-700'">
                                <span class="block text-[13px] font-bold text-stone-900 dark:text-stone-100">NVIDIA NIM (gratis)</span>
                                <span class="mt-0.5 block text-[11px] leading-snug text-stone-500 dark:text-stone-400">Key dari integrasi Nvidia di OpenCode (nvapi-...). Teks &amp; JSON.</span>
                            </button>
                            <button type="button" @click="active = 'opencode'" class="flex-1 rounded-xl border px-3 py-2.5 text-left transition"
                                :class="active === 'opencode' ? 'border-silet-red bg-white ring-1 ring-silet-red dark:bg-white/[0.04]' : 'border-stone-200 bg-white hover:border-stone-300 dark:border-stone-800 dark:bg-white/[0.03] dark:hover:border-stone-700'">
                                <span class="block text-[13px] font-bold text-stone-900 dark:text-stone-100">OpenCode Console (gratis)</span>
                                <span class="mt-0.5 block text-[11px] leading-snug text-stone-500 dark:text-stone-400">Key oc_sk_... · deepseek-v4.1-flash-free.</span>
                            </button>
                        </div>
                        <p class="mt-2.5 text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                            Model gratis OpenCode hanya dilayani untuk klien OpenCode; permintaan dari aplikasi ini dapat ditolak gateway (HTTP 429/403) kecuali memakai model berbayar/Go.
                            Preset NVIDIA NIM memakai API key gratis yang sudah terhubung di OpenCode dan dapat dipanggil langsung dari aplikasi ini.
                            Untuk gambar, model <span class="font-mono">pollinations</span> gratis tanpa API key (batas 1 gambar per 45 detik).
                        </p>
                    </div>
                @endif

                <fieldset @disabled(!$canEdit) class="space-y-4">
                    <div>
                        <label for="ai_api_key" class="adm-label">API Key</label>
                        <input type="password" name="ai_api_key" id="ai_api_key" autocomplete="new-password"
                            placeholder="{{ $maskedKey ? 'Tersimpan: ' . $maskedKey . ' (biarkan kosong untuk mempertahankan)' : 'Masukkan API key layanan AI (mis. nvapi-... atau oc_sk_...)' }}"
                            class="adm-input font-mono">
                        <p class="adm-help">Demi keamanan, API key tidak ditampilkan penuh. Kosongkan kolom ini bila tidak ingin mengganti key.</p>
                        @error('ai_api_key')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="ai_base_url" class="adm-label">Base URL <span class="text-silet-red">*</span></label>
                        <input type="url" name="ai_base_url" id="ai_base_url" x-ref="baseUrl"
                            value="{{ old('ai_base_url', $aiConfig['base_url'] ?? '') }}"
                            placeholder="https://integrate.api.nvidia.com/v1" class="adm-input font-mono text-[13px]">
                        <p class="adm-help">Endpoint AI dengan protokol OpenAI-compatible, mis. NVIDIA NIM, OpenCode Console, atau server lokal.</p>
                        @error('ai_base_url')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="ai_model" class="adm-label">Model Teks <span class="text-silet-red">*</span></label>
                            <input type="text" name="ai_model" id="ai_model" x-ref="model"
                                value="{{ old('ai_model', $aiConfig['model'] ?? '') }}"
                                placeholder="nvidia/nemotron-3.5-lightning-30b-a3b" class="adm-input font-mono text-[13px]">
                            @error('ai_model')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="ai_image_model" class="adm-label">Model Gambar <span class="text-silet-red">*</span></label>
                            <input type="text" name="ai_image_model" id="ai_image_model" x-ref="imageModel"
                                value="{{ old('ai_image_model', $aiConfig['image_model'] ?? '') }}"
                                placeholder="pollinations" class="adm-input font-mono text-[13px]">
                            <p class="adm-help">Gunakan <span class="font-mono">pollinations</span> untuk gambar gratis tanpa API key. Model lain memakai endpoint /images/generations penyedia.</p>
                            @error('ai_image_model')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="ai_temperature" class="adm-label">Temperature (0–2)</label>
                            <input type="number" name="ai_temperature" id="ai_temperature" step="0.1" min="0" max="2"
                                value="{{ old('ai_temperature', $aiConfig['temperature'] ?? 0.7) }}" class="adm-input">
                            <p class="adm-help">Nilai rendah lebih konsisten, nilai tinggi lebih kreatif.</p>
                            @error('ai_temperature')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="ai_max_tokens" class="adm-label">Maks. Token Output</label>
                            <input type="number" name="ai_max_tokens" id="ai_max_tokens" step="1" min="256" max="16000"
                                value="{{ old('ai_max_tokens', $aiConfig['max_tokens'] ?? 8192) }}" class="adm-input">
                            <p class="adm-help">256–16000 token. Disarankan 8192. Model Nemotron di NVIDIA NIM otomatis dijalankan tanpa mode berpikir agar respons cepat dan hemat token.</p>
                            @error('ai_max_tokens')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="ai_system_prompt" class="adm-label">System Prompt Redaksi <span class="text-silet-red">*</span></label>
                        <textarea name="ai_system_prompt" id="ai_system_prompt" rows="5" maxlength="5000"
                            class="adm-input">{{ old('ai_system_prompt', $aiConfig['system_prompt'] ?? '') }}</textarea>
                        <p class="adm-help">Instruksi dasar yang dipakai semua fitur AI Newsroom.</p>
                        @error('ai_system_prompt')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                @if ($canEdit)
                    <div class="mt-5 flex flex-col gap-2 border-t border-stone-100 pt-4 dark:border-stone-800 sm:flex-row">
                        <button type="submit" class="adm-btn adm-btn-primary" data-loading-text="Menyimpan...">
                            <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Pengaturan AI
                        </button>
                    </div>
                @endif
            </form>

            @if ($canEdit)
                <form action="{{ route('admin.ai.settings.test') }}" method="POST" class="adm-card mt-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                    @csrf
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">Uji Koneksi</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-stone-500 dark:text-stone-400">Cek apakah API key dan Base URL dapat terhubung ke endpoint model.</p>
                    </div>
                    <button type="submit" class="adm-btn adm-btn-secondary shrink-0">
                        <x-admin.icon name="bolt" class="h-[18px] w-[18px]" /> Uji Koneksi
                    </button>
                </form>
            @endif
        </section>

        <aside class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-4">
            <section class="adm-card p-4 sm:p-5" aria-labelledby="ai-settings-info">
                <h2 id="ai-settings-info" class="adm-section-title">Cara Kerja</h2>
                <ul class="mt-3 space-y-2.5 text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">
                    <li class="flex gap-2"><x-admin.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Semua fitur AI Newsroom memakai satu konfigurasi ini.</li>
                    <li class="flex gap-2"><x-admin.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Hasil AI selalu ditinjau dulu sebelum disimpan atau diterapkan.</li>
                    <li class="flex gap-2"><x-admin.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Halaman tambah &amp; edit berita tetap bebas AI dan dapat dipakai manual.</li>
                </ul>
            </section>

            @role('admin|editor|super-admin')
                <section class="adm-card p-4 sm:p-5" aria-labelledby="ai-settings-prompts">
                    <h2 id="ai-settings-prompts" class="adm-section-title">Template Gaya Redaksi</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500 dark:text-stone-400">
                        Kelola panduan gaya penulisan yang dipakai AI Article Writer. Data prompt lama tetap dipertahankan dan tetap kompatibel.
                    </p>
                    <a href="{{ route('admin.prompts.index') }}" class="adm-btn adm-btn-sm adm-btn-secondary mt-3 w-full">
                        <x-admin.icon name="sparkles" class="h-4 w-4" /> Kelola Template Gaya Redaksi
                    </a>
                </section>
            @endrole
        </aside>
    </div>
</x-admin-layout>
