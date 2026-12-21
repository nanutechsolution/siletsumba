@if (Auth::user()?->isModerator())
    @php
        $pendingNotificationCount = (int) ($pendingComments ?? 0);
        $unreadNotificationCount = (int) ($unreadCommentNotifications ?? 0);
        $recentPendingList = $recentPendingComments ?? collect();
        $readNotificationIds = $readCommentNotificationIds ?? [];
    @endphp

    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
        <button type="button" @click="open = !open"
            class="adm-icon-btn relative"
            aria-label="Notifikasi komentar: {{ $pendingNotificationCount }} menunggu moderasi, {{ $unreadNotificationCount }} belum dibaca"
            aria-haspopup="true"
            :aria-expanded="open" aria-expanded="false"
            data-comment-notifications
            data-pending-count="{{ $pendingNotificationCount }}"
            data-unread-count="{{ $unreadNotificationCount }}">
            <x-admin.icon name="bell" class="h-5 w-5" />
            @if ($pendingNotificationCount > 0)
                <span class="absolute right-1 top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-silet-red px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#f6f4f0] dark:ring-[#0e0c0b]">
                    {{ $pendingNotificationCount > 99 ? '99+' : $pendingNotificationCount }}
                </span>
            @endif
        </button>

        <div x-show="open" x-cloak x-transition.origin.top.right
            class="fixed inset-x-3 top-16 z-50 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl dark:border-stone-700 dark:bg-[#1a1614] sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[380px]"
            role="dialog" aria-label="Notifikasi komentar">
            <div class="flex items-center justify-between gap-2 border-b border-stone-100 px-4 py-3 dark:border-stone-800">
                <div class="min-w-0">
                    <p class="font-display text-sm font-bold text-stone-900 dark:text-white">Notifikasi Komentar</p>
                    <p class="mt-0.5 text-[11px] text-stone-500 dark:text-stone-400">
                        @if ($unreadNotificationCount > 0)
                            {{ $unreadNotificationCount }} belum dibaca
                        @else
                            Semua sudah dibaca
                        @endif
                    </p>
                </div>
                @if ($unreadNotificationCount > 0)
                    <form method="POST" action="{{ route('admin.comment-notifications.read-all') }}">
                        @csrf
                        <button type="submit"
                            class="shrink-0 rounded-lg px-2 py-1 text-[11px] font-semibold text-silet-red transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
            </div>

            <ul class="max-h-[min(70vh,400px)] divide-y divide-stone-100 overflow-y-auto dark:divide-stone-800">
                @forelse ($recentPendingList as $pendingComment)
                    @php
                        $isRead = in_array((int) $pendingComment->id, $readNotificationIds, true);
                    @endphp
                    <li>
                        <a href="{{ route('admin.comments.index', ['focus' => $pendingComment->id]) }}"
                            class="flex items-start gap-3 px-4 py-3 transition hover:bg-stone-50 dark:hover:bg-white/[0.03] {{ $isRead ? '' : 'bg-silet-red/[0.03] dark:bg-silet-red/[0.06]' }}">
                            <span class="mt-1.5 flex h-2 w-2 shrink-0 rounded-full {{ $isRead ? 'bg-stone-300 dark:bg-stone-600' : 'bg-silet-red' }}"
                                aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="truncate text-[13px] font-semibold text-stone-900 dark:text-stone-100">{{ $pendingComment->name }}</span>
                                    @unless ($isRead)
                                        <span class="rounded-full bg-silet-red/10 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-silet-red dark:bg-red-500/15 dark:text-red-300">Baru</span>
                                    @endunless
                                </span>
                                <span class="mt-0.5 block truncate text-[11px] text-stone-500 dark:text-stone-400">
                                    {{ $pendingComment->article?->title ?? 'Artikel tidak ditemukan' }}
                                </span>
                                <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[10px] text-stone-400">{{ $pendingComment->created_at?->diffForHumans() }}</span>
                                    <x-status-badge :status="$pendingComment->status" class="!px-1.5 !py-0.5 !text-[10px]" />
                                </span>
                            </span>
                            <x-admin.icon name="chevron-right" class="mt-1 h-3.5 w-3.5 shrink-0 text-stone-300 dark:text-stone-600" />
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <x-admin.icon name="check-circle" class="h-5 w-5" />
                        </span>
                        <p class="mt-2 text-xs font-medium text-stone-600 dark:text-stone-300">Tidak ada komentar yang menunggu moderasi.</p>
                    </li>
                @endforelse
            </ul>

            <a href="{{ route('admin.comments.index') }}"
                class="flex items-center justify-center gap-1 border-t border-stone-100 px-4 py-2.5 text-xs font-semibold text-silet-red transition hover:bg-red-50/60 dark:border-stone-800 dark:text-red-400 dark:hover:bg-red-500/10">
                Buka halaman moderasi
                <x-admin.icon name="chevron-right" class="h-3.5 w-3.5" />
            </a>
        </div>
    </div>
@endif
