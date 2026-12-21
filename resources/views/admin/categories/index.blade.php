<x-admin-layout title="Kategori">
    <x-admin.page-header
        eyebrow="Klasifikasi Konten"
        title="Manajemen Kategori"
        description="Atur rubrik berita beserta warna identitasnya.">
        <x-slot:actions>
            <a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Kategori
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @forelse ($categories as $category)
            <div class="adm-card overflow-hidden">
                <div class="flex items-center gap-3 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white shadow-sm"
                        style="background-color: {{ $category->color ?: '#57534e' }};">
                        {{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-base font-bold text-stone-900 dark:text-stone-100">{{ $category->name }}</p>
                        <p class="truncate text-xs text-stone-500 dark:text-stone-400">/{{ $category->slug }}</p>
                    </div>
                    <span class="h-4 w-4 shrink-0 rounded-full ring-2 ring-white shadow dark:ring-stone-700"
                        style="background-color: {{ $category->color ?: '#57534e' }};" title="{{ $category->color }}"></span>
                </div>
                <div class="grid grid-cols-2 gap-2 border-t border-stone-100 bg-stone-50/60 px-4 py-3 dark:border-stone-800 dark:bg-white/[0.02]">
                    <a href="{{ route('admin.categories.edit', $category->slug) }}" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>
                    <form action="{{ route('admin.categories.destroy', $category->slug) }}" method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger-soft w-full">
                            <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="adm-card px-5 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                    <x-admin.icon name="folder" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada kategori.</p>
                <a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tambah kategori</a>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[560px]">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Slug</th>
                        <th>Warna</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-white"
                                        style="background-color: {{ $category->color ?: '#57534e' }};">
                                        {{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}
                                    </span>
                                    <span class="font-semibold text-stone-900 dark:text-stone-100">{{ $category->name }}</span>
                                </div>
                            </td>
                            <td class="text-xs text-stone-500 dark:text-stone-400">{{ $category->slug }}</td>
                            <td>
                                <span class="inline-flex items-center gap-2 text-xs font-medium text-stone-600 dark:text-stone-300">
                                    <span class="h-4 w-4 rounded-full ring-1 ring-black/10" style="background-color: {{ $category->color ?: '#57534e' }};"></span>
                                    {{ $category->color ?: '#57534e' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.categories.edit', $category->slug) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $category->name }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    <form action="{{ route('admin.categories.destroy', $category->slug) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus {{ $category->name }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center">
                                <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada kategori.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($categories->hasPages())
        <div class="mt-5">
            {{ $categories->links('admin.partials.pagination') }}
        </div>
    @endif
</x-admin-layout>
