<x-admin-layout title="Komentar">
    <x-admin.page-header
        eyebrow="Interaksi Pembaca"
        title="Moderasi Komentar"
        description="Tinjau, setujui, atau tolak komentar sebelum tampil di situs.">
        <x-slot:actions>
            @if ($pendingComments > 0)
                <span class="adm-chip bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    {{ $pendingComments }} menunggu
                </span>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @forelse ($comments as $comment)
            <article data-comment-id="{{ $comment->id }}"
                class="adm-card p-4 {{ ($focusId ?? null) === $comment->id ? 'ring-2 ring-silet-red/40' : '' }}">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                        <x-admin.icon name="user" class="h-[18px] w-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $comment->name }}</p>
                            <x-status-badge :status="$comment->status" />
                        </div>
                        <p class="mt-0.5 text-[11px] text-stone-400">{{ $comment->created_at->diffForHumans() }}</p>
                        <p class="mt-2 whitespace-pre-line break-words text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">{{ $comment->body }}</p>
                        @if ($comment->article)
                            <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener"
                                class="mt-2.5 flex items-center gap-1.5 rounded-lg bg-stone-50 px-2.5 py-1.5 text-[11px] font-medium text-stone-500 transition hover:text-silet-red dark:bg-white/[0.03] dark:text-stone-400 dark:hover:text-red-400">
                                <x-admin.icon name="newspaper" class="h-3.5 w-3.5 shrink-0" />
                                <span class="truncate">{{ $comment->article->title }}</span>
                                <x-admin.icon name="external" class="ms-auto h-3 w-3 shrink-0" />
                            </a>
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                    @if ($comment->status === 'pending')
                        <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="adm-btn adm-btn-sm w-full bg-emerald-600 text-white hover:bg-emerald-700">
                                <x-admin.icon name="check" class="h-4 w-4" /> Setujui
                            </button>
                        </form>
                        <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                                Tolak
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('admin.comments.edit', $comment->id) }}" class="adm-btn adm-btn-sm adm-btn-secondary flex-1">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>
                    <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="flex-1"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus komentar ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger-soft w-full">
                            <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="adm-card px-5 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <x-admin.icon name="check-circle" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada komentar.</p>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[820px]">
                <thead>
                    <tr>
                        <th>Pengirim</th>
                        <th>Komentar</th>
                        <th>Artikel</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comments as $comment)
                        <tr data-comment-id="{{ $comment->id }}" class="{{ ($focusId ?? null) === $comment->id ? 'bg-red-50/60 dark:bg-red-500/[0.06]' : '' }}">
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                        <x-admin.icon name="user" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $comment->name }}</p>
                                        <p class="text-[11px] text-stone-400">{{ $comment->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="max-w-[280px] truncate text-[13px] text-stone-600 dark:text-stone-300" title="{{ $comment->body }}">
                                    {{ $comment->body }}
                                </p>
                            </td>
                            <td>
                                @if ($comment->article)
                                    <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener"
                                        class="block max-w-[180px] truncate text-xs font-medium text-silet-red hover:underline dark:text-red-400">
                                        {{ $comment->article->title }}
                                    </a>
                                @else
                                    <span class="text-xs text-stone-400">—</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$comment->status" />
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    @if ($comment->status === 'pending')
                                        <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-emerald-50 hover:!text-emerald-600 dark:hover:!bg-emerald-500/10"
                                                title="Setujui" aria-label="Setujui komentar {{ $comment->name }}">
                                                <x-admin.icon name="check" class="h-4 w-4" />
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-amber-50 hover:!text-amber-600 dark:hover:!bg-amber-500/10"
                                                title="Tolak" aria-label="Tolak komentar {{ $comment->name }}">
                                                <x-admin.icon name="x" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.comments.edit', $comment->id) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit komentar {{ $comment->name }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus komentar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus komentar {{ $comment->name }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <x-admin.icon name="check-circle" class="h-6 w-6" />
                                </span>
                                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada komentar.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($comments->hasPages())
        <div class="mt-5">
            {{ $comments->links('admin.partials.pagination') }}
        </div>
    @endif

    @if ($focusId)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const target = document.querySelector('[data-comment-id="{{ (int) $focusId }}"]:not([style*="display: none"])');
                if (target) {
                    target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            });
        </script>
    @endif
</x-admin-layout>
