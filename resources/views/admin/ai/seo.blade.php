<x-admin-layout title="AI SEO Assistant">
    @php
        $output = $generation?->output ?? [];
        $input = $generation?->input ?? [];
        $isApplied = $generation?->isApplied() ?? false;
    @endphp

    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="AI SEO Assistant"
        description="Buat meta title, meta description, slug, dan kata kunci SEO dari artikel atau naskah berita.">
        <x-slot:actions>
            @if ($generation?->article)
                <a href="{{ route('admin.articles.edit', $generation->article->fresh()->slug) }}" class="adm-btn adm-btn-secondary">
                    <x-admin.icon name="edit" class="h-[18px] w-[18px]" /> Buka Artikel
                </a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        <section class="min-w-0 xl:col-span-5" aria-labelledby="seo-form-title">
            <form action="{{ route('admin.ai.seo.generate') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="Menganalisis SEO...">
                @csrf
                <h2 id="seo-form-title" class="adm-section-title mb-1">Analisis SEO</h2>
                <p class="mb-4 text-xs leading-relaxed text-stone-500 dark:text-stone-400">Pilih artikel untuk memakai judul &amp; isinya, atau isi naskah manual di bawah.</p>

                <div class="space-y-4">
                    <div>
                        <label for="seo_article_slug" class="adm-label">Artikel (opsional)</label>
                        <select name="article_slug" id="seo_article_slug" class="adm-input">
                            <option value="">— Isi manual —</option>
                            @foreach ($articles as $item)
                                <option value="{{ $item->slug }}" {{ old('article_slug', $input['article_slug'] ?? '') === $item->slug ? 'selected' : '' }}>
                                    [{{ ucfirst($item->status) }}] {{ \Illuminate\Support\Str::limit($item->title, 60) }}
                                </option>
                            @endforeach
                        </select>
                        @error('article_slug')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="seo_title" class="adm-label">Judul Berita</label>
                        <input type="text" name="title" id="seo_title" maxlength="255"
                            value="{{ old('title', $input['title'] ?? '') }}" placeholder="Judul berita" class="adm-input">
                        @error('title')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="seo_content" class="adm-label">Isi Berita</label>
                        <textarea name="content" id="seo_content" rows="7" maxlength="30000"
                            placeholder="Tempel isi berita di sini..."
                            class="adm-input">{{ old('content', $input['content'] ?? '') }}</textarea>
                        @error('content')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="focus_keyword" class="adm-label">Kata Kunci Fokus</label>
                        <input type="text" name="focus_keyword" id="focus_keyword" maxlength="100"
                            value="{{ old('focus_keyword', $input['focus_keyword'] ?? '') }}"
                            placeholder="Contoh: pasar wewewa" class="adm-input">
                    </div>

                    <button type="submit" class="adm-btn adm-btn-primary w-full" data-loading-text="Menganalisis SEO...">
                        <x-admin.icon name="search" class="h-[18px] w-[18px]" /> Buat Saran SEO
                    </button>
                </div>
            </form>
        </section>

        <section class="min-w-0 xl:col-span-7" aria-labelledby="seo-result-title">
            @if ($generation)
                <div class="adm-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                        <div class="min-w-0">
                            <h2 id="seo-result-title" class="adm-section-title">Saran SEO</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ $generation->created_at->diffForHumans() }} · Model {{ $generation->meta['model'] ?? '-' }}</p>
                        </div>
                        <span class="adm-chip shrink-0 {{ $isApplied ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                            {{ $isApplied ? 'Sudah diterapkan' : 'Siap ditinjau' }}
                        </span>
                    </div>

                    <div class="space-y-4 p-4 sm:p-5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="adm-card-soft p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Meta Title</p>
                                <p class="mt-1.5 font-display text-[15px] font-bold leading-snug text-stone-900 dark:text-stone-100">{{ $output['meta_title'] ?? '-' }}</p>
                                <p class="mt-1 text-[11px] text-stone-400">{{ mb_strlen((string) ($output['meta_title'] ?? '')) }} karakter</p>
                            </div>
                            <div class="adm-card-soft p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Slug</p>
                                <p class="mt-1.5 break-all font-mono text-[13px] font-semibold text-stone-800 dark:text-stone-100">{{ $output['slug'] ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="adm-card-soft p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Meta Description</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-stone-700 dark:text-stone-200">{{ $output['meta_description'] ?? '-' }}</p>
                            <p class="mt-1 text-[11px] text-stone-400">{{ mb_strlen((string) ($output['meta_description'] ?? '')) }} karakter</p>
                        </div>

                        @if (!empty($output['keywords']))
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Kata Kunci</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($output['keywords'] as $keyword)
                                        <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-700 dark:bg-white/[0.06] dark:text-stone-200">{{ $keyword }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (!empty($output['suggestions']))
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Saran Perbaikan</p>
                                <ul class="mt-2 list-inside list-disc space-y-1.5 text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">
                                    @foreach ($output['suggestions'] as $suggestion)
                                        <li>{{ $suggestion }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="border-t border-stone-100 pt-4 dark:border-stone-800">
                            @if (!$generation->article)
                                <p class="text-[13px] leading-relaxed text-stone-500 dark:text-stone-400">
                                    Hasil ini dibuat dari naskah manual. Salin metadata di atas ke form artikel saat Anda menulis berita.
                                </p>
                            @elseif ($isApplied)
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Perubahan SEO sudah diterapkan ke artikel.</p>
                                    <a href="{{ route('admin.articles.edit', $generation->article->fresh()->slug) }}" class="adm-btn adm-btn-sm adm-btn-secondary">Buka Artikel</a>
                                </div>
                            @else
                                <form action="{{ route('admin.ai.seo.apply', $generation) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <p class="text-[13px] font-semibold text-stone-800 dark:text-stone-200">Pilih perubahan yang akan diterapkan:</p>
                                    <label class="flex cursor-pointer items-start gap-3 text-sm text-stone-700 dark:text-stone-200">
                                        <input type="checkbox" name="apply_title" value="1" class="adm-check mt-0.5">
                                        <span>Terapkan <span class="font-semibold">Meta Title</span> sebagai judul artikel</span>
                                    </label>
                                    <label class="flex cursor-pointer items-start gap-3 text-sm text-stone-700 dark:text-stone-200">
                                        <input type="checkbox" name="apply_excerpt" value="1" class="adm-check mt-0.5">
                                        <span>Terapkan <span class="font-semibold">Meta Description</span> sebagai excerpt</span>
                                    </label>
                                    <label class="flex cursor-pointer items-start gap-3 text-sm text-stone-700 dark:text-stone-200">
                                        <input type="checkbox" name="apply_slug" value="1" class="adm-check mt-0.5">
                                        <span>Ganti <span class="font-semibold">slug</span> artikel menjadi <span class="font-mono">{{ $output['slug'] ?? '-' }}</span></span>
                                    </label>
                                    <div class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-center">
                                        <button type="submit" class="adm-btn adm-btn-primary" data-loading-text="Menerapkan...">
                                            <x-admin.icon name="check" class="h-[18px] w-[18px]" /> Terapkan Perubahan SEO
                                        </button>
                                        <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">Artikel asli hanya berubah setelah tombol ini ditekan.</p>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="adm-card flex h-full min-h-[260px] flex-col items-center justify-center px-5 py-10 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                        <x-admin.icon name="search" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada saran SEO.</p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-stone-500 dark:text-stone-400">Pilih artikel atau isi naskah di sebelah kiri untuk mulai analisis.</p>
                </div>
            @endif
        </section>
    </div>
</x-admin-layout>
