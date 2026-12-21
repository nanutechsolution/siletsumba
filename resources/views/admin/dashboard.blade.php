<x-admin-layout title="Dashboard">
    @php
        $user = Auth::user();
        $firstName = \Illuminate\Support\Str::of($user->name)->trim()->explode(' ')->first();
        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $isAdminEditor = $user->hasAnyRole(['admin', 'editor', 'super-admin']);
    @endphp

    <x-admin.page-header
        eyebrow="Ringkasan Redaksi"
        :title="$greeting . ', ' . $firstName"
        :description="'Edisi ' . now()->locale('id')->translatedFormat('l, d F Y') . ' — pantau performa berita dan moderasi dari satu layar.'">
        <x-slot:actions>
            @role('admin|editor|writer|super-admin')
                <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="plus" class="h-[18px] w-[18px]" />
                    Tulis Berita
                </a>
            @endrole
            @role('admin|editor|super-admin')
                @if ($pendingComments > 0)
                    <a href="{{ route('admin.comments.index') }}" class="adm-btn adm-btn-secondary">
                        <x-admin.icon name="chat" class="h-[18px] w-[18px]" />
                        Moderasi
                        <span class="rounded-full bg-silet-red px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{{ $pendingComments }}</span>
                    </a>
                @endif
            @endrole
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Statistik --}}
    <section aria-label="Statistik utama" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="adm-card relative overflow-hidden p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400">
                    <x-admin.icon name="newspaper" class="h-5 w-5" />
                </span>
                <span class="hidden text-[10px] font-bold uppercase tracking-widest text-stone-400 sm:block">Berita</span>
            </div>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($totalArticles) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Total Berita</p>
        </div>

        <div class="adm-card relative overflow-hidden p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sumba-gold/10 text-sumba-gold dark:bg-sumba-gold/15 dark:text-amber-400">
                    <x-admin.icon name="eye" class="h-5 w-5" />
                </span>
                <span class="hidden text-[10px] font-bold uppercase tracking-widest text-stone-400 sm:block">Views</span>
            </div>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($totalViews) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Total Views</p>
        </div>

        <div class="adm-card relative overflow-hidden p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                    <x-admin.icon name="chat" class="h-5 w-5" />
                </span>
                <span class="hidden text-[10px] font-bold uppercase tracking-widest text-stone-400 sm:block">{{ number_format($totalComments) }} total</span>
            </div>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($pendingComments) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Komentar Pending</p>
        </div>

        <div class="adm-card relative overflow-hidden p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                    <x-admin.icon name="users" class="h-5 w-5" />
                </span>
                <span class="hidden text-[10px] font-bold uppercase tracking-widest text-stone-400 sm:block">Tim</span>
            </div>
            <p class="mt-4 font-display text-[1.7rem] font-bold leading-none text-stone-900 dark:text-white sm:text-4xl">{{ number_format($activeWriters) }}</p>
            <p class="mt-1.5 text-xs font-medium text-stone-500 dark:text-stone-400 sm:text-sm">Penulis Aktif</p>
        </div>
    </section>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:mt-6 sm:gap-5 xl:grid-cols-12">

        {{-- Berita Terbaru --}}
        <section class="adm-card overflow-hidden xl:col-span-7" aria-labelledby="dashboard-recent-articles">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                <div class="min-w-0">
                    <h2 id="dashboard-recent-articles" class="adm-section-title">Berita Terbaru</h2>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">5 tulisan terakhir di redaksi</p>
                </div>
                <a href="{{ route('admin.articles.index') }}" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-silet-red hover:underline dark:text-red-400">
                    Semua <x-admin.icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </div>

            <ul class="divide-y divide-stone-100 dark:divide-stone-800">
                @forelse ($recentArticles as $article)
                    <li class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-stone-50/70 dark:hover:bg-white/[0.02] sm:gap-4 sm:px-5">
                        <span class="w-5 shrink-0 pt-0.5 text-center font-display text-base font-bold text-stone-300 dark:text-stone-600">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                                @if ($article->category)
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ $article->category->name }}</span>
                                @endif
                            </div>
                            <p class="mt-1.5 line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">
                                @if ($isAdminEditor)
                                    <a href="{{ route('admin.articles.edit', $article->slug) }}" class="hover:text-silet-red dark:hover:text-red-400">{{ $article->title }}</a>
                                @else
                                    {{ $article->title }}
                                @endif
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-stone-500 dark:text-stone-400">
                                <span class="inline-flex items-center gap-1">
                                    <x-admin.icon name="user" class="h-3.5 w-3.5" />
                                    {{ $article->user->name ?? 'Admin' }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <x-admin.icon name="clock" class="h-3.5 w-3.5" />
                                    {{ $article->created_at->diffForHumans() }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <x-admin.icon name="eye" class="h-3.5 w-3.5" />
                                    {{ number_format($article->views ?? 0) }}
                                </span>
                            </div>
                        </div>
                        @if ($isAdminEditor)
                            <a href="{{ route('admin.articles.edit', $article->slug) }}"
                                class="adm-icon-btn !h-10 !w-10 shrink-0" aria-label="Edit {{ $article->title }}">
                                <x-admin.icon name="edit" class="h-[18px] w-[18px]" />
                            </a>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-10 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                            <x-admin.icon name="newspaper" class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada berita.</p>
                        @role('admin|editor|writer|super-admin')
                            <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tulis berita pertama</a>
                        @endrole
                    </li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-4 sm:space-y-5 xl:col-span-5">

            {{-- Komentar Menunggu --}}
            @role('admin|editor|super-admin')
                <section class="adm-card overflow-hidden" aria-labelledby="dashboard-recent-comments">
                    <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                        <div class="min-w-0">
                            <h2 id="dashboard-recent-comments" class="adm-section-title">Komentar Menunggu</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Perlu persetujuan redaksi</p>
                        </div>
                        <a href="{{ route('admin.comments.index') }}" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-silet-red hover:underline dark:text-red-400">
                            Semua <x-admin.icon name="chevron-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>

                    <ul class="divide-y divide-stone-100 dark:divide-stone-800">
                        @forelse ($recentComments as $comment)
                            <li class="px-4 py-3.5 sm:px-5">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                        <x-admin.icon name="user" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="flex flex-wrap items-center gap-x-2 text-sm font-semibold text-stone-900 dark:text-stone-100">
                                            {{ $comment->name }}
                                            <span class="text-[11px] font-normal text-stone-400">{{ $comment->created_at->diffForHumans() }}</span>
                                        </p>
                                        <p class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">{{ $comment->body }}</p>
                                        @if ($comment->article)
                                            <p class="mt-1 truncate text-[11px] text-stone-400">pada {{ $comment->article->title }}</p>
                                        @endif
                                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                            <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="adm-btn adm-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">
                                                    <x-admin.icon name="check" class="h-4 w-4" /> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-secondary">
                                                    Tolak
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.comments.edit', $comment->id) }}" class="adm-btn adm-btn-sm adm-btn-ghost">Edit</a>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center">
                                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <x-admin.icon name="check-circle" class="h-5 w-5" />
                                </span>
                                <p class="mt-2.5 text-sm font-medium text-stone-600 dark:text-stone-300">Semua komentar sudah dimoderasi.</p>
                            </li>
                        @endforelse
                    </ul>
                </section>
            @endrole

            {{-- Terpopuler --}}
            <section class="adm-card overflow-hidden" aria-labelledby="dashboard-trending">
                <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                    <div class="min-w-0">
                        <h2 id="dashboard-trending" class="adm-section-title">Terpopuler</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Berdasarkan jumlah pembaca</p>
                    </div>
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sumba-gold/10 text-sumba-gold dark:bg-sumba-gold/15 dark:text-amber-400">
                        <x-admin.icon name="bolt" class="h-[18px] w-[18px]" />
                    </span>
                </div>
                <ol class="divide-y divide-stone-100 dark:divide-stone-800">
                    @forelse ($trendingArticles as $article)
                        <li class="flex items-start gap-3 px-4 py-3 sm:px-5">
                            <span class="w-7 shrink-0 font-display text-2xl font-bold leading-none text-sumba-gold">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 font-display text-sm font-semibold leading-snug text-stone-900 dark:text-stone-100">
                                    @if ($article->is_published)
                                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener" class="hover:text-silet-red dark:hover:text-red-400">{{ $article->title }}</a>
                                    @else
                                        {{ $article->title }}
                                    @endif
                                </p>
                                <div class="mt-1 flex items-center gap-2 text-[11px] text-stone-500 dark:text-stone-400">
                                    <span class="truncate">{{ $article->category->name ?? 'Tanpa kategori' }}</span>
                                    <span class="text-stone-300 dark:text-stone-600">•</span>
                                    <span class="inline-flex shrink-0 items-center gap-1">
                                        <x-admin.icon name="eye" class="h-3.5 w-3.5" />
                                        {{ number_format($article->views) }}
                                    </span>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-stone-500">Belum ada data kunjungan.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</x-admin-layout>
