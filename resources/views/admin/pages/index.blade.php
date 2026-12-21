<x-admin-layout title="Halaman Statis">
    <x-admin.page-header
        eyebrow="Konten"
        title="Manajemen Halaman"
        description="Kelola halaman statis seperti Tentang Kami, Redaksi, dan Pedoman Media Siber.">
        <x-slot:actions>
            <a href="{{ route('admin.pages.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Halaman
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @forelse ($pages as $page)
            <article class="adm-card p-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                        <x-admin.icon name="page" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-badge :status="$page->status" />
                            @if ($page->show_in_footer)
                                <span class="adm-chip bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">Footer</span>
                            @endif
                        </div>
                        <h3 class="mt-1.5 font-display text-[15px] font-semibold leading-snug text-stone-900 dark:text-stone-100">{{ $page->title }}</h3>
                        <p class="mt-0.5 truncate text-[11px] text-stone-400">/page/{{ $page->slug }}</p>
                    </div>
                </div>
                <div class="mt-3.5 grid grid-cols-2 gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                    <a href="{{ route('admin.pages.edit', $page) }}" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>
                    <form action="{{ route('admin.pages.destroy', $page) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus halaman ini?')">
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
                    <x-admin.icon name="page" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada halaman statis.</p>
                <a href="{{ route('admin.pages.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tambah halaman</a>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[680px]">
                <thead>
                    <tr>
                        <th>Halaman</th>
                        <th>Status</th>
                        <th>Footer</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td>
                                <p class="font-semibold text-stone-900 dark:text-stone-100">{{ $page->title }}</p>
                                <p class="mt-0.5 text-[11px] text-stone-400">/page/{{ $page->slug }}</p>
                            </td>
                            <td>
                                <x-status-badge :status="$page->status" />
                            </td>
                            <td>
                                @if ($page->show_in_footer)
                                    <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Ya</span>
                                @else
                                    <span class="text-xs text-stone-400">Tidak</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $page->title }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    <form action="{{ route('admin.pages.destroy', $page) }}" method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus halaman ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus {{ $page->title }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center">
                                <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada halaman statis.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pages->hasPages())
        <div class="mt-5">
            {{ $pages->links('admin.partials.pagination') }}
        </div>
    @endif
</x-admin-layout>
