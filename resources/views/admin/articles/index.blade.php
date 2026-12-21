<x-admin-layout title="Berita">
    @php
        $authUser = Auth::user();
        $canManage = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
        $canMassDelete = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
        $canUnpublish = $authUser->hasAnyRole(['admin', 'editor']);
    @endphp

    <x-admin.page-header
        eyebrow="Redaksi"
        title="Manajemen Berita"
        description="Kelola, tinjau, dan terbitkan seluruh tulisan redaksi.">
        <x-slot:actions>
            <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" />
                Tulis Berita
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Form mass delete (dipasang via atribut form agar tidak nested) --}}
    @if ($canMassDelete)
        <form id="mass-delete-form" action="{{ route('admin.articles.destroy.mass') }}" method="POST"
            onsubmit="return confirm('Hapus semua berita yang dipilih? Tindakan ini tidak dapat dibatalkan.')">
            @csrf
            @method('DELETE')
        </form>
    @endif

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $articles->total() }}</span> berita
            @if ($articles->total() > 0)
                <span class="text-stone-300 dark:text-stone-600">·</span> halaman {{ $articles->currentPage() }} dari {{ $articles->lastPage() }}
            @endif
        </p>
        @if ($canMassDelete)
            <button type="submit" form="mass-delete-form" id="mass-delete-btn" disabled
                class="adm-btn adm-btn-sm adm-btn-danger-soft disabled:cursor-not-allowed disabled:opacity-45">
                <x-admin.icon name="trash" class="h-4 w-4" />
                <span>Hapus Terpilih (<span id="selected-count">0</span>)</span>
            </button>
        @endif
    </div>

    {{-- ===== Mobile & Tablet cards ===== --}}
    <div class="space-y-3 md:hidden">
        @forelse ($articles as $article)
            @php
                $thumb = null;
                if ($article->hasMedia('images')) {
                    try { $thumb = $article->getFirstMedia('images')->getUrl('thumb'); } catch (\Throwable $e) { $thumb = $article->getFirstMedia('images')->getUrl(); }
                }
            @endphp
            <article class="adm-card overflow-hidden">
                <div class="flex gap-3 p-3.5">
                    @if ($canMassDelete)
                        <label class="flex shrink-0 cursor-pointer items-start pt-1">
                            <input type="checkbox" name="selected_articles[]" value="{{ $article->slug }}"
                                form="mass-delete-form"
                                class="article-checkbox adm-check" aria-label="Pilih {{ $article->title }}">
                        </label>
                    @endif

                    <div class="relative h-[74px] w-[104px] shrink-0 overflow-hidden rounded-xl bg-stone-100 img-placeholder dark:bg-white/5">
                        @if ($thumb)
                            <img src="{{ $thumb }}" alt="{{ $article->title }}" loading="lazy"
                                class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full w-full items-center justify-center text-stone-400">
                                <x-admin.icon name="image" class="h-6 w-6" />
                            </span>
                        @endif
                        @if ($article->is_breaking)
                            <span class="absolute left-1.5 top-1.5 rounded-md bg-silet-red px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white shadow">
                                Breaking
                            </span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                            @if ($article->category)
                                <span class="truncate text-[11px] font-semibold uppercase tracking-wide text-stone-400">
                                    {{ $article->category->name }}
                                </span>
                            @endif
                        </div>
                        <h3 class="mt-1.5 line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">
                            {{ $article->title }}
                        </h3>
                        <p class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] text-stone-500 dark:text-stone-400">
                            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                <x-admin.icon name="clock" class="h-3.5 w-3.5 shrink-0" />
                                {{ $article->created_at->translatedFormat('d M Y, H:i') }}
                            </span>
                            <span class="whitespace-nowrap"><span class="text-stone-300 dark:text-stone-600">·</span> {{ number_format($article->views ?? 0) }} views</span>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-stone-100 bg-stone-50/60 px-3.5 py-3 dark:border-stone-800 dark:bg-white/[0.02] sm:grid-cols-4">
                    <a href="{{ route('admin.articles.edit', $article->slug) }}"
                        class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>

                    @if ($article->is_published)
                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"
                            class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                            <x-admin.icon name="eye" class="h-4 w-4" /> Lihat
                        </a>
                    @else
                        <a href="{{ route('admin.articles.preview', $article->slug) }}" target="_blank" rel="noopener"
                            class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                            <x-admin.icon name="eye" class="h-4 w-4" /> Preview
                        </a>
                    @endif

                    @if ($article->is_published && $canUnpublish)
                        <form id="unpublish-mobile-{{ $article->id }}" action="{{ route('admin.articles.unpublish', $article->slug) }}"
                            method="POST" onsubmit="return confirm('Yakin ingin mengembalikan berita ini ke draft?')">
                            @csrf
                            @method('PUT')
                        </form>
                        <button type="submit" form="unpublish-mobile-{{ $article->id }}"
                            class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                            <x-admin.icon name="rotate" class="h-4 w-4" /> Draft
                        </button>
                    @endif

                    @if ($canManage)
                        <form id="delete-mobile-{{ $article->id }}" action="{{ route('admin.articles.destroy', $article->slug) }}"
                            method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita ini?')">
                            @csrf
                            @method('DELETE')
                        </form>
                        <button type="submit" form="delete-mobile-{{ $article->id }}"
                            class="adm-btn adm-btn-sm adm-btn-danger-soft w-full">
                            <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <div class="adm-card px-5 py-12 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                    <x-admin.icon name="newspaper" class="h-7 w-7" />
                </span>
                <h3 class="mt-3 font-display text-lg font-bold text-stone-800 dark:text-stone-100">Belum ada berita</h3>
                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Mulai tulis berita pertama untuk redaksi.</p>
                <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary mt-4">
                    <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tulis Berita
                </a>
            </div>
        @endforelse
    </div>

    {{-- ===== Desktop table ===== --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[760px]">
                <thead>
                    <tr>
                        @if ($canMassDelete)
                            <th class="w-10">
                                <input type="checkbox" id="select-all-checkbox" class="adm-check"
                                    aria-label="Pilih semua berita">
                            </th>
                        @endif
                        <th>Berita</th>
                        <th>Status</th>
                        <th>Kategori</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $article)
                        @php
                            $thumb = null;
                            if ($article->hasMedia('images')) {
                                try { $thumb = $article->getFirstMedia('images')->getUrl('thumb'); } catch (\Throwable $e) { $thumb = $article->getFirstMedia('images')->getUrl(); }
                            }
                        @endphp
                        <tr>
                            @if ($canMassDelete)
                                <td class="w-10">
                                    <input type="checkbox" name="selected_articles[]" value="{{ $article->slug }}"
                                        form="mass-delete-form" class="article-checkbox adm-check"
                                        aria-label="Pilih {{ $article->title }}">
                                </td>
                            @endif
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="relative h-12 w-16 shrink-0 overflow-hidden rounded-lg bg-stone-100 img-placeholder dark:bg-white/5">
                                        @if ($thumb)
                                            <img src="{{ $thumb }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-stone-400">
                                                <x-admin.icon name="image" class="h-5 w-5" />
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 max-w-[360px]">
                                        <p class="line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">
                                            {{ $article->title }}
                                        </p>
                                        <p class="mt-0.5 flex items-center gap-2 text-[11px] text-stone-500 dark:text-stone-400">
                                            @if ($article->is_breaking)
                                                <span class="font-bold uppercase tracking-wide text-silet-red dark:text-red-400">Breaking</span>
                                                <span class="text-stone-300 dark:text-stone-600">·</span>
                                            @endif
                                            <span>{{ $article->created_at->translatedFormat('d M Y, H:i') }}</span>
                                            <span class="text-stone-300 dark:text-stone-600">·</span>
                                            <span>{{ number_format($article->views ?? 0) }} views</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-stone-600 dark:text-stone-300">
                                    {{ $article->category->name ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.articles.edit', $article->slug) }}"
                                        class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $article->title }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    @if ($article->is_published)
                                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"
                                            class="adm-icon-btn !h-9 !w-9" title="Lihat" aria-label="Lihat {{ $article->title }}">
                                            <x-admin.icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @if ($canUnpublish)
                                            <form id="unpublish-{{ $article->id }}" action="{{ route('admin.articles.unpublish', $article->slug) }}"
                                                method="POST" onsubmit="return confirm('Yakin ingin mengembalikan berita ini ke draft?')">
                                                @csrf
                                                @method('PUT')
                                            </form>
                                            <button type="submit" form="unpublish-{{ $article->id }}"
                                                class="adm-icon-btn !h-9 !w-9" title="Kembalikan ke draft" aria-label="Kembalikan {{ $article->title }} ke draft">
                                                <x-admin.icon name="rotate" class="h-4 w-4" />
                                            </button>
                                        @endif
                                    @else
                                        <a href="{{ route('admin.articles.preview', $article->slug) }}" target="_blank" rel="noopener"
                                            class="adm-icon-btn !h-9 !w-9" title="Preview" aria-label="Preview {{ $article->title }}">
                                            <x-admin.icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    @if ($canManage)
                                        <form id="delete-{{ $article->id }}" action="{{ route('admin.articles.destroy', $article->slug) }}"
                                            method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita ini?')">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button type="submit" form="delete-{{ $article->id }}"
                                            class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus {{ $article->title }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canMassDelete ? 5 : 4 }}" class="py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                                    <x-admin.icon name="newspaper" class="h-6 w-6" />
                                </span>
                                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada berita.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($articles->hasPages())
        <div class="mt-5">
            {{ $articles->links('admin.partials.pagination') }}
        </div>
    @endif

    @if ($canMassDelete)
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const selectAll = document.getElementById('select-all-checkbox');

                    function boxes() {
                        return Array.from(document.querySelectorAll('.article-checkbox'));
                    }

                    function updateCount() {
                        const checked = boxes().filter(cb => cb.checked).length;
                        const countSpan = document.getElementById('selected-count');
                        const deleteBtn = document.getElementById('mass-delete-btn');
                        if (countSpan) countSpan.textContent = checked;
                        if (deleteBtn) deleteBtn.disabled = checked === 0;
                        if (selectAll) {
                            selectAll.checked = checked > 0 && checked === boxes().length;
                            selectAll.indeterminate = checked > 0 && checked < boxes().length;
                        }
                    }

                    if (selectAll) {
                        selectAll.addEventListener('change', function () {
                            boxes().forEach(cb => cb.checked = this.checked);
                            updateCount();
                        });
                    }

                    boxes().forEach(cb => cb.addEventListener('change', updateCount));
                    updateCount();
                });
            </script>
        @endpush
    @endif
</x-admin-layout>
