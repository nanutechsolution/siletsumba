<x-admin-layout title="Komentar">
    @php
        $statusFilter = $filters['status'] ?? null;
        $searchFilter = $filters['q'] ?? '';
        $sortFilter = $filters['sort'] ?? 'latest';
        $hasActiveFilters = filled($searchFilter) || filled($statusFilter) || $sortFilter !== 'latest';

        $filterUrl = function (array $overrides = []) {
            $params = array_merge(request()->query(), $overrides);
            $params = array_filter($params, fn ($value) => $value !== null && $value !== '');
            unset($params['page'], $params['focus']);

            return route('admin.comments.index', $params);
        };

        $statusLabels = [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];

        $hiddenFilters = array_filter([
            'status' => $statusFilter,
            'q' => filled($searchFilter) ? $searchFilter : null,
            'sort' => $sortFilter === 'oldest' ? 'oldest' : null,
        ], fn ($value) => filled($value));

        $initialsFor = function (?string $name): string {
            $initials = collect(preg_split('/\s+/', trim((string) $name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            return $initials !== '' ? $initials : '?';
        };

        $statCards = [
            [
                'key' => 'total',
                'label' => 'Total Komentar',
                'value' => $stats['total'] ?? 0,
                'icon' => 'chat',
                'iconClass' => 'bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400',
                'activeClass' => 'border-silet-red/35 bg-silet-red/[0.03] dark:border-silet-red/35 dark:bg-silet-red/[0.06]',
                'barClass' => 'bg-silet-red',
                'active' => ! $statusFilter,
                'url' => $filterUrl(['status' => null]),
                'title' => 'Tampilkan semua komentar',
            ],
            [
                'key' => 'pending',
                'label' => 'Menunggu',
                'value' => $stats['pending'] ?? 0,
                'icon' => 'clock',
                'iconClass' => 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
                'activeClass' => 'border-amber-500/40 bg-amber-500/[0.04] dark:border-amber-500/35 dark:bg-amber-500/[0.07]',
                'barClass' => 'bg-amber-500',
                'active' => $statusFilter === 'pending',
                'url' => $filterUrl(['status' => 'pending']),
                'title' => 'Tampilkan komentar yang menunggu moderasi',
            ],
            [
                'key' => 'approved',
                'label' => 'Disetujui',
                'value' => $stats['approved'] ?? 0,
                'icon' => 'check-circle',
                'iconClass' => 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
                'activeClass' => 'border-emerald-500/40 bg-emerald-500/[0.04] dark:border-emerald-500/35 dark:bg-emerald-500/[0.07]',
                'barClass' => 'bg-emerald-500',
                'active' => $statusFilter === 'approved',
                'url' => $filterUrl(['status' => 'approved']),
                'title' => 'Tampilkan komentar yang disetujui',
            ],
            [
                'key' => 'rejected',
                'label' => 'Ditolak',
                'value' => $stats['rejected'] ?? 0,
                'icon' => 'alert',
                'iconClass' => 'bg-rose-500/10 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400',
                'activeClass' => 'border-rose-500/40 bg-rose-500/[0.04] dark:border-rose-500/35 dark:bg-rose-500/[0.07]',
                'barClass' => 'bg-rose-500',
                'active' => $statusFilter === 'rejected',
                'url' => $filterUrl(['status' => 'rejected']),
                'title' => 'Tampilkan komentar yang ditolak',
            ],
        ];
    @endphp

    <x-admin.page-header
        eyebrow="Interaksi Pembaca"
        title="Moderasi Komentar"
        description="Tinjau, setujui, atau tolak komentar sebelum tampil di situs.">
        <x-slot:actions>
            @if (($stats['pending'] ?? 0) > 0)
                <span class="adm-chip bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    {{ $stats['pending'] }} menunggu
                </span>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Ringkasan status (klik untuk memfilter) --}}
    <section aria-label="Ringkasan komentar" class="mb-4 grid grid-cols-2 gap-2.5 sm:mb-5 sm:gap-3 xl:grid-cols-4">
        @foreach ($statCards as $card)
            <a href="{{ $card['url'] }}"
                title="{{ $card['title'] }}"
                @if ($card['active']) aria-current="true" @endif
                class="group adm-card relative flex items-center gap-3 overflow-hidden p-3.5 transition duration-150 sm:p-4 {{ $card['active'] ? $card['activeClass'] : 'hover:border-stone-300 hover:shadow-[0_1px_2px_rgba(28,25,23,0.05),0_14px_34px_-20px_rgba(28,25,23,0.3)] dark:hover:border-stone-700' }}">
                @if ($card['active'])
                    <span class="absolute inset-y-0 left-0 w-1 {{ $card['barClass'] }}" aria-hidden="true"></span>
                @endif
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['iconClass'] }} sm:h-11 sm:w-11">
                    <x-admin.icon :name="$card['icon']" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-[1.55rem] font-bold leading-none text-stone-900 dark:text-white sm:text-[1.75rem]">
                        {{ number_format($card['value']) }}
                    </span>
                    <span class="mt-1 block text-[10px] font-bold uppercase tracking-[0.12em] text-stone-500 dark:text-stone-400 sm:text-[11px]">
                        @if ($card['key'] === 'total')
                            <span class="sm:hidden">Total</span>
                            <span class="hidden sm:inline">Total Komentar</span>
                        @else
                            {{ $card['label'] }}
                        @endif
                    </span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.comments.index') }}" role="search"
        class="adm-card p-3 sm:p-4">
        @if ($statusFilter)
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-12 sm:items-center">
            <div class="relative col-span-2 min-w-0 sm:col-span-6 lg:col-span-7">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400 dark:text-stone-500">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                </span>
                <input type="search" name="q" value="{{ $searchFilter }}"
                    placeholder="Cari nama, email, isi komentar, atau judul artikel..."
                    class="adm-input !pl-10 !pr-10" aria-label="Cari komentar" autocomplete="off">
                @if (filled($searchFilter))
                    <a href="{{ $filterUrl(['q' => null]) }}"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-stone-400 transition hover:text-silet-red dark:text-stone-500 dark:hover:text-red-400"
                        aria-label="Hapus kata kunci pencarian" title="Hapus pencarian">
                        <x-admin.icon name="x" class="h-4 w-4" />
                    </a>
                @endif
            </div>

            <div class="col-span-1 sm:col-span-3 lg:col-span-3">
                <label for="comment-sort" class="sr-only">Urutkan komentar</label>
                <select name="sort" id="comment-sort" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="latest" @selected($sortFilter === 'latest')>Terbaru</option>
                    <option value="oldest" @selected($sortFilter === 'oldest')>Terlama</option>
                </select>
            </div>

            <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                <button type="submit" class="adm-btn adm-btn-primary w-full !min-h-[44px] !px-3">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                    <span>Cari</span>
                </button>
            </div>
        </div>

        @if ($hasActiveFilters)
            <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-stone-100 pt-3 dark:border-stone-800">
                <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-stone-400">Filter aktif:</span>
                @if (filled($statusFilter))
                    <a href="{{ $filterUrl(['status' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Status: {{ $statusLabels[$statusFilter] ?? $statusFilter }}
                        <x-admin.icon name="x" class="h-3 w-3" />
                    </a>
                @endif
                @if (filled($searchFilter))
                    <a href="{{ $filterUrl(['q' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        "{{ \Illuminate\Support\Str::limit($searchFilter, 28) }}"
                        <x-admin.icon name="x" class="h-3 w-3" />
                    </a>
                @endif
                @if ($sortFilter === 'oldest')
                    <a href="{{ $filterUrl(['sort' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Urutan: Terlama
                        <x-admin.icon name="x" class="h-3 w-3" />
                    </a>
                @endif
                <a href="{{ route('admin.comments.index') }}"
                    class="adm-btn adm-btn-sm adm-btn-ghost !min-h-[30px] !rounded-full !px-3 !py-1 !text-xs">
                    <x-admin.icon name="x" class="h-3.5 w-3.5" /> Reset filter
                </a>
            </div>
        @endif
    </form>

    {{-- Ringkasan hasil --}}
    <div class="mb-3 mt-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            @if ($comments->total() > 0)
                Menampilkan
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($comments->firstItem()) }}–{{ number_format($comments->lastItem()) }}</span>
                dari
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($comments->total()) }}</span> komentar
                <span class="text-stone-300 dark:text-stone-600">&middot;</span> halaman {{ $comments->currentPage() }} dari {{ $comments->lastPage() }}
            @else
                <span class="font-semibold text-stone-800 dark:text-stone-200">0</span> komentar
            @endif
        </p>
        @if (($stats['pending'] ?? 0) > 0)
            <p class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                <span class="font-semibold tabular-nums">{{ number_format($stats['pending']) }}</span> menunggu moderasi
            </p>
        @endif
    </div>

    @if ($comments->isEmpty())
        <div class="adm-card overflow-hidden">
            <div class="relative px-5 py-14 text-center sm:px-8 sm:py-16">
                <span class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-silet-red/30 to-transparent" aria-hidden="true"></span>
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl {{ $hasActiveFilters ? 'bg-stone-100 text-stone-500 ring-1 ring-inset ring-stone-600/10 dark:bg-white/[0.06] dark:text-stone-300' : 'bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400' }}">
                    <x-admin.icon :name="$hasActiveFilters ? 'search' : 'check-circle'" class="h-7 w-7" />
                </span>
                @if ($hasActiveFilters)
                    <h2 class="mt-4 font-display text-xl font-bold text-stone-900 dark:text-white">Tidak ada komentar yang cocok</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-stone-500 dark:text-stone-400">
                        Coba ubah kata kunci pencarian atau hapus filter untuk melihat seluruh komentar pembaca.
                    </p>
                    <a href="{{ route('admin.comments.index') }}" class="adm-btn adm-btn-primary mt-5">
                        <x-admin.icon name="rotate" class="h-4 w-4" /> Reset filter
                    </a>
                @else
                    <h2 class="mt-4 font-display text-xl font-bold text-stone-900 dark:text-white">Belum ada komentar</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-stone-500 dark:text-stone-400">
                        Komentar pembaca yang masuk dan menunggu moderasi akan tampil di antrean ini.
                    </p>
                @endif
            </div>
        </div>
    @else
        {{-- Mobile & tablet cards --}}
        <div class="grid gap-3 md:grid-cols-2 xl:hidden">
            @foreach ($comments as $comment)
                @php
                    $isFocused = ($focusId ?? null) === $comment->id;
                    $createdAt = $comment->created_at?->copy()->locale('id');
                    $initials = $initialsFor($comment->name);
                @endphp
                <article data-comment-id="{{ $comment->id }}"
                    class="adm-card relative flex flex-col overflow-hidden p-4 {{ $isFocused ? 'ring-2 ring-silet-red/40' : '' }}">
                    @if ($comment->status === 'pending')
                        <span class="absolute inset-y-0 left-0 w-1 bg-amber-400" aria-hidden="true"></span>
                    @endif

                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-stone-100 to-stone-200 text-xs font-bold text-stone-600 ring-1 ring-inset ring-stone-200/70 dark:from-white/[0.08] dark:to-white/[0.04] dark:text-stone-200 dark:ring-white/10"
                            aria-hidden="true">{{ $initials }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $comment->name }}</p>
                                    <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] text-stone-400 dark:text-stone-500">
                                        <span class="max-w-[170px] truncate" title="{{ $comment->email }}">{{ $comment->email }}</span>
                                        <span class="text-stone-300 dark:text-stone-600" aria-hidden="true">&middot;</span>
                                        <span title="{{ $createdAt?->translatedFormat('d M Y, H:i') }}">{{ $createdAt?->diffForHumans() }}</span>
                                    </p>
                                </div>
                                <x-status-badge :status="$comment->status" class="shrink-0" />
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl border border-stone-100 bg-stone-50/70 p-3 dark:border-stone-800 dark:bg-white/[0.025]">
                        @if ($isFocused)
                            <span class="mb-1.5 inline-flex items-center gap-1 rounded-full bg-silet-red/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-silet-red dark:bg-red-500/15 dark:text-red-300">
                                <span class="h-1 w-1 rounded-full bg-silet-red"></span> Dibuka dari notifikasi
                            </span>
                        @endif
                        <p class="whitespace-pre-line break-words text-[13px] leading-relaxed text-stone-700 dark:text-stone-200">{{ $comment->body }}</p>
                    </div>

                    @if ($comment->article)
                        <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener"
                            class="mt-2.5 flex items-center gap-2 rounded-xl bg-stone-50 px-3 py-2 text-[11px] font-medium text-stone-500 ring-1 ring-inset ring-stone-200/60 transition hover:text-silet-red hover:ring-silet-red/20 dark:bg-white/[0.03] dark:text-stone-400 dark:ring-white/[0.06] dark:hover:text-red-400">
                            <x-admin.icon name="newspaper" class="h-3.5 w-3.5 shrink-0" />
                            <span class="truncate">{{ $comment->article->title }}</span>
                            <x-admin.icon name="external" class="ms-auto h-3 w-3 shrink-0" />
                        </a>
                    @endif

                    <div class="mt-auto pt-4">
                        <div class="grid grid-cols-2 gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                            @if ($comment->status === 'pending')
                                <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST" class="contents">
                                    @csrf
                                    @include('admin.comments.partials.filter-inputs')
                                    <button type="submit"
                                        class="adm-btn adm-btn-sm !min-h-[42px] w-full !rounded-lg bg-emerald-600 text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700 focus-visible:ring-emerald-500">
                                        <x-admin.icon name="check" class="h-4 w-4" /> Setujui
                                    </button>
                                </form>
                                <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST" class="contents">
                                    @csrf
                                    @include('admin.comments.partials.filter-inputs')
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-secondary !min-h-[42px] w-full !rounded-lg">
                                        <x-admin.icon name="x" class="h-4 w-4" /> Tolak
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.comments.edit', $comment->id) }}"
                                class="adm-btn adm-btn-sm adm-btn-secondary !min-h-[42px] w-full !rounded-lg">
                                <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                            </a>
                            <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="contents"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus komentar ini?')">
                                @csrf
                                @method('DELETE')
                                @include('admin.comments.partials.filter-inputs')
                                <button type="submit"
                                    class="adm-btn adm-btn-sm adm-btn-danger-soft !min-h-[42px] w-full !rounded-lg">
                                    <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="adm-card hidden overflow-hidden xl:block">
            <div class="adm-table-wrap">
                <table class="adm-table min-w-[880px]">
                    <caption class="sr-only">Daftar komentar pembaca untuk dimoderasi</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="!w-[210px]">Pengirim</th>
                            <th scope="col">Komentar &amp; Artikel</th>
                            <th scope="col" class="!w-[130px]">Status</th>
                            <th scope="col" class="!w-[260px] text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comments as $comment)
                            @php
                                $isFocused = ($focusId ?? null) === $comment->id;
                                $createdAt = $comment->created_at?->copy()->locale('id');
                                $initials = $initialsFor($comment->name);
                            @endphp
                            <tr data-comment-id="{{ $comment->id }}"
                                class="{{ $isFocused ? 'bg-red-50/60 dark:bg-red-500/[0.06]' : '' }}">
                                <td class="!py-4 !align-top {{ $isFocused ? 'shadow-[inset_3px_0_0_0_#c8102e]' : ($comment->status === 'pending' ? 'shadow-[inset_3px_0_0_0_#fbbf24]' : '') }}">
                                    <div class="flex items-start gap-2.5">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-stone-100 to-stone-200 text-[11px] font-bold text-stone-600 ring-1 ring-inset ring-stone-200/70 dark:from-white/[0.08] dark:to-white/[0.04] dark:text-stone-200 dark:ring-white/10"
                                            aria-hidden="true">{{ $initials }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-[13px] font-semibold text-stone-900 dark:text-stone-100">{{ $comment->name }}</p>
                                            <p class="mt-0.5 max-w-[150px] truncate text-[11px] text-stone-400 dark:text-stone-500" title="{{ $comment->email }}">{{ $comment->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="!py-4 !align-top">
                                    @if ($isFocused)
                                        <span class="mb-1.5 inline-flex items-center gap-1 rounded-full bg-silet-red/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-silet-red dark:bg-red-500/15 dark:text-red-300">
                                            <span class="h-1 w-1 rounded-full bg-silet-red"></span> Dibuka dari notifikasi
                                        </span>
                                    @endif
                                    <p class="line-clamp-2 max-w-[420px] text-[13px] leading-relaxed text-stone-600 dark:text-stone-300" title="{{ $comment->body }}">
                                        {{ $comment->body }}
                                    </p>
                                    @if ($comment->article)
                                        <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener"
                                            class="mt-2 inline-flex max-w-[360px] items-center gap-1.5 rounded-lg bg-stone-50 px-2.5 py-1.5 text-[11px] font-medium text-stone-500 ring-1 ring-inset ring-stone-200/60 transition hover:text-silet-red hover:ring-silet-red/20 dark:bg-white/[0.03] dark:text-stone-400 dark:ring-white/[0.06] dark:hover:text-red-400">
                                            <x-admin.icon name="newspaper" class="h-3.5 w-3.5 shrink-0" />
                                            <span class="truncate">{{ $comment->article->title }}</span>
                                            <x-admin.icon name="external" class="h-3 w-3 shrink-0" />
                                        </a>
                                    @else
                                        <span class="mt-2 inline-block text-[11px] text-stone-400 dark:text-stone-500">Tanpa artikel</span>
                                    @endif
                                </td>
                                <td class="!py-4 !align-top">
                                    <x-status-badge :status="$comment->status" />
                                    <p class="mt-1.5 text-[11px] text-stone-400 dark:text-stone-500"
                                        title="{{ $createdAt?->translatedFormat('d M Y, H:i') }}">
                                        {{ $createdAt?->diffForHumans() }}
                                    </p>
                                </td>
                                <td class="!py-4 !align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($comment->status === 'pending')
                                            <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST" class="contents">
                                                @csrf
                                                @include('admin.comments.partials.filter-inputs')
                                                <button type="submit"
                                                    class="adm-btn adm-btn-sm !min-h-[34px] !rounded-lg !bg-emerald-600 !px-2.5 !text-xs !text-white shadow-sm shadow-emerald-600/20 hover:!bg-emerald-700 focus-visible:ring-emerald-500"
                                                    title="Setujui komentar {{ $comment->name }}">
                                                    <x-admin.icon name="check" class="h-3.5 w-3.5" /> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST" class="contents">
                                                @csrf
                                                @include('admin.comments.partials.filter-inputs')
                                                <button type="submit"
                                                    class="adm-btn adm-btn-sm adm-btn-secondary !min-h-[34px] !rounded-lg !px-2.5 !text-xs hover:!border-amber-300 hover:!bg-amber-50 hover:!text-amber-700 dark:hover:!border-amber-500/30 dark:hover:!bg-amber-500/10 dark:hover:!text-amber-300"
                                                    title="Tolak komentar {{ $comment->name }}">
                                                    <x-admin.icon name="x" class="h-3.5 w-3.5" /> Tolak
                                                </button>
                                            </form>
                                            <span class="mx-0.5 h-5 w-px bg-stone-200 dark:bg-stone-700" aria-hidden="true"></span>
                                        @endif
                                        <a href="{{ route('admin.comments.edit', $comment->id) }}"
                                            class="adm-icon-btn !h-9 !w-9" title="Edit komentar {{ $comment->name }}"
                                            aria-label="Edit komentar {{ $comment->name }}">
                                            <x-admin.icon name="edit" class="h-4 w-4" />
                                        </a>
                                        <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="contents"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus komentar ini?')">
                                            @csrf
                                            @method('DELETE')
                                            @include('admin.comments.partials.filter-inputs')
                                            <button type="submit"
                                                class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10 dark:hover:!text-red-400"
                                                title="Hapus komentar {{ $comment->name }}"
                                                aria-label="Hapus komentar {{ $comment->name }}">
                                                <x-admin.icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($comments->hasPages())
        <div class="mt-5">
            {{ $comments->links('admin.partials.pagination') }}
        </div>
    @endif

    @if ($focusId)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const targets = document.querySelectorAll('[data-comment-id="{{ (int) $focusId }}"]');
                for (const target of targets) {
                    if (target.offsetParent !== null) {
                        target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        break;
                    }
                }
            });
        </script>
    @endif
</x-admin-layout>
