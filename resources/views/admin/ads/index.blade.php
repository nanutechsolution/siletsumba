@php
    $positionLabels = [
        'leaderboard' => 'Leaderboard',
        'sidebar' => 'Sidebar',
        'skyscraper' => 'Skyscraper',
    ];
@endphp

<x-admin-layout title="Iklan">
    <x-admin.page-header
        eyebrow="Konten"
        title="Manajemen Iklan"
        description="Kelola banner iklan yang tampil di situs beserta posisi dan statusnya.">
        <x-slot:actions>
            <a href="{{ route('admin.ads.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Iklan
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-4 flex items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $ads->total() }}</span> iklan terdaftar
        </p>
    </div>

    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @forelse ($ads as $ad)
            <article class="adm-card overflow-hidden">
                <div class="flex gap-3 p-3.5">
                    <div class="relative h-[74px] w-[110px] shrink-0 overflow-hidden rounded-xl border border-stone-200 bg-stone-100 dark:border-stone-700 dark:bg-white/5">
                        @if ($ad->image)
                            <img src="{{ Storage::url($ad->image) }}" alt="{{ $ad->title }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full w-full items-center justify-center text-stone-400">
                                <x-admin.icon name="image" class="h-6 w-6" />
                            </span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="adm-chip {{ $ad->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $ad->is_active ? 'bg-emerald-500' : 'bg-stone-400' }}"></span>
                                {{ $ad->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span class="adm-chip bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                {{ $positionLabels[$ad->position] ?? $ad->position }}
                            </span>
                        </div>
                        <h3 class="mt-1.5 line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">{{ $ad->title }}</h3>
                        <p class="mt-1 truncate text-[11px] text-stone-500 dark:text-stone-400">
                            {{ $ad->url ?: 'Tanpa tautan' }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-stone-400">
                            {{ number_format($ad->views ?? 0) }} views · {{ number_format($ad->clicks ?? 0) }} klik
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 border-t border-stone-100 bg-stone-50/60 px-3.5 py-3 dark:border-stone-800 dark:bg-white/[0.02]">
                    <a href="{{ route('admin.ads.edit', $ad) }}" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>
                    <form action="{{ route('admin.ads.destroy', $ad) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus iklan ini?')">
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
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                    <x-admin.icon name="bolt" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada iklan.</p>
                <a href="{{ route('admin.ads.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tambah iklan</a>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[780px]">
                <thead>
                    <tr>
                        <th>Iklan</th>
                        <th>Posisi</th>
                        <th>Status</th>
                        <th>Performa</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ads as $ad)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-stone-200 bg-stone-100 dark:border-stone-700 dark:bg-white/5">
                                        @if ($ad->image)
                                            <img src="{{ Storage::url($ad->image) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-stone-400">
                                                <x-admin.icon name="image" class="h-5 w-5" />
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 max-w-[280px]">
                                        <p class="line-clamp-2 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">{{ $ad->title }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-stone-500 dark:text-stone-400">{{ $ad->url ?: 'Tanpa tautan' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="adm-chip bg-stone-100 text-stone-600 dark:bg-white/5 dark:text-stone-300">
                                    {{ $positionLabels[$ad->position] ?? $ad->position }}
                                </span>
                            </td>
                            <td>
                                <span class="adm-chip {{ $ad->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $ad->is_active ? 'bg-emerald-500' : 'bg-stone-400' }}"></span>
                                    {{ $ad->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <p class="text-xs font-semibold tabular-nums text-stone-700 dark:text-stone-200">{{ number_format($ad->views ?? 0) }} views</p>
                                <p class="text-[11px] tabular-nums text-stone-400">{{ number_format($ad->clicks ?? 0) }} klik</p>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.ads.edit', $ad) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $ad->title }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    <form action="{{ route('admin.ads.destroy', $ad) }}" method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus iklan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus {{ $ad->title }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center">
                                <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada iklan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($ads->hasPages())
        <div class="mt-5">
            {{ $ads->links('admin.partials.pagination') }}
        </div>
    @endif
</x-admin-layout>
