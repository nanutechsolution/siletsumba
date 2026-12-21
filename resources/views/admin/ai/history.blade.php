<x-admin-layout title="Riwayat AI">
    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="Riwayat AI"
        description="Telusuri seluruh hasil generasi AI yang pernah dibuat, lengkap dengan status dan tautan untuk meninjau ulang.">
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.ai.history') }}" class="adm-card mb-4 p-3.5 sm:p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <label for="filter-q" class="adm-label">Cari</label>
                <input type="search" name="q" id="filter-q" value="{{ $filters['q'] }}" placeholder="Judul atau prompt..." class="adm-input">
            </div>
            <div class="lg:col-span-3">
                <label for="filter-type" class="adm-label">Jenis</label>
                <select name="type" id="filter-type" class="adm-input">
                    <option value="">Semua Jenis</option>
                    @foreach ($typeLabels as $value => $label)
                        <option value="{{ $value }}" {{ $filters['type'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-status" class="adm-label">Status</label>
                <select name="status" id="filter-status" class="adm-input">
                    <option value="">Semua</option>
                    <option value="generated" {{ $filters['status'] === 'generated' ? 'selected' : '' }}>Siap Ditinjau</option>
                    <option value="applied" {{ $filters['status'] === 'applied' ? 'selected' : '' }}>Diterapkan</option>
                </select>
            </div>
            <div class="flex items-end gap-2 lg:col-span-3">
                <button type="submit" class="adm-btn adm-btn-primary flex-1">
                    <x-admin.icon name="filter" class="h-4 w-4" /> Terapkan
                </button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.ai.history') }}" class="adm-btn adm-btn-secondary">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="space-y-3">
        @forelse ($generations as $item)
            @php
                $detailUrl = match ($item->type) {
                    'article_writer' => route('admin.ai.writer.index', ['generation' => $item->id]),
                    'editor_assistant' => route('admin.ai.editor.index', ['generation' => $item->id]),
                    'fact_check' => route('admin.ai.fact-check.index', ['generation' => $item->id]),
                    'seo_assistant' => route('admin.ai.seo.index', ['generation' => $item->id]),
                    'image_studio' => route('admin.ai.image.index', ['generation' => $item->id]),
                    default => route('admin.ai.history'),
                };
                $icon = match ($item->type) {
                    'article_writer' => 'edit',
                    'editor_assistant' => 'sparkles',
                    'fact_check' => 'shield',
                    'seo_assistant' => 'search',
                    'image_studio' => 'image',
                    default => 'sparkles',
                };
            @endphp
            <article class="adm-card p-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-600 dark:bg-white/[0.05] dark:text-stone-300">
                        <x-admin.icon :name="$icon" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="adm-chip bg-stone-100 text-stone-600 dark:bg-white/[0.06] dark:text-stone-300">{{ $item->typeLabel() }}</span>
                            <span class="adm-chip {{ $item->isApplied() ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' }}">
                                {{ $item->isApplied() ? 'Diterapkan' : 'Siap Ditinjau' }}
                            </span>
                        </div>
                        <h2 class="mt-1.5 line-clamp-2 font-display text-[15px] font-bold leading-snug text-stone-900 dark:text-stone-100">{{ $item->title ?: 'Tanpa judul' }}</h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-stone-500 dark:text-stone-400">
                            <span class="inline-flex items-center gap-1"><x-admin.icon name="user" class="h-3.5 w-3.5" /> {{ $item->user->name ?? 'Sistem' }}</span>
                            <span class="inline-flex items-center gap-1"><x-admin.icon name="clock" class="h-3.5 w-3.5" /> {{ $item->created_at->translatedFormat('d M Y, H:i') }}</span>
                            @if ($item->article)
                                <span class="inline-flex items-center gap-1"><x-admin.icon name="newspaper" class="h-3.5 w-3.5" /> {{ \Illuminate\Support\Str::limit($item->article->title, 40) }}</span>
                            @endif
                        </div>
                        @if ($item->prompt)
                            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-stone-500 dark:text-stone-400">Prompt: {{ \Illuminate\Support\Str::limit($item->prompt, 180) }}</p>
                        @endif
                    </div>
                    <a href="{{ $detailUrl }}" class="adm-btn adm-btn-sm adm-btn-secondary shrink-0">
                        Buka <x-admin.icon name="chevron-right" class="h-4 w-4" />
                    </a>
                </div>
            </article>
        @empty
            <div class="adm-card px-5 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                    <x-admin.icon name="clock" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada riwayat AI yang cocok.</p>
                <a href="{{ route('admin.ai.writer.index') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Mulai dengan AI Writer</a>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        @include('admin.partials.pagination', ['paginator' => $generations])
    </div>
</x-admin-layout>
