<x-admin-layout title="AI Newsroom">
    <x-admin.page-header
        eyebrow="Pusat AI Redaksi"
        title="AI Newsroom"
        description="Satu pusat untuk menulis, menyunting, memeriksa fakta, mengoptimalkan SEO, dan membuat gambar berita dengan AI.">
        <x-slot:actions>
            <a href="{{ route('admin.ai.writer.index') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="sparkles" class="h-[18px] w-[18px]" /> Tulis dengan AI
            </a>
            <a href="{{ route('admin.ai.settings.index') }}" class="adm-btn adm-btn-secondary">
                <x-admin.icon name="settings" class="h-[18px] w-[18px]" /> Pengaturan AI
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    {{-- Statistik --}}
    <section aria-label="Statistik AI Newsroom" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="adm-card p-4 sm:p-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400">
                <x-admin.icon name="sparkles" class="h-5 w-5" />
            </span>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($stats['total']) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Total Generasi AI</p>
        </div>

        <div class="adm-card p-4 sm:p-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                <x-admin.icon name="check-circle" class="h-5 w-5" />
            </span>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($stats['drafts']) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Draft Tersimpan</p>
        </div>

        <div class="adm-card p-4 sm:p-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sumba-gold/10 text-sumba-gold dark:bg-sumba-gold/15 dark:text-amber-400">
                <x-admin.icon name="image" class="h-5 w-5" />
            </span>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($stats['images']) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Gambar AI dibuat</p>
        </div>

        <div class="adm-card p-4 sm:p-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                <x-admin.icon name="clock" class="h-5 w-5" />
            </span>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($stats['today']) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Aktivitas Hari Ini</p>
        </div>
    </section>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:mt-6 sm:gap-5 xl:grid-cols-12">
        {{-- Fitur AI --}}
        <section class="xl:col-span-7" aria-labelledby="ai-features-title">
            <h2 id="ai-features-title" class="adm-section-title mb-3">Mulai Bekerja</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ([
                    ['route' => 'admin.ai.writer.index', 'icon' => 'edit', 'title' => 'AI Article Writer', 'desc' => 'Susun draf berita dari fakta & kutipan, lalu simpan sebagai draft.'],
                    ['route' => 'admin.ai.editor.index', 'icon' => 'sparkles', 'title' => 'AI Editor Assistant', 'desc' => 'Pilih artikel lama, tinjau revisi AI, lalu terapkan manual.'],
                    ['route' => 'admin.ai.fact-check.index', 'icon' => 'shield', 'title' => 'AI Fact-Checking', 'desc' => 'Periksa klaim berita dan lihat status dukungan tiap klaim.'],
                    ['route' => 'admin.ai.seo.index', 'icon' => 'search', 'title' => 'AI SEO Assistant', 'desc' => 'Buat meta title, deskripsi, slug, dan kata kunci SEO.'],
                    ['route' => 'admin.ai.image.index', 'icon' => 'image', 'title' => 'AI Image Studio', 'desc' => 'Buat gambar ilustrasi berita dan lampirkan ke artikel.'],
                    ['route' => 'admin.ai.history', 'icon' => 'clock', 'title' => 'Riwayat AI', 'desc' => 'Telusuri seluruh hasil generasi AI redaksi.'],
                ] as $feature)
                    <a href="{{ route($feature['route']) }}" class="adm-card group flex items-start gap-3 p-4 transition hover:border-silet-red/40 hover:shadow-md sm:p-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-600 transition group-hover:bg-silet-red group-hover:text-white dark:bg-white/[0.05] dark:text-stone-300">
                            <x-admin.icon :name="$feature['icon']" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-display text-[15px] font-bold text-stone-900 dark:text-white">{{ $feature['title'] }}</span>
                                <x-admin.icon name="chevron-right" class="h-4 w-4 shrink-0 text-stone-400 transition group-hover:translate-x-0.5 group-hover:text-silet-red" />
                            </span>
                            <span class="mt-1 block text-xs leading-relaxed text-stone-500 dark:text-stone-400">{{ $feature['desc'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Aktivitas terbaru & status --}}
        <div class="space-y-4 sm:space-y-5 xl:col-span-5">
            <section class="adm-card p-4 sm:p-5" aria-labelledby="ai-model-status">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="ai-model-status" class="adm-section-title">Status Layanan AI</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Konfigurasi aktif untuk semua fitur</p>
                    </div>
                    <span class="adm-chip shrink-0 {{ $configured ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                        {{ $configured ? 'Terhubung' : 'Belum diatur' }}
                    </span>
                </div>
                <dl class="mt-4 space-y-2.5 text-[13px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-stone-500 dark:text-stone-400">Model teks</dt>
                        <dd class="truncate font-semibold text-stone-800 dark:text-stone-100">{{ $aiConfig['model'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-stone-500 dark:text-stone-400">Model gambar</dt>
                        <dd class="truncate font-semibold text-stone-800 dark:text-stone-100">{{ $aiConfig['image_model'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-stone-500 dark:text-stone-400">Base URL</dt>
                        <dd class="truncate font-semibold text-stone-800 dark:text-stone-100">{{ $aiConfig['base_url'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-stone-500 dark:text-stone-400">API key</dt>
                        <dd class="truncate font-mono text-xs font-semibold text-stone-800 dark:text-stone-100">{{ $maskedKey ?: 'Belum diisi' }}</dd>
                    </div>
                </dl>
                <a href="{{ route('admin.ai.settings.index') }}" class="adm-btn adm-btn-sm adm-btn-secondary mt-4 w-full">
                    <x-admin.icon name="settings" class="h-4 w-4" /> Kelola Pengaturan AI
                </a>
            </section>

            <section class="adm-card overflow-hidden" aria-labelledby="ai-recent-title">
                <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                    <div class="min-w-0">
                        <h2 id="ai-recent-title" class="adm-section-title">Aktivitas Terbaru</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">5 generasi AI terakhir</p>
                    </div>
                    <a href="{{ route('admin.ai.history') }}" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-silet-red hover:underline dark:text-red-400">
                        Semua <x-admin.icon name="chevron-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
                <ul class="divide-y divide-stone-100 dark:divide-stone-800">
                    @forelse ($recent as $item)
                        @php
                            $detailUrl = match ($item->type) {
                                'article_writer' => route('admin.ai.writer.index', ['generation' => $item->id]),
                                'editor_assistant' => route('admin.ai.editor.index', ['generation' => $item->id]),
                                'fact_check' => route('admin.ai.fact-check.index', ['generation' => $item->id]),
                                'seo_assistant' => route('admin.ai.seo.index', ['generation' => $item->id]),
                                'image_studio' => route('admin.ai.image.index', ['generation' => $item->id]),
                                default => route('admin.ai.history'),
                            };
                        @endphp
                        <li>
                            <a href="{{ $detailUrl }}" class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-stone-50/70 dark:hover:bg-white/[0.02] sm:px-5">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-stone-500 dark:bg-white/[0.05] dark:text-stone-300">
                                    <x-admin.icon :name="match ($item->type) {
                                        'article_writer' => 'edit',
                                        'editor_assistant' => 'sparkles',
                                        'fact_check' => 'shield',
                                        'seo_assistant' => 'search',
                                        'image_studio' => 'image',
                                        default => 'sparkles',
                                    }" class="h-4 w-4" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $item->title ?: $item->typeLabel() }}</span>
                                    <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-stone-500 dark:text-stone-400">
                                        <span>{{ $item->typeLabel() }}</span>
                                        <span class="text-stone-300 dark:text-stone-600">•</span>
                                        <span>{{ $item->created_at->diffForHumans() }}</span>
                                    </span>
                                </span>
                                <span class="adm-chip mt-0.5 shrink-0 {{ $item->isApplied() ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                                    {{ $item->isApplied() ? 'Diterapkan' : 'Ditinjau' }}
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                                <x-admin.icon name="sparkles" class="h-6 w-6" />
                            </span>
                            <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada aktivitas AI.</p>
                            <a href="{{ route('admin.ai.writer.index') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Mulai dengan AI Writer</a>
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-admin-layout>
