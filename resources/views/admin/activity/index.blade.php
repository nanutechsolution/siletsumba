<x-admin-layout title="Log Aktivitas">
    @php
        $eventFilter = $filters['event'] ?? null;
        $logFilter = $filters['log'] ?? null;
        $searchFilter = $filters['q'] ?? '';
        $fromFilter = $filters['from'] ?? null;
        $toFilter = $filters['to'] ?? null;
        $sortFilter = $filters['sort'] ?? 'latest';
        $hasActiveFilters = filled($searchFilter)
            || filled($eventFilter)
            || filled($logFilter)
            || filled($fromFilter)
            || filled($toFilter)
            || $sortFilter !== 'latest';

        $filterUrl = function (array $overrides = []) {
            $params = array_merge(request()->query(), $overrides);
            $params = array_filter($params, fn ($value) => $value !== null && $value !== '');
            unset($params['page']);

            return route('admin.activity.index', $params);
        };

        $formatDate = fn (?string $date) => $date
            ? \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('d M Y')
            : null;

        $toneChip = [
            'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300',
            'amber' => 'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300',
            'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-300',
            'stone' => 'bg-stone-100 text-stone-600 ring-stone-500/15 dark:bg-white/10 dark:text-stone-300',
        ];

        $toneBar = [
            'emerald' => 'bg-emerald-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
            'stone' => 'bg-stone-400',
        ];

        $statCards = [
            [
                'key' => 'total',
                'label' => 'Total Aktivitas',
                'value' => $stats['total'] ?? 0,
                'icon' => 'history',
                'iconClass' => 'bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400',
                'activeClass' => 'border-silet-red/35 bg-silet-red/[0.03] dark:border-silet-red/35 dark:bg-silet-red/[0.06]',
                'barClass' => 'bg-silet-red',
                'active' => ! $eventFilter && ! $logFilter && $searchFilter === '' && ! $fromFilter && ! $toFilter,
                'url' => $filterUrl(['event' => null, 'log' => null, 'q' => null, 'from' => null, 'to' => null]),
                'title' => 'Tampilkan semua aktivitas',
            ],
            [
                'key' => 'today',
                'label' => 'Hari Ini',
                'value' => $stats['today'] ?? 0,
                'icon' => 'calendar',
                'iconClass' => 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
                'activeClass' => 'border-amber-500/40 bg-amber-500/[0.04] dark:border-amber-500/35 dark:bg-amber-500/[0.07]',
                'barClass' => 'bg-amber-500',
                'active' => $fromFilter === $today && $toFilter === $today,
                'url' => $filterUrl(['from' => $today, 'to' => $today]),
                'title' => 'Tampilkan aktivitas hari ini',
            ],
            [
                'key' => 'week',
                'label' => '7 Hari Terakhir',
                'value' => $stats['week'] ?? 0,
                'icon' => 'clock',
                'iconClass' => 'bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
                'activeClass' => 'border-sky-500/40 bg-sky-500/[0.04] dark:border-sky-500/35 dark:bg-sky-500/[0.07]',
                'barClass' => 'bg-sky-500',
                'active' => $fromFilter === $weekAgo && ! $toFilter,
                'url' => $filterUrl(['from' => $weekAgo, 'to' => null]),
                'title' => 'Tampilkan aktivitas 7 hari terakhir',
            ],
            [
                'key' => 'login',
                'label' => 'Sesi Masuk',
                'value' => $stats['login'] ?? 0,
                'icon' => 'shield',
                'iconClass' => 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
                'activeClass' => 'border-emerald-500/40 bg-emerald-500/[0.04] dark:border-emerald-500/35 dark:bg-emerald-500/[0.07]',
                'barClass' => 'bg-emerald-500',
                'active' => $eventFilter === 'login',
                'url' => $filterUrl(['event' => 'login']),
                'title' => 'Tampilkan riwayat sesi masuk',
            ],
        ];
    @endphp

    <x-admin.page-header
        eyebrow="Sistem & Keamanan"
        title="Log Aktivitas"
        description="Jejak audit tindakan redaksi: siapa mengubah data apa, kapan, dan dari mana.">
        <x-slot:actions>
            <span class="adm-chip bg-stone-100 text-stone-600 ring-1 ring-inset ring-stone-500/15 dark:bg-white/10 dark:text-stone-300">
                <x-admin.icon name="history" class="h-3.5 w-3.5" />
                {{ number_format($stats['total'] ?? 0) }} tercatat
            </span>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Ringkasan aktivitas (klik untuk memfilter) --}}
    <section aria-label="Ringkasan log aktivitas" class="mb-4 grid grid-cols-2 gap-2.5 sm:mb-5 sm:gap-3 xl:grid-cols-4">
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
                        {{ $card['label'] }}
                    </span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.activity.index') }}" role="search" class="adm-card p-3 sm:p-4">
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-12 sm:items-center">
            <div class="relative col-span-2 min-w-0 sm:col-span-6 lg:col-span-7">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400 dark:text-stone-500">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                </span>
                <input type="search" name="q" value="{{ $searchFilter }}"
                    placeholder="Cari pelaku, judul berita, nama pengguna, atau keterangan..."
                    class="adm-input !pl-10 !pr-10" aria-label="Cari log aktivitas" autocomplete="off">
                @if (filled($searchFilter))
                    <a href="{{ $filterUrl(['q' => null]) }}"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-stone-400 transition hover:text-silet-red dark:text-stone-500 dark:hover:text-red-400"
                        aria-label="Hapus kata kunci pencarian" title="Hapus pencarian">
                        <x-admin.icon name="x" class="h-4 w-4" />
                    </a>
                @endif
            </div>

            <div class="col-span-1 sm:col-span-3 lg:col-span-3">
                <label for="activity-event" class="sr-only">Jenis aksi</label>
                <select name="event" id="activity-event" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="">Semua aksi</option>
                    @foreach ($eventLabels as $value => $label)
                        <option value="{{ $value }}" @selected($eventFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                <button type="submit" class="adm-btn adm-btn-primary w-full !min-h-[44px] !px-3">
                    <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                    <span>Cari</span>
                </button>
            </div>
        </div>

        <div class="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-12 sm:items-center">
            <div class="col-span-1 sm:col-span-3">
                <label for="activity-log" class="sr-only">Jenis data</label>
                <select name="log" id="activity-log" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="">Semua jenis data</option>
                    @foreach ($logLabels as $value => $label)
                        <option value="{{ $value }}" @selected($logFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-1 sm:col-span-2">
                <label for="activity-from" class="sr-only">Dari tanggal</label>
                <input type="date" name="from" id="activity-from" value="{{ $fromFilter }}"
                    class="adm-input !py-2.5" title="Dari tanggal" aria-label="Dari tanggal" onchange="this.form.requestSubmit()">
            </div>

            <div class="col-span-1 sm:col-span-2">
                <label for="activity-to" class="sr-only">Sampai tanggal</label>
                <input type="date" name="to" id="activity-to" value="{{ $toFilter }}"
                    class="adm-input !py-2.5" title="Sampai tanggal" aria-label="Sampai tanggal" onchange="this.form.requestSubmit()">
            </div>

            <div class="col-span-1 sm:col-span-2">
                <label for="activity-sort" class="sr-only">Urutkan aktivitas</label>
                <select name="sort" id="activity-sort" class="adm-input !py-2.5" onchange="this.form.requestSubmit()">
                    <option value="latest" @selected($sortFilter === 'latest')>Terbaru</option>
                    <option value="oldest" @selected($sortFilter === 'oldest')>Terlama</option>
                </select>
            </div>

            @if ($hasActiveFilters)
                <div class="col-span-2 sm:col-span-3">
                    <a href="{{ route('admin.activity.index') }}"
                        class="adm-btn adm-btn-secondary w-full !min-h-[44px] !px-3">
                        <x-admin.icon name="rotate" class="h-4 w-4" /> Reset
                    </a>
                </div>
            @endif
        </div>

        @if ($hasActiveFilters)
            <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-stone-100 pt-3 dark:border-stone-800">
                <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-stone-400">Filter aktif:</span>
                @if (filled($eventFilter))
                    <a href="{{ $filterUrl(['event' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Aksi: {{ $eventLabels[$eventFilter] ?? $eventFilter }}
                        <x-admin.icon name="x" class="h-3 w-3" />
                    </a>
                @endif
                @if (filled($logFilter))
                    <a href="{{ $filterUrl(['log' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Jenis: {{ $logLabels[$logFilter] ?? $logFilter }}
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
                @if (filled($fromFilter))
                    <a href="{{ $filterUrl(['from' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Dari: {{ $formatDate($fromFilter) }}
                        <x-admin.icon name="x" class="h-3 w-3" />
                    </a>
                @endif
                @if (filled($toFilter))
                    <a href="{{ $filterUrl(['to' => null]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-stone-200/70 px-2.5 py-1 text-[11px] font-semibold text-stone-700 transition hover:bg-stone-300/70 dark:bg-white/10 dark:text-stone-200 dark:hover:bg-white/15">
                        Sampai: {{ $formatDate($toFilter) }}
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
            </div>
        @endif
    </form>

    {{-- Ringkasan hasil --}}
    <div class="mb-3 mt-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            @if ($activities->total() > 0)
                Menampilkan
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($activities->firstItem()) }}–{{ number_format($activities->lastItem()) }}</span>
                dari
                <span class="font-semibold tabular-nums text-stone-800 dark:text-stone-200">{{ number_format($activities->total()) }}</span> aktivitas
                <span class="text-stone-300 dark:text-stone-600">&middot;</span> halaman {{ $activities->currentPage() }} dari {{ $activities->lastPage() }}
            @else
                <span class="font-semibold text-stone-800 dark:text-stone-200">0</span> aktivitas
            @endif
        </p>
    </div>

    @if ($activities->isEmpty())
        <div class="adm-card overflow-hidden">
            <div class="relative px-5 py-14 text-center sm:px-8 sm:py-16">
                <span class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-silet-red/30 to-transparent" aria-hidden="true"></span>
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl {{ $hasActiveFilters ? 'bg-stone-100 text-stone-500 ring-1 ring-inset ring-stone-600/10 dark:bg-white/[0.06] dark:text-stone-300' : 'bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400' }}">
                    <x-admin.icon :name="$hasActiveFilters ? 'search' : 'history'" class="h-7 w-7" />
                </span>
                @if ($hasActiveFilters)
                    <h2 class="mt-4 font-display text-xl font-bold text-stone-900 dark:text-white">Tidak ada aktivitas yang cocok</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-stone-500 dark:text-stone-400">
                        Coba ubah kata kunci pencarian atau hapus filter untuk melihat seluruh riwayat aktivitas.
                    </p>
                    <a href="{{ route('admin.activity.index') }}" class="adm-btn adm-btn-primary mt-5">
                        <x-admin.icon name="rotate" class="h-4 w-4" /> Reset filter
                    </a>
                @else
                    <h2 class="mt-4 font-display text-xl font-bold text-stone-900 dark:text-white">Belum ada aktivitas tercatat</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-stone-500 dark:text-stone-400">
                        Perubahan artikel, pengguna, pengaturan, dan sesi masuk redaksi akan tampil di sini.
                    </p>
                @endif
            </div>
        </div>
    @else
        {{-- Mobile & tablet cards --}}
        <div class="grid gap-3 md:grid-cols-2 xl:hidden">
            @foreach ($activities as $row)
                @php
                    $createdAt = $row['created_at']?->copy()->locale('id');
                @endphp
                <article class="adm-card relative flex flex-col overflow-hidden p-4">
                    <span class="absolute inset-y-0 left-0 w-1 {{ $toneBar[$row['event_tone']] ?? $toneBar['stone'] }}" aria-hidden="true"></span>

                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-stone-100 to-stone-200 text-[11px] font-bold text-stone-600 ring-1 ring-inset ring-stone-200/70 dark:from-white/[0.08] dark:to-white/[0.04] dark:text-stone-200 dark:ring-white/10"
                            aria-hidden="true">{{ $row['causer_initials'] }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $row['causer_name'] }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-stone-400 dark:text-stone-500" title="{{ $row['causer_email'] }}">
                                        {{ $row['causer_email'] ?? 'Tanpa akun' }}
                                    </p>
                                </div>
                                <span class="adm-chip shrink-0 ring-1 ring-inset {{ $toneChip[$row['event_tone']] ?? $toneChip['stone'] }}">
                                    {{ $row['event_label'] }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl border border-stone-100 bg-stone-50/70 p-3 dark:border-stone-800 dark:bg-white/[0.025]">
                        <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-stone-400">{{ $row['log_label'] }}</p>
                        <p class="mt-0.5 text-[13px] font-semibold text-stone-800 dark:text-stone-100">{{ $row['description'] }}</p>
                        @if ($row['subject_label'])
                            <p class="mt-0.5 line-clamp-2 break-words text-[12px] text-stone-500 dark:text-stone-400" title="{{ $row['subject_label'] }}">
                                {{ $row['subject_label'] }}
                            </p>
                        @endif

                        @if (! empty($row['changes']))
                            <div class="mt-2 border-t border-stone-200/70 pt-2 dark:border-stone-700/60">
                                @include('admin.activity.partials.changes', ['changes' => $row['changes'], 'limit' => 4])
                            </div>
                        @endif
                    </div>

                    <p class="mt-2.5 flex items-center gap-1.5 text-[11px] text-stone-400 dark:text-stone-500"
                        title="{{ $createdAt?->translatedFormat('d M Y, H:i') }}">
                        <x-admin.icon name="clock" class="h-3.5 w-3.5 shrink-0" />
                        {{ $createdAt?->translatedFormat('d M Y, H:i') }}
                        <span class="text-stone-300 dark:text-stone-600" aria-hidden="true">&middot;</span>
                        {{ $createdAt?->diffForHumans() }}
                    </p>
                </article>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="adm-card hidden overflow-hidden xl:block">
            <div class="adm-table-wrap">
                <table class="adm-table min-w-[920px]">
                    <caption class="sr-only">Riwayat aktivitas pengguna portal</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="!w-[150px]">Waktu</th>
                            <th scope="col" class="!w-[200px]">Pelaku</th>
                            <th scope="col" class="!w-[260px]">Aktivitas</th>
                            <th scope="col">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $row)
                            @php
                                $createdAt = $row['created_at']?->copy()->locale('id');
                            @endphp
                            <tr>
                                <td class="!py-4 !align-top">
                                    <p class="whitespace-nowrap text-[13px] font-semibold text-stone-800 dark:text-stone-100">
                                        {{ $createdAt?->translatedFormat('d M Y') }}
                                    </p>
                                    <p class="mt-0.5 whitespace-nowrap text-[11px] tabular-nums text-stone-400 dark:text-stone-500"
                                        title="{{ $createdAt?->translatedFormat('d M Y, H:i') }}">
                                        {{ $createdAt?->format('H:i') }} &middot; {{ $createdAt?->diffForHumans() }}
                                    </p>
                                </td>
                                <td class="!py-4 !align-top">
                                    <div class="flex items-start gap-2.5">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-stone-100 to-stone-200 text-[11px] font-bold text-stone-600 ring-1 ring-inset ring-stone-200/70 dark:from-white/[0.08] dark:to-white/[0.04] dark:text-stone-200 dark:ring-white/10"
                                            aria-hidden="true">{{ $row['causer_initials'] }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-[13px] font-semibold text-stone-900 dark:text-stone-100">{{ $row['causer_name'] }}</p>
                                            <p class="mt-0.5 max-w-[150px] truncate text-[11px] text-stone-400 dark:text-stone-500" title="{{ $row['causer_email'] }}">
                                                {{ $row['causer_email'] ?? 'Tanpa akun' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="!py-4 !align-top">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="adm-chip ring-1 ring-inset {{ $toneChip[$row['event_tone']] ?? $toneChip['stone'] }}">
                                            {{ $row['event_label'] }}
                                        </span>
                                        <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-stone-400 dark:text-stone-500">
                                            {{ $row['log_label'] }}
                                        </span>
                                    </div>
                                    <p class="mt-1.5 text-[13px] font-semibold text-stone-800 dark:text-stone-100">{{ $row['description'] }}</p>
                                    @if ($row['subject_label'])
                                        <p class="mt-0.5 line-clamp-2 max-w-[240px] break-words text-[12px] text-stone-500 dark:text-stone-400" title="{{ $row['subject_label'] }}">
                                            {{ $row['subject_label'] }}
                                        </p>
                                    @endif
                                </td>
                                <td class="!py-4 !align-top">
                                    @if (! empty($row['changes']))
                                        @include('admin.activity.partials.changes', ['changes' => $row['changes'], 'limit' => 4])
                                    @else
                                        <span class="text-[12px] text-stone-400 dark:text-stone-500">Tidak ada detail perubahan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($activities->hasPages())
        <div class="mt-5">
            {{ $activities->links('admin.partials.pagination') }}
        </div>
    @endif

    <p class="mt-4 text-center text-[11px] text-stone-400 dark:text-stone-500">
        Log aktivitas lebih dari {{ (int) config('activitylog.clean_after_days', 365) }} hari dibersihkan otomatis oleh penjadwal harian.
    </p>
</x-admin-layout>
