<x-admin-layout title="AI Article Writer">
    @php
        $output = $generation?->output ?? [];
        $input = $generation?->input ?? [];
        $isApplied = $generation?->isApplied() ?? false;
        $recentWriter = \App\Models\AiGeneration::query()
            ->forUser(auth()->user())
            ->where('type', 'article_writer')
            ->latest()
            ->take(5)
            ->get();
    @endphp

    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="AI Article Writer"
        description="Ubah fakta dan kutipan menjadi draf berita. Tinjau hasilnya, lalu simpan sebagai draft di Manajemen Berita.">
        <x-slot:actions>
            @role('admin|editor|super-admin')
                <a href="{{ route('admin.prompts.index') }}" class="adm-btn adm-btn-secondary">
                    <x-admin.icon name="sparkles" class="h-[18px] w-[18px]" /> Kelola Template Gaya Redaksi
                </a>
            @endrole
        </x-slot:actions>
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        {{-- Form generate --}}
        <section class="min-w-0 xl:col-span-7" aria-labelledby="writer-form-title">
            <form action="{{ route('admin.ai.writer.generate') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="AI sedang menulis...">
                @csrf
                <div class="mb-4">
                    <h2 id="writer-form-title" class="adm-section-title">Bahan Berita</h2>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Semakin lengkap faktanya, semakin akurat draf yang dihasilkan.</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="title" class="adm-label">Judul / Topik <span class="text-silet-red">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title', $input['title'] ?? '') }}" required
                            placeholder="Contoh: Pembangunan Pasar Wewewa Resmi Dimulai" class="adm-input">
                        @error('title')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="category_id" class="adm-label">Kategori <span class="text-silet-red">*</span></label>
                            <select name="category_id" id="category_id" required class="adm-input">
                                <option value="">— Pilih kategori —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $input['category_id'] ?? '') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="location_short" class="adm-label">Lokasi Singkat</label>
                            <input type="text" name="location_short" id="location_short" value="{{ old('location_short', $input['location_short'] ?? '') }}"
                                placeholder="Wewewa Barat, Sumba Barat Daya" class="adm-input">
                            @error('location_short')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="prompt_id" class="adm-label">Template Gaya Redaksi</label>
                            <select name="prompt_id" id="prompt_id" class="adm-input">
                                <option value="">— Tanpa template —</option>
                                @foreach ($prompts as $prompt)
                                    <option value="{{ $prompt->id }}" {{ old('prompt_id', $input['prompt_id'] ?? '') == $prompt->id ? 'selected' : '' }}>
                                        {{ $prompt->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="adm-help">Panduan gaya dari AI Newsroom → Template Gaya Redaksi (opsional).</p>
                            @error('prompt_id')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="tone" class="adm-label">Gaya Bahasa</label>
                                <select name="tone" id="tone" class="adm-input">
                                    @foreach (['profesional dan lugas', 'hangat dan humanis', 'formal', 'santai dan mudah dipahami'] as $tone)
                                        <option value="{{ $tone }}" {{ old('tone', $input['tone'] ?? 'profesional dan lugas') === $tone ? 'selected' : '' }}>{{ ucfirst($tone) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="length" class="adm-label">Panjang</label>
                                <select name="length" id="length" class="adm-input">
                                    @foreach (['pendek' => 'Pendek', 'sedang' => 'Sedang', 'panjang' => 'Panjang'] as $value => $label)
                                        <option value="{{ $value }}" {{ old('length', $input['length'] ?? 'sedang') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="facts" class="adm-label">Fakta / Kronologi <span class="text-silet-red">*</span></label>
                        <textarea name="facts" id="facts" rows="6" required
                            placeholder="Tulis kronologi kejadian, data, angka, nama pihak terkait, dan poin penting lainnya..."
                            class="adm-input">{{ old('facts', $input['facts'] ?? '') }}</textarea>
                        @error('facts')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="quotes" class="adm-label">Kutipan / Narasumber</label>
                        <textarea name="quotes" id="quotes" rows="3"
                            placeholder="Contoh: &quot;Kami targetkan selesai akhir tahun,&quot; kata Kepala Dinas..."
                            class="adm-input">{{ old('quotes', $input['quotes'] ?? '') }}</textarea>
                        @error('quotes')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="instruction" class="adm-label">Instruksi Tambahan</label>
                        <textarea name="instruction" id="instruction" rows="2"
                            placeholder="Contoh: tekankan dampak bagi pedagang lokal, sertakan sudut pandang warga."
                            class="adm-input">{{ old('instruction', $input['instruction'] ?? '') }}</textarea>
                        @error('instruction')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="adm-btn adm-btn-primary w-full sm:w-auto" data-loading-text="AI sedang menulis...">
                        <x-admin.icon name="sparkles" class="h-[18px] w-[18px]" /> Generate Draf Berita
                    </button>
                    <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                        Hasil AI tidak langsung diterbitkan. Anda harus meninjau dan menekan <span class="font-semibold">Simpan sebagai Draft</span> terlebih dahulu.
                    </p>
                </div>
            </form>
        </section>

        {{-- Riwayat writer --}}
        <aside class="min-w-0 xl:col-span-5">
            <section class="adm-card overflow-hidden" aria-labelledby="writer-recent-title">
                <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                    <div class="min-w-0">
                        <h2 id="writer-recent-title" class="adm-section-title">Draf Writer Terakhir</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Klik untuk meninjau kembali</p>
                    </div>
                    <a href="{{ route('admin.ai.history', ['type' => 'article_writer']) }}" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-silet-red hover:underline dark:text-red-400">
                        Semua <x-admin.icon name="chevron-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
                <ul class="divide-y divide-stone-100 dark:divide-stone-800">
                    @forelse ($recentWriter as $item)
                        <li>
                            <a href="{{ route('admin.ai.writer.index', ['generation' => $item->id]) }}#hasil"
                                class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-stone-50/70 dark:hover:bg-white/[0.02] sm:px-5 {{ $generation && $generation->id === $item->id ? 'bg-silet-red/[0.04]' : '' }}">
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 font-display text-sm font-semibold leading-snug text-stone-900 dark:text-stone-100">{{ $item->title ?: 'Tanpa judul' }}</span>
                                    <span class="mt-1 block text-[11px] text-stone-500 dark:text-stone-400">{{ $item->created_at->diffForHumans() }}</span>
                                </span>
                                <span class="adm-chip shrink-0 {{ $item->isApplied() ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                                    {{ $item->isApplied() ? 'Draft' : 'Ditinjau' }}
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-stone-500 dark:text-stone-400">Belum ada draf dari AI Writer.</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>

    {{-- Hasil AI --}}
    @if ($generation)
        <section id="hasil" class="mt-5 scroll-mt-20" aria-labelledby="writer-result-title">
            <div class="adm-card overflow-hidden">
                <div class="flex flex-col gap-2 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="min-w-0">
                        <h2 id="writer-result-title" class="adm-section-title">Tinjau Hasil AI</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                            Dibuat {{ $generation->created_at->diffForHumans() }} · Model {{ $generation->meta['model'] ?? '-' }}
                        </p>
                    </div>
                    <span class="adm-chip w-fit {{ $isApplied ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                        {{ $isApplied ? 'Sudah disimpan sebagai draft' : 'Menunggu persetujuan' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-5 p-4 sm:p-5 xl:grid-cols-2">
                    {{-- Preview hasil --}}
                    <div class="min-w-0">
                        <p class="adm-label">Pratinjau Berita</p>
                        <article class="adm-card-soft overflow-hidden">
                            <div class="border-b border-stone-200/70 p-4 dark:border-stone-800">
                                <h3 class="font-display text-xl font-bold leading-snug text-stone-900 dark:text-white">{{ $output['title'] ?? $generation->title }}</h3>
                                @if (!empty($output['excerpt']))
                                    <p class="mt-2 text-sm leading-relaxed text-stone-500 dark:text-stone-400">{{ $output['excerpt'] }}</p>
                                @endif
                                @if (!empty($output['tags']))
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach ($output['tags'] as $tag)
                                            <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-stone-600 ring-1 ring-stone-200 dark:bg-white/[0.05] dark:text-stone-300 dark:ring-stone-700">#{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="article-content max-h-[420px] overflow-y-auto bg-white p-4 text-[15px] dark:bg-transparent">
                                {!! $output['content'] ?? '' !!}
                            </div>
                        </article>
                    </div>

                    {{-- Form simpan draft --}}
                    <div class="min-w-0">
                        @if ($isApplied)
                            <div class="adm-card-soft p-4">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        <x-admin.icon name="check-circle" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0 text-sm">
                                        <p class="font-semibold text-stone-900 dark:text-stone-100">Hasil AI sudah disimpan sebagai draft.</p>
                                        <p class="mt-1 text-[13px] leading-relaxed text-stone-500 dark:text-stone-400">
                                            Artikel tersimpan di Manajemen Berita dengan status draft dan belum tampil ke publik.
                                        </p>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-sm adm-btn-primary">Buka Manajemen Berita</a>
                                            @if ($generation->article)
                                                <a href="{{ route('admin.articles.edit', $generation->article->slug) }}" class="adm-btn adm-btn-sm adm-btn-secondary">Edit Artikel Draft</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <form action="{{ route('admin.ai.writer.save-draft') }}" method="POST" class="adm-card-soft p-4" data-loading data-loading-text="Menyimpan draft...">
                                @csrf
                                <input type="hidden" name="generation_id" value="{{ $generation->id }}">
                                <p class="mb-3 text-[13px] font-semibold text-stone-800 dark:text-stone-200">Simpan sebagai Draft</p>

                                <div class="space-y-3.5">
                                    <div>
                                        <label for="draft_title" class="adm-label">Judul Artikel <span class="text-silet-red">*</span></label>
                                        <textarea name="title" id="draft_title" rows="2" required maxlength="255" class="adm-input">{{ old('title', $output['title'] ?? $generation->title) }}</textarea>
                                        @error('title')<p class="adm-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                        <div>
                                            <label for="draft_category" class="adm-label">Kategori <span class="text-silet-red">*</span></label>
                                            <select name="category_id" id="draft_category" required class="adm-input">
                                                <option value="">— Pilih kategori —</option>
                                                @foreach ($categories as $category)
                                                    <option value="{{ $category->id }}" {{ old('category_id', $input['category_id'] ?? '') == $category->id ? 'selected' : '' }}>
                                                        {{ $category->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('category_id')<p class="adm-error">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label for="draft_location" class="adm-label">Lokasi Singkat</label>
                                            <input type="text" name="location_short" id="draft_location" maxlength="255"
                                                value="{{ old('location_short', $input['location_short'] ?? '') }}" class="adm-input">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="draft_tags" class="adm-label">Tag</label>
                                        <input type="text" name="tags" id="draft_tags" maxlength="600"
                                            value="{{ old('tags', implode(', ', $output['tags'] ?? [])) }}"
                                            placeholder="Pisahkan dengan koma, contoh: Sumba, Ekonomi" class="adm-input">
                                        <p class="adm-help">Tag baru akan dibuat otomatis bila belum ada.</p>
                                    </div>
                                    <div>
                                        <label for="draft_excerpt" class="adm-label">Ringkasan (Excerpt)</label>
                                        <textarea name="excerpt" id="draft_excerpt" rows="3" maxlength="500" class="adm-input">{{ old('excerpt', $output['excerpt'] ?? '') }}</textarea>
                                    </div>

                                    <div class="flex flex-col gap-2 border-t border-stone-200/70 pt-4 dark:border-stone-800 sm:flex-row">
                                        <button type="submit" class="adm-btn adm-btn-primary flex-1" data-loading-text="Menyimpan draft...">
                                            <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan sebagai Draft
                                        </button>
                                        <a href="{{ route('admin.ai.writer.index') }}" class="adm-btn adm-btn-ghost">Tutup</a>
                                    </div>
                                    <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                                        Artikel akan dibuat dengan status <span class="font-semibold">Draft</span> dan dapat diedit manual di Manajemen Berita.
                                    </p>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif
</x-admin-layout>
