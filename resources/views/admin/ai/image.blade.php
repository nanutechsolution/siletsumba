<x-admin-layout title="AI Image Studio">
    @php
        $output = $generation?->output ?? [];
        $input = $generation?->input ?? [];
        $isApplied = $generation?->isApplied() ?? false;
        $imageUrl = !empty($output['path']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($output['path']) : null;
        $aspectClass = match ($output['size'] ?? ($input['size'] ?? 'square')) {
            'portrait' => 'aspect-[2/3] max-w-[280px]',
            'landscape' => 'aspect-[3/2]',
            default => 'aspect-square max-w-[420px]',
        };
    @endphp

    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="AI Image Studio"
        description="Buat gambar ilustrasi untuk berita dan lampirkan hasilnya ke artikel sebagai gambar utama.">
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        <section class="min-w-0 xl:col-span-5" aria-labelledby="image-form-title">
            <form action="{{ route('admin.ai.image.generate') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="Membuat gambar...">
                @csrf
                <h2 id="image-form-title" class="adm-section-title mb-1">Buat Gambar AI</h2>
                <p class="mb-4 text-xs leading-relaxed text-stone-500 dark:text-stone-400">Tulis deskripsi visual yang jelas. Hindari menampilkan wajah tokoh nyata atau teks kecil di dalam gambar.</p>

                <div class="space-y-4">
                    <div>
                        <label for="prompt" class="adm-label">Deskripsi Gambar <span class="text-silet-red">*</span></label>
                        <textarea name="prompt" id="prompt" rows="5" required minlength="3" maxlength="2000"
                            placeholder="Contoh: suasana pasar tradisional di Sumba Barat Daya pagi hari, pedagang lokal, warna hangat, foto jurnalistik..."
                            class="adm-input">{{ old('prompt', $input['prompt'] ?? '') }}</textarea>
                        @error('prompt')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <span class="adm-label">Ukuran <span class="text-silet-red">*</span></span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ([
                                'square' => ['label' => 'Persegi', 'desc' => '1:1'],
                                'portrait' => ['label' => 'Potret', 'desc' => '2:3'],
                                'landscape' => ['label' => 'Lanskap', 'desc' => '3:2'],
                            ] as $value => $option)
                                <label class="flex cursor-pointer flex-col items-center rounded-xl border border-stone-200 bg-white p-3 text-center transition has-[:checked]:border-silet-red has-[:checked]:bg-silet-red/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-silet-red hover:border-stone-300 dark:border-stone-800 dark:bg-white/[0.02] dark:hover:border-stone-700">
                                    <input type="radio" name="size" value="{{ $value }}" class="sr-only" {{ old('size', $input['size'] ?? 'square') === $value ? 'checked' : '' }}>
                                    <span class="text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $option['label'] }}</span>
                                    <span class="mt-0.5 text-[11px] text-stone-400">{{ $option['desc'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('size')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="adm-btn adm-btn-primary w-full" data-loading-text="Membuat gambar...">
                        <x-admin.icon name="image" class="h-[18px] w-[18px]" /> Generate Gambar
                    </button>
                    <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                        Gambar disimpan di penyimpanan publik aplikasi dan dapat dilampirkan ke artikel dari hasil di samping.
                    </p>
                </div>
            </form>
        </section>

        <section class="min-w-0 xl:col-span-7" aria-labelledby="image-result-title">
            @if ($generation)
                <div class="adm-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                        <div class="min-w-0">
                            <h2 id="image-result-title" class="adm-section-title">Hasil Gambar AI</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ $generation->created_at->diffForHumans() }} · {{ $output['model'] ?? '-' }} · {{ $output['size'] ?? '-' }}</p>
                        </div>
                        <span class="adm-chip shrink-0 {{ $isApplied ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                            {{ $isApplied ? 'Sudah dipakai' : 'Siap digunakan' }}
                        </span>
                    </div>

                    <div class="space-y-4 p-4 sm:p-5">
                        <div class="adm-card-soft overflow-hidden p-3">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="Hasil gambar AI: {{ $generation->title }}"
                                    class="mx-auto w-full rounded-xl object-contain {{ $aspectClass }}">
                            @else
                                <p class="py-6 text-center text-sm text-stone-500">File gambar tidak tersedia.</p>
                            @endif
                        </div>

                        <div class="adm-card-soft p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Prompt</p>
                            <p class="mt-1.5 text-[13px] leading-relaxed text-stone-700 dark:text-stone-200">{{ $input['prompt'] ?? $generation->prompt }}</p>
                            @if (!empty($output['revised_prompt']))
                                <p class="mt-2 text-[11px] leading-relaxed text-stone-400">Prompt diperbaiki model: {{ $output['revised_prompt'] }}</p>
                            @endif
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row">
                            @if ($imageUrl)
                                <a href="{{ $imageUrl }}" target="_blank" rel="noopener" class="adm-btn adm-btn-secondary">
                                    <x-admin.icon name="external" class="h-4 w-4" /> Buka / Unduh Gambar
                                </a>
                            @endif
                            @if ($generation->article)
                                <a href="{{ route('admin.articles.edit', $generation->article->slug) }}" class="adm-btn adm-btn-ghost">Lihat Artikel Terkait</a>
                            @endif
                        </div>

                        <div class="border-t border-stone-100 pt-4 dark:border-stone-800">
                            @if ($isApplied)
                                <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Gambar ini sudah dilampirkan ke artikel.</p>
                            @elseif ($articles->isEmpty())
                                <p class="text-[13px] leading-relaxed text-stone-500 dark:text-stone-400">Belum ada artikel yang dapat dilampiri gambar. Buat artikel terlebih dahulu di Manajemen Berita.</p>
                            @else
                                <form action="{{ route('admin.ai.image.attach', $generation) }}" method="POST" class="space-y-3" data-loading data-loading-text="Melampirkan...">
                                    @csrf
                                    <label for="attach_article" class="adm-label">Lampirkan ke Artikel</label>
                                    <select name="article_slug" id="attach_article" required class="adm-input">
                                        <option value="">— Pilih artikel —</option>
                                        @foreach ($articles as $item)
                                            <option value="{{ $item->slug }}">[{{ ucfirst($item->status) }}] {{ \Illuminate\Support\Str::limit($item->title, 60) }}</option>
                                        @endforeach
                                    </select>
                                    @error('article_slug')<p class="adm-error">{{ $message }}</p>@enderror
                                    <button type="submit" class="adm-btn adm-btn-primary" data-loading-text="Melampirkan...">
                                        <x-admin.icon name="image" class="h-[18px] w-[18px]" /> Tambahkan ke Artikel
                                    </button>
                                    <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">Gambar ditambahkan ke koleksi media artikel tanpa menghapus gambar lama.</p>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="adm-card flex h-full min-h-[260px] flex-col items-center justify-center px-5 py-10 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                        <x-admin.icon name="image" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada gambar yang dipilih.</p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-stone-500 dark:text-stone-400">Tulis deskripsi di sebelah kiri untuk membuat gambar ilustrasi berita.</p>
                </div>
            @endif
        </section>
    </div>

    @if ($recent->isNotEmpty())
        <section class="mt-5" aria-labelledby="image-recent-title">
            <h2 id="image-recent-title" class="adm-section-title mb-3">Gambar Terakhir</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($recent as $item)
                    @php $thumbUrl = !empty($item->output['path']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->output['path']) : null; @endphp
                    <a href="{{ route('admin.ai.image.index', ['generation' => $item->id]) }}#hasil"
                        class="adm-card group overflow-hidden transition hover:border-silet-red/40 {{ $generation && $generation->id === $item->id ? 'ring-2 ring-silet-red/50' : '' }}">
                        <div class="aspect-square overflow-hidden bg-stone-100 dark:bg-white/5">
                            @if ($thumbUrl)
                                <img src="{{ $thumbUrl }}" alt="{{ $item->title }}" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-stone-400"><x-admin.icon name="image" class="h-6 w-6" /></span>
                            @endif
                        </div>
                        <p class="truncate px-2.5 py-2 text-[11px] font-medium text-stone-600 dark:text-stone-300">{{ \Illuminate\Support\Str::limit($item->title, 40) }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-admin-layout>
