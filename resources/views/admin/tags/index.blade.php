<x-admin-layout title="Tag">
    <x-admin.page-header
        eyebrow="Klasifikasi Konten"
        title="Manajemen Tag"
        description="Kelola kata kunci untuk membantu pembaca menemukan berita terkait.">
        <x-slot:actions>
            <a href="{{ route('admin.tags.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Tag
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-4 flex items-center justify-between gap-2">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
            <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $tags->total() }}</span> tag terdaftar
        </p>
    </div>

    @if ($tags->isEmpty())
        <div class="adm-card px-5 py-12 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                <x-admin.icon name="tag" class="h-6 w-6" />
            </span>
            <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada tag.</p>
            <a href="{{ route('admin.tags.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tambah tag pertama</a>
        </div>
    @else
        {{-- Mobile: chip cards --}}
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:hidden">
            @foreach ($tags as $tag)
                <div class="adm-card flex items-center gap-2 p-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                        <x-admin.icon name="tag" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $tag->name }}</p>
                        <p class="truncate text-[11px] text-stone-400">{{ $tag->slug }}</p>
                    </div>
                    <a href="{{ route('admin.tags.edit', $tag->id) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $tag->name }}">
                        <x-admin.icon name="edit" class="h-4 w-4" />
                    </a>
                    <form action="{{ route('admin.tags.destroy', $tag->id) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus tag ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                            title="Hapus" aria-label="Hapus {{ $tag->name }}">
                            <x-admin.icon name="trash" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="adm-card hidden overflow-hidden md:block">
            <div class="adm-table-wrap">
                <table class="adm-table min-w-[520px]">
                    <thead>
                        <tr>
                            <th>Nama Tag</th>
                            <th>Slug</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tags as $tag)
                            <tr>
                                <td>
                                    <span class="inline-flex items-center gap-2.5 font-semibold text-stone-900 dark:text-stone-100">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                            <x-admin.icon name="tag" class="h-4 w-4" />
                                        </span>
                                        {{ $tag->name }}
                                    </span>
                                </td>
                                <td class="text-xs text-stone-500 dark:text-stone-400">{{ $tag->slug }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.tags.edit', $tag->id) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $tag->name }}">
                                            <x-admin.icon name="edit" class="h-4 w-4" />
                                        </a>
                                        <form action="{{ route('admin.tags.destroy', $tag->id) }}" method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus tag ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                                title="Hapus" aria-label="Hapus {{ $tag->name }}">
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

    @if ($tags->hasPages())
        <div class="mt-5">
            {{ $tags->links('admin.partials.pagination') }}
        </div>
    @endif
</x-admin-layout>
