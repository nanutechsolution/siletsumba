<x-admin-layout title="Berita">
    @php
        $authUser = Auth::user();
        $canManage = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
        $canMassDelete = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
        $canUnpublish = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);

        $statusFilter = $filters['status'] ?? null;
        $categoryFilter = $filters['category'] ?? null;
        $searchFilter = $filters['q'] ?? null;
        $sortFilter = $filters['sort'] ?? 'latest';
        $isBreakingOnly = (bool) ($filters['breaking'] ?? false);
        $hasActiveFilters = filled($searchFilter) || filled($statusFilter) || filled($categoryFilter) || $isBreakingOnly || $sortFilter !== 'latest';

        $filterUrl = function (array $overrides = []) {
            $params = array_merge(request()->query(), $overrides);
            $params = array_filter($params, fn ($value) => $value !== null && $value !== '');
            unset($params['page']);

            return route('admin.articles.index', $params);
        };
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

    {{-- Ringkasan status (klik untuk memfilter) --}}
    <section aria-label="Ringkasan berita" class="mb-4 grid grid-cols-2 gap-2.5 sm:mb-5 sm:gap-3 xl:grid-cols-4">
        @php
            $cards = [
                [
                    'key' => 'total',
                    'label' => 'Total Berita',
                    'value' => $stats['total'],
                    'icon' => 'newspaper',
                    'iconClass' => 'bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400',
                    'active' => ! $statusFilter && ! $isBreakingOnly,
                    'url' => $filterUrl(['status' => null, 'breaking' => null]),
                ],
                [
                    'key' => 'published',
                    'label' => 'Terbit',
                    'value' => $stats['published'],
                    'icon' => 'check-circle',
                    'iconClass' => 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
                    'active' => $statusFilter === 'published',
                    'url' => $filterUrl(['status' => 'published']),
                ],
                [
                    'key' => 'draft',
                    'label' => 'Draft',
                    'value' => $stats['draft'],
                    'icon' => 'edit',
                    'iconClass' => 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
                    'active' => $statusFilter === 'draft',
                    'url' => $filterUrl(['status' => 'draft']),
                ],
                [
                    'key' => 'scheduled',
                    'label' => 'Dijadwalkan',
                    'value' => $stats['scheduled'],
                    'icon' => 'calendar',
                    'iconClass' => 'bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
                    'active' => $statusFilter === 'scheduled',
                    'url' => $filterUrl(['status' => 'scheduled']),
                ],
            ];
        @endphp

        @foreach ($cards as $card)
            <a href="{{ $card['url'] }}"
                @if ($card['active']) aria-current="true" @endif
                class="group adm-card relative flex items-center gap-3 overflow-hidden p-3.5 transition duration-150 sm:p-4 {{ $card['active'] ? 'border-silet-red/35 bg-silet-red/[0.03] dark:border-silet-red/35 dark:bg-silet-red/[0.06]' : 'hover:border-stone-300 hover:shadow-[0_1px_2px_rgba(28,25,23,0.05),0_14px_34px_-20px_rgba(28,25,23,0.3)] dark:hover:border-stone-700' }}">
                @if ($card['active'])
                    <span class="absolute inset-y-0 left-0 w-1 bg-silet-red" aria-hidden="true"></span>
                @endif
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['iconClass'] }} sm:h-11 sm:w-11">
                    <x-admin.icon :name="$card['icon']" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-[1.55rem] font-bold leading-none text-stone-900 dark:text-white sm:text-[1.75rem]">
                        {{ number_format($card['value']) }}
                    </span>
                    <span class="mt-1 block truncate text-[10px] font-bold uppercase tracking-[0.12em] text-stone-500 dark:text-stone-400 sm:text-[11px]">
                        {{ $card['label'] }}
                    </span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.articles.index') }}" role="search"
        class="adm-card p-3 sm:p-4">
        @if ($isBreakingOnly)
            <input type="hidden" name="breaking" value="1">
        @endif

        <div class="grid grid-cols-2 gap-2.5 xl:grid-cols-12 xl:items-center">
            <div class="relative col-span-2 min-w-0 xl:col-span-4">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400 dark:text-stone-500">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                </span>
                <input type="search" name="q" value="{{ $searchFilter }}" placeholder="Cari judul, ringkasan, lokasi, atau slug..."
                    class="adm-input !pl-10" aria-label="Cari berita" autocomplete="off">
            </div>

            <div class="col-span-1 xl:col-span-2">
                <label for="filter-status" class="sr-only">Filter status</label>
                <select name="status" id="filter-status" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="">Semua status</option>
                    <option value="published" @selected($statusFilter === 'published')>Terbit</option>
                    <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                    <option value="scheduled" @selected($statusFilter === 'scheduled')>Dijadwalkan</option>
                </select>
            </div>

            <div class="col-span-1 xl:col-span-3">
                <label for="filter-category" class="sr-only">Filter kategori</label>
                <select name="category" id="filter-category" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-2 sm:col-span-1 xl:col-span-2">
                <label for="filter-sort" class="sr-only">Urutkan</label>
                <select name="sort" id="filter-sort" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="latest" @selected($sortFilter === 'latest')>Terbaru</option>
                    <option value="oldest" @selected($sortFilter === 'oldest')>Terlama</option>
                    <option value="views" @selected($sortFilter === 'views')>Terbanyak dilihat</option>
                    <option value="title" @selected($sortFilter === 'title')>Judul A-Z</option>
                </select>
            </div>

            <div class="col-span-2 sm:col-span-1 xl:col-span-1">
                <button type="submit" class="adm-btn adm-btn-primary w-full !min-h-[44px] !px-3">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                    <span class="xl:sr-only">Cari</span>
                </button>
            </div>
        </div>

        <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <a href="{{ $filterUrl(['breaking' => $isBreakingOnly ? null : 1]) }}"
                class="inline-flex min-h-[32px] items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold uppercase tracking-wider transition {{ $isBreakingOnly ? 'border-silet-red bg-silet-red text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-silet-red/40 hover:text-silet-red dark:border-stone-700 dark:bg-stone-900 dark:text-stone-300' }}"
                @if ($isBreakingOnly) aria-pressed="true" @else aria-pressed="false" @endif>
                <span class="h-1.5 w-1.5 rounded-full {{ $isBreakingOnly ? 'bg-white' : 'bg-silet-red' }}"></span>
                Breaking
                <span class="{{ $isBreakingOnly ? 'text-white/80' : 'text-stone-400 dark:text-stone-500' }}">{{ $stats['breaking'] }}</span>
            </a>

            @if ($hasActiveFilters)
                <a href="{{ route('admin.articles.index') }}"
                    class="adm-btn adm-btn-sm adm-btn-ghost !min-h-[32px] !rounded-full !px-3 !py-1 !text-xs">
                    <x-admin.icon name="x" class="h-3.5 w-3.5" /> Reset filter
                </a>
            @endif
        </div>
    </form>

    {{-- Filter aktif --}}
    @if ($hasActiveFilters)
        <div class="mt-3 flex flex-wrap items-center gap-1.5">
            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-stone-400">Filter aktif:</span>
            @if (filled($searchFilter))
                <a href="{{ $filterUrl(['q' => null]) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                    "{{ \Illuminate\Support\Str::limit($searchFilter, 28) }}"
                    <x-admin.icon name="x" class="h-3 w-3" />
                </a>
            @endif
            @if (filled($statusFilter))
                <a href="{{ $filterUrl(['status' => null]) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                    Status: {{ ['published' => 'Terbit', 'draft' => 'Draft', 'scheduled' => 'Dijadwalkan'][$statusFilter] ?? $statusFilter }}
                    <x-admin.icon name="x" class="h-3 w-3" />
                </a>
            @endif
            @if (filled($categoryFilter))
                @php $activeCategory = $categories->firstWhere('id', (int) $categoryFilter); @endphp
                <a href="{{ $filterUrl(['category' => null]) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                    Kategori: {{ $activeCategory->name ?? '#' . $categoryFilter }}
                    <x-admin.icon name="x" class="h-3 w-3" />
                </a>
            @endif
            @if ($isBreakingOnly)
                <a href="{{ $filterUrl(['breaking' => null]) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700 transition hover:bg-red-100 dark:bg-red-500/10 dark:text-red-300">
                    Hanya Breaking
                    <x-admin.icon name="x" class="h-3 w-3" />
                </a>
            @endif
            @if ($sortFilter !== 'latest')
                <a href="{{ $filterUrl(['sort' => null]) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                    Urutan: {{ ['oldest' => 'Terlama', 'views' => 'Terbanyak dilihat', 'title' => 'Judul A-Z'][$sortFilter] ?? $sortFilter }}
                    <x-admin.icon name="x" class="h-3 w-3" />
                </a>
            @endif
        </div>
    @endif

    {{-- Bar distribusi / seleksi --}}
    <div class="mb-3 mt-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            @if ($articles->total() > 0)
                Menampilkan
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($articles->firstItem()) }}-{{ number_format($articles->lastItem()) }}</span>
                dari
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($articles->total()) }}</span> berita
                <span class="text-stone-300 dark:text-stone-600">&middot;</span> halaman {{ $articles->currentPage() }} dari {{ $articles->lastPage() }}
            @else
                <span class="font-semibold text-stone-800 dark:text-stone-200">0</span> berita
            @endif
        </p>
        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 dark:text-stone-400">
            <x-admin.icon name="eye" class="h-3.5 w-3.5" />
            <span class="font-semibold tabular-nums text-stone-700 dark:text-stone-300">{{ number_format($stats['views']) }}</span> total tayangan
        </p>
    </div>

    @if ($canMassDelete)
        <div id="bulk-bar"
            class="mb-3 hidden flex-wrap items-center justify-between gap-2 rounded-2xl border border-red-200/80 bg-red-50/80 px-3.5 py-2.5 dark:border-red-500/20 dark:bg-red-500/10 sm:flex-nowrap">
            <p class="text-[13px] font-semibold text-red-800 dark:text-red-200">
                <span id="selected-count">0</span> berita dipilih
            </p>
            <div class="flex items-center gap-1.5">
                <button type="button" id="clear-selection"
                    class="adm-btn adm-btn-sm adm-btn-ghost !min-h-[36px] !text-xs text-red-700 hover:!bg-red-100/70 dark:text-red-300 dark:hover:!bg-red-500/10">
                    Batalkan pilihan
                </button>
                <button type="submit" form="mass-delete-form" id="mass-delete-btn" disabled
                    class="adm-btn adm-btn-sm adm-btn-danger !min-h-[36px] !text-xs disabled:cursor-not-allowed disabled:opacity-50">
                    <x-admin.icon name="trash" class="h-4 w-4" />
                    Hapus Terpilih
                </button>
            </div>
        </div>
    @endif

    {{-- ===== Mobile & Tablet cards ===== --}}
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:hidden">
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

                    <div class="relative h-[72px] w-[100px] shrink-0 overflow-hidden rounded-xl bg-stone-100 img-placeholder ring-1 ring-stone-900/5 dark:bg-white/5 dark:ring-white/10">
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
                                <span class="truncate text-[10px] font-bold uppercase tracking-[0.12em] text-stone-400 dark:text-stone-500">
                                    {{ $article->category->name }}
                                </span>
                            @endif
                        </div>
                        <h3 class="mt-1.5 line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">
                            <a href="{{ route('admin.articles.edit', $article->slug) }}" class="hover:text-silet-red dark:hover:text-red-400">
                                {{ $article->title }}
                            </a>
                        </h3>
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] text-stone-500 dark:text-stone-400">
                            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                <x-admin.icon name="clock" class="h-3.5 w-3.5 shrink-0" />
                                {{ $article->created_at->translatedFormat('d M Y, H:i') }}
                            </span>
                            <span class="text-stone-300 dark:text-stone-600">&middot;</span>
                            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                <x-admin.icon name="eye" class="h-3.5 w-3.5 shrink-0" />
                                {{ number_format($article->views ?? 0) }}
                            </span>
                            @if ($article->user)
                                <span class="text-stone-300 dark:text-stone-600">&middot;</span>
                                <span class="truncate">{{ $article->user->name }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 border-t border-stone-100 bg-stone-50/60 px-3.5 py-2.5 dark:border-stone-800 dark:bg-white/[0.02]">
                    <a href="{{ route('admin.articles.edit', $article->slug) }}"
                        class="adm-btn adm-btn-sm adm-btn-secondary min-w-0 flex-1 !px-2.5">
                        <x-admin.icon name="edit" class="h-4 w-4 shrink-0" /> Edit
                    </a>

                    @if ($article->is_published)
                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"
                            class="adm-icon-btn !h-[38px] !w-[38px] !rounded-lg border border-stone-300 bg-white dark:border-stone-700 dark:bg-stone-900"
                            title="Lihat di situs" aria-label="Lihat {{ $article->title }}">
                            <x-admin.icon name="eye" class="h-4 w-4" />
                        </a>
                    @else
                        <a href="{{ route('admin.articles.preview', $article->slug) }}" target="_blank" rel="noopener"
                            class="adm-icon-btn !h-[38px] !w-[38px] !rounded-lg border border-stone-300 bg-white dark:border-stone-700 dark:bg-stone-900"
                            title="Preview" aria-label="Preview {{ $article->title }}">
                            <x-admin.icon name="eye" class="h-4 w-4" />
                        </a>
                    @endif

                    @if ($article->is_published && $canUnpublish)
                        <form id="unpublish-mobile-{{ $article->id }}" action="{{ route('admin.articles.unpublish', $article->slug) }}"
                            method="POST" onsubmit="return confirm('Yakin ingin mengembalikan berita ini ke draft?')">
                            @csrf
                            @method('PUT')
                        </form>
                        <button type="submit" form="unpublish-mobile-{{ $article->id }}"
                            class="adm-icon-btn !h-[38px] !w-[38px] !rounded-lg border border-stone-300 bg-white dark:border-stone-700 dark:bg-stone-900"
                            title="Kembalikan ke draft" aria-label="Kembalikan {{ $article->title }} ke draft">
                            <x-admin.icon name="rotate" class="h-4 w-4" />
                        </button>
                    @endif

                    @if ($canManage)
                        <form id="delete-mobile-{{ $article->id }}" action="{{ route('admin.articles.destroy', $article->slug) }}"
                            method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita ini?')">
                            @csrf
                            @method('DELETE')
                        </form>
                        <button type="submit" form="delete-mobile-{{ $article->id }}"
                            class="adm-icon-btn !h-[38px] !w-[38px] !rounded-lg border border-stone-300 bg-white hover:!border-red-200 hover:!bg-red-50 hover:!text-red-600 dark:border-stone-700 dark:bg-stone-900 dark:hover:!border-red-500/30 dark:hover:!bg-red-500/10"
                            title="Hapus" aria-label="Hapus {{ $article->title }}">
                            <x-admin.icon name="trash" class="h-4 w-4" />
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <div class="adm-card px-5 py-12 text-center md:col-span-2">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                    <x-admin.icon :name="$hasActiveFilters ? 'search' : 'newspaper'" class="h-7 w-7" />
                </span>
                @if ($hasActiveFilters)
                    <h3 class="mt-3 font-display text-lg font-bold text-stone-800 dark:text-stone-100">Tidak ada berita yang cocok</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Coba ubah kata kunci atau hapus filter yang aktif.</p>
                    <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-secondary adm-btn-sm mt-4">
                        <x-admin.icon name="rotate" class="h-4 w-4" /> Reset filter
                    </a>
                @else
                    <h3 class="mt-3 font-display text-lg font-bold text-stone-800 dark:text-stone-100">Belum ada berita</h3>
                    <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Mulai tulis berita pertama untuk redaksi.</p>
                    <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary mt-4">
                        <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tulis Berita
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    {{-- ===== Desktop table ===== --}}
    <div class="adm-card hidden overflow-hidden xl:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[860px]">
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
                        <th class="text-right">Tayangan</th>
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
                                <div class="flex items-center gap-3.5">
                                    <div class="relative h-[58px] w-[84px] shrink-0 overflow-hidden rounded-xl bg-stone-100 img-placeholder ring-1 ring-stone-900/5 dark:bg-white/5 dark:ring-white/10">
                                        @if ($thumb)
                                            <img src="{{ $thumb }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-stone-400">
                                                <x-admin.icon name="image" class="h-5 w-5" />
                                            </span>
                                        @endif
                                        @if ($article->is_breaking)
                                            <span class="absolute left-1 top-1 rounded bg-silet-red px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wider text-white shadow">
                                                Breaking
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 max-w-[420px]">
                                        <a href="{{ route('admin.articles.edit', $article->slug) }}"
                                            class="line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 transition hover:text-silet-red dark:text-stone-100 dark:hover:text-red-400">
                                            {{ $article->title }}
                                        </a>
                                        <p class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] text-stone-500 dark:text-stone-400">
                                            @if ($article->user)
                                                <span class="inline-flex items-center gap-1 truncate">
                                                    <x-admin.icon name="user" class="h-3 w-3 shrink-0" />
                                                    {{ $article->user->name }}
                                                </span>
                                                <span class="text-stone-300 dark:text-stone-600">&middot;</span>
                                            @endif
                                            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                                <x-admin.icon name="clock" class="h-3 w-3 shrink-0" />
                                                {{ $article->created_at->translatedFormat('d M Y, H:i') }}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                            </td>
                            <td>
                                @if ($article->category)
                                    <span class="inline-flex max-w-[160px] items-center truncate rounded-lg bg-stone-100 px-2 py-1 text-[11px] font-semibold text-stone-600 dark:bg-white/[0.06] dark:text-stone-300">
                                        {{ $article->category->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-stone-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($article->views ?? 0) }}</span>
                                <span class="mt-0.5 block text-[10px] uppercase tracking-wider text-stone-400">views</span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-0.5">
                                    <a href="{{ route('admin.articles.edit', $article->slug) }}"
                                        class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $article->title }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    @if ($article->is_published)
                                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"
                                            class="adm-icon-btn !h-9 !w-9" title="Lihat di situs" aria-label="Lihat {{ $article->title }}">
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
                                        <span class="mx-1 h-5 w-px bg-stone-200 dark:bg-stone-700" aria-hidden="true"></span>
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
                            <td colspan="{{ $canMassDelete ? 6 : 5 }}" class="py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                                    <x-admin.icon :name="$hasActiveFilters ? 'search' : 'newspaper'" class="h-6 w-6" />
                                </span>
                                @if ($hasActiveFilters)
                                    <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Tidak ada berita yang cocok dengan filter.</p>
                                    <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-sm adm-btn-secondary mt-3">
                                        <x-admin.icon name="rotate" class="h-4 w-4" /> Reset filter
                                    </a>
                                @else
                                    <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada berita.</p>
                                @endif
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

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const filterForm = document.querySelector('form[role="search"]');
                if (filterForm) {
                    filterForm.addEventListener('submit', function () {
                        const cleaned = [];
                        filterForm.querySelectorAll('input[name], select[name]').forEach(function (field) {
                            const isEmpty = field.value === '';
                            const isDefaultSort = field.name === 'sort' && field.value === 'latest';
                            if (isEmpty || isDefaultSort) {
                                field.disabled = true;
                                cleaned.push(field);
                            }
                        });
                        setTimeout(function () {
                            cleaned.forEach(function (field) { field.disabled = false; });
                        }, 0);
                    });
                }

                const selectAll = document.getElementById('select-all-checkbox');
                const bulkBar = document.getElementById('bulk-bar');
                const clearBtn = document.getElementById('clear-selection');

                function boxes() {
                    return Array.from(document.querySelectorAll('.article-checkbox'))
                        .filter(cb => cb.offsetParent !== null);
                }

                function updateCount() {
                    const all = boxes();
                    const checked = all.filter(cb => cb.checked).length;
                    const countSpan = document.getElementById('selected-count');
                    const deleteBtn = document.getElementById('mass-delete-btn');
                    if (countSpan) countSpan.textContent = checked;
                    if (deleteBtn) deleteBtn.disabled = checked === 0;
                    if (bulkBar) {
                        bulkBar.classList.toggle('hidden', checked === 0);
                        bulkBar.classList.toggle('flex', checked > 0);
                    }
                    if (selectAll) {
                        selectAll.checked = all.length > 0 && checked === all.length;
                        selectAll.indeterminate = checked > 0 && checked < all.length;
                    }
                }

                if (selectAll) {
                    selectAll.addEventListener('change', function () {
                        boxes().forEach(cb => cb.checked = this.checked);
                        updateCount();
                    });
                }

                if (clearBtn) {
                    clearBtn.addEventListener('click', function () {
                        document.querySelectorAll('.article-checkbox').forEach(cb => cb.checked = false);
                        updateCount();
                    });
                }

                document.querySelectorAll('.article-checkbox').forEach(cb => cb.addEventListener('change', updateCount));
                updateCount();
            });
        </script>
    @endpush
</x-admin-layout>
