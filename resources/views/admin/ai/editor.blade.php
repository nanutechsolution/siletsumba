<x-admin-layout title="AI Editor Assistant">
    @php
        $output = $generation?->output ?? [];
        $input = $generation?->input ?? [];
        $isApplied = $generation?->isApplied() ?? false;
        $selectedSlug = old('article_slug', $article?->slug ?? '');
        $selectedAction = old('action', 'rapikan');
    @endphp

    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="AI Editor Assistant"
        description="Pilih artikel lama, minta saran penyuntingan AI, tinjau perubahannya, lalu terapkan secara manual ke artikel.">
        <x-slot:actions>
            @if ($article)
                <a href="{{ route('admin.articles.edit', $article->slug) }}" class="adm-btn adm-btn-secondary">
                    <x-admin.icon name="edit" class="h-[18px] w-[18px]" /> Buka di Form Edit
                </a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    @if ($articles->isEmpty())
        <div class="adm-card px-5 py-12 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                <x-admin.icon name="newspaper" class="h-6 w-6" />
            </span>
            <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada artikel yang dapat disunting.</p>
            <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tulis berita baru</a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
            {{-- Form pilih artikel & aksi --}}
            <section class="min-w-0 xl:col-span-5" aria-labelledby="editor-form-title">
                <form action="{{ route('admin.ai.editor.generate') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="AI sedang menyunting...">
                    @csrf
                    <h2 id="editor-form-title" class="adm-section-title mb-4">Pilih Artikel &amp; Aksi</h2>

                    <div class="space-y-4">
                        <div>
                            <label for="article_slug" class="adm-label">Artikel <span class="text-silet-red">*</span></label>
                            <select name="article_slug" id="article_slug" required class="adm-input">
                                <option value="">— Pilih artikel —</option>
                                @foreach ($articles as $item)
                                    <option value="{{ $item->slug }}" {{ $selectedSlug === $item->slug ? 'selected' : '' }}>
                                        [{{ ucfirst($item->status) }}] {{ \Illuminate\Support\Str::limit($item->title, 60) }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="adm-help">Penulis hanya dapat memilih draft miliknya sendiri.</p>
                            @error('article_slug')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <span class="adm-label">Aksi Penyuntingan <span class="text-silet-red">*</span></span>
                            <div class="space-y-2">
                                @foreach ($actions as $key => $action)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition has-[:checked]:border-silet-red has-[:checked]:bg-silet-red/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-silet-red border-stone-200 hover:border-stone-300 dark:border-stone-800 dark:hover:border-stone-700 dark:has-[:checked]:bg-silet-red/10">
                                        <input type="radio" name="action" value="{{ $key }}" class="mt-1 h-4 w-4 border-stone-300 text-silet-red focus:ring-silet-red/40 dark:border-stone-600 dark:bg-stone-900"
                                            {{ $selectedAction === $key ? 'checked' : '' }}>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $action['label'] }}</span>
                                            <span class="mt-0.5 block text-xs leading-relaxed text-stone-500 dark:text-stone-400">{{ $action['desc'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('action')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="instruction" class="adm-label">Instruksi Tambahan</label>
                            <textarea name="instruction" id="instruction" rows="3" maxlength="2000"
                                placeholder="Contoh: gunakan gaya reportase, perjelas paragraf pembuka..."
                                class="adm-input">{{ old('instruction', $input['instruction'] ?? '') }}</textarea>
                            @error('instruction')<p class="adm-error">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="adm-btn adm-btn-primary w-full" data-loading-text="AI sedang menyunting...">
                            <x-admin.icon name="sparkles" class="h-[18px] w-[18px]" /> Minta Saran AI
                        </button>
                        <p class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                            Artikel asli tidak akan diubah sampai Anda meninjau hasil dan menekan <span class="font-semibold">Terapkan ke Artikel</span>.
                        </p>
                    </div>
                </form>
            </section>

            {{-- Artikel terpilih --}}
            <section class="min-w-0 xl:col-span-7" aria-labelledby="editor-article-title">
                @if ($article)
                    <div class="adm-card overflow-hidden">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-stone-400">Artikel Terpilih</p>
                                <h2 id="editor-article-title" class="mt-1 font-display text-lg font-bold leading-snug text-stone-900 dark:text-white sm:text-xl">{{ $article->title }}</h2>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-stone-500 dark:text-stone-400">
                                    <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                                    @if ($article->category)
                                        <span class="font-semibold uppercase tracking-wide">{{ $article->category->name }}</span>
                                    @endif
                                    <span>Diperbarui {{ $article->updated_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="article-content max-h-[360px] overflow-y-auto p-4 text-[15px] sm:p-5">
                            {!! $article->content !!}
                        </div>
                    </div>
                @else
                    <div class="adm-card flex h-full min-h-[220px] flex-col items-center justify-center px-5 py-10 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                            <x-admin.icon name="edit" class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Pilih artikel di sebelah kiri untuk mulai menyunting dengan AI.</p>
                        <p class="mt-1 max-w-sm text-xs leading-relaxed text-stone-500 dark:text-stone-400">Setelah memilih, Anda dapat melihat isi artikel sebelum meminta saran penyuntingan.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Hasil review --}}
        @if ($generation && $article)
            <section id="hasil" class="mt-5 scroll-mt-20" aria-labelledby="editor-result-title">
                <div class="adm-card overflow-hidden">
                    <div class="flex flex-col gap-2 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="min-w-0">
                            <h2 id="editor-result-title" class="adm-section-title">Tinjau Perubahan dari AI</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                                {{ $actions[$input['action'] ?? ''] ['label'] ?? 'Penyuntingan' }} · {{ $generation->created_at->diffForHumans() }} · Model {{ $generation->meta['model'] ?? '-' }}
                            </p>
                        </div>
                        <span class="adm-chip w-fit {{ $isApplied ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                            {{ $isApplied ? 'Sudah diterapkan' : 'Belum diterapkan' }}
                        </span>
                    </div>

                    @if (!empty($output['notes']))
                        <div class="border-b border-stone-100 bg-stone-50/70 px-4 py-3.5 dark:border-stone-800 dark:bg-white/[0.02] sm:px-5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Catatan Perubahan</p>
                            <ul class="mt-2 list-inside list-disc space-y-1 text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">
                                @foreach ($output['notes'] as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 p-4 sm:p-5 lg:grid-cols-2">
                        <div class="min-w-0">
                            <p class="adm-label">Versi Asli</p>
                            <div class="adm-card-soft overflow-hidden">
                                <div class="border-b border-stone-200/70 px-4 py-3 dark:border-stone-800">
                                    <p class="font-display text-base font-bold text-stone-900 dark:text-stone-100">{{ $input['original_title'] ?? $article->title }}</p>
                                </div>
                                <div class="article-content max-h-[380px] overflow-y-auto p-4 text-[14px]">
                                    {!! $input['original_content'] ?? $article->content !!}
                                </div>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <p class="adm-label">Usulan AI</p>
                            <div class="adm-card-soft overflow-hidden ring-1 ring-silet-red/20">
                                <div class="border-b border-stone-200/70 px-4 py-3 dark:border-stone-800">
                                    <p class="font-display text-base font-bold text-stone-900 dark:text-stone-100">{{ $output['title'] ?? $article->title }}</p>
                                    @if (($output['title'] ?? $article->title) !== $article->title)
                                        <p class="mt-1 text-[11px] font-medium text-amber-700 dark:text-amber-300">Judul berubah — centang opsi di bawah untuk ikut menerapkan judul baru.</p>
                                    @endif
                                </div>
                                <div class="article-content max-h-[380px] overflow-y-auto p-4 text-[14px]">
                                    {!! $output['content'] ?? '' !!}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-stone-100 bg-stone-50/60 p-4 dark:border-stone-800 dark:bg-white/[0.02] sm:px-5">
                        @if ($isApplied)
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Perubahan AI ini sudah diterapkan ke artikel.</p>
                                <a href="{{ route('admin.articles.edit', $article->fresh()->slug) }}" class="adm-btn adm-btn-sm adm-btn-secondary">
                                    <x-admin.icon name="edit" class="h-4 w-4" /> Buka Artikel
                                </a>
                            </div>
                        @else
                            <form action="{{ route('admin.ai.editor.apply', $generation) }}" method="POST"
                                onsubmit="return confirm('Terapkan perubahan AI ini ke artikel? Artikel akan diperbarui.')" class="space-y-3">
                                @csrf
                                @if (($output['title'] ?? '') !== '' && ($output['title'] ?? '') !== $article->title)
                                    <label class="flex cursor-pointer items-start gap-3 text-sm text-stone-700 dark:text-stone-200">
                                        <input type="checkbox" name="apply_title" value="1" class="adm-check mt-0.5">
                                        <span>Terapkan juga usulan judul baru: <span class="font-semibold">{{ $output['title'] }}</span></span>
                                    </label>
                                @endif
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <button type="submit" class="adm-btn adm-btn-primary" data-loading-text="Menerapkan...">
                                        <x-admin.icon name="check" class="h-[18px] w-[18px]" /> Terapkan ke Artikel
                                    </button>
                                    <a href="{{ route('admin.ai.editor.index', ['article' => $article->slug]) }}" class="adm-btn adm-btn-ghost">Batalkan</a>
                                    <p class="text-[11px] leading-relaxed text-stone-500 sm:ml-auto sm:max-w-xs dark:text-stone-400">
                                        Isi artikel akan diganti dengan usulan AI dan excerpt diperbarui otomatis.
                                    </p>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    @endif
</x-admin-layout>
