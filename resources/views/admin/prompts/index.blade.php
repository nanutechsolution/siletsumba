<x-admin-layout title="Template Gaya Redaksi">
    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="Template Gaya Redaksi"
        description="Kelola panduan gaya penulisan yang dipakai AI Article Writer. Template hanya mengatur gaya; format JSON dan HTML disiapkan otomatis oleh AI Newsroom.">
        <x-slot:actions>
            <a href="{{ route('admin.prompts.create') }}" class="adm-btn adm-btn-primary">
                <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Template
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')

    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @forelse ($prompts as $prompt)
            <article class="adm-card p-4">
                <div class="min-w-0">
                    <h3 class="truncate font-mono text-[15px] font-bold text-stone-900 dark:text-stone-100">{{ $prompt->name }}</h3>
                    <p class="mt-1 text-[13px] leading-relaxed text-stone-600 dark:text-stone-300">{{ $prompt->description }}</p>
                </div>
                <p class="mt-3 line-clamp-2 rounded-xl bg-stone-50 px-3 py-2 font-mono text-[11px] leading-relaxed text-stone-500 dark:bg-white/[0.03] dark:text-stone-400">
                    {{ $prompt->prompt_template }}
                </p>
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                    <a href="{{ route('admin.prompts.edit', $prompt->id) }}" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                        <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                    </a>
                    <form action="{{ route('admin.prompts.destroy', $prompt->id) }}" method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus template ini?')">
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
                    <x-admin.icon name="sparkles" class="h-6 w-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada template gaya redaksi.</p>
                <a href="{{ route('admin.prompts.create') }}" class="adm-btn adm-btn-primary adm-btn-sm mt-3">Tambah template</a>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="adm-card hidden overflow-hidden md:block">
        <div class="adm-table-wrap">
            <table class="adm-table min-w-[720px]">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Deskripsi</th>
                        <th>Template</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prompts as $prompt)
                        <tr>
                            <td>
                                <span class="font-mono text-[13px] font-semibold text-stone-900 dark:text-stone-100">{{ $prompt->name }}</span>
                            </td>
                            <td>
                                <p class="max-w-[280px] truncate text-[13px] text-stone-500 dark:text-stone-400" title="{{ $prompt->description }}">
                                    {{ $prompt->description }}
                                </p>
                            </td>
                            <td>
                                <p class="max-w-[280px] truncate font-mono text-[11px] text-stone-400 dark:text-stone-500" title="{{ $prompt->prompt_template }}">
                                    {{ \Illuminate\Support\Str::limit($prompt->prompt_template, 70) }}
                                </p>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.prompts.edit', $prompt->id) }}" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit {{ $prompt->name }}">
                                        <x-admin.icon name="edit" class="h-4 w-4" />
                                    </a>
                                    <form action="{{ route('admin.prompts.destroy', $prompt->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus template ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus {{ $prompt->name }}">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center">
                                <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada template gaya redaksi.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($prompts->hasPages())
        <div class="mt-5">
            {{ $prompts->links('admin.partials.pagination') }}
        </div>
    @endif
</x-admin-layout>
