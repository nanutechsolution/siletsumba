@php
    $isEdit = isset($page);
@endphp

<x-admin-layout :title="$isEdit ? 'Edit Halaman' : 'Tambah Halaman'" :hideBottomNav="true">
    <x-admin.page-header
        eyebrow="Konten"
        :title="$isEdit ? 'Edit Halaman' : 'Tambah Halaman'"
        :description="$isEdit ? 'Perbarui halaman statis ' . $page->title . '.' : 'Buat halaman statis baru untuk situs.'"
        :actions="null">
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-200" role="alert">
            <x-admin.icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
            <div class="min-w-0 text-sm">
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-[13px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form id="page-form" action="{{ $isEdit ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
        method="POST" class="mx-auto max-w-4xl" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
            <div class="min-w-0 space-y-4 sm:space-y-5 lg:col-span-8">
                <div class="adm-card p-4 sm:p-5">
                    <label for="title" class="adm-label">Judul Halaman <span class="text-silet-red">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title', $page->title ?? '') }}"
                        placeholder="Contoh: Tentang Kami" class="adm-input adm-input-lg font-display text-lg font-semibold" required>
                    @error('title')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <label for="quill-editor" class="adm-label !mb-0">Konten <span class="text-silet-red">*</span></label>
                        <span id="page-word-count" class="text-[11px] font-medium text-stone-400">0 kata</span>
                    </div>
                    <div class="adm-editor">
                        <div id="quill-editor"></div>
                    </div>
                    <textarea name="content" id="content" class="hidden">{{ old('content', $page->content ?? '') }}</textarea>
                    @error('content')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="min-w-0 space-y-4 sm:space-y-5 lg:col-span-4">
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Publikasi</h2>

                    <div>
                        <label for="status" class="adm-label">Status</label>
                        <select name="status" id="status" class="adm-input">
                            <option value="draft" {{ old('status', $page->status ?? 'draft') == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ old('status', $page->status ?? 'draft') == 'published' ? 'selected' : '' }}>Published</option>
                        </select>
                        @error('status')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-4">
                        <input type="hidden" name="show_in_footer" value="0">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-3 transition hover:border-stone-300 dark:border-stone-800 dark:hover:border-stone-700">
                            <input type="checkbox" name="show_in_footer" value="1" class="adm-check mt-0.5"
                                {{ old('show_in_footer', $page->show_in_footer ?? false) ? 'checked' : '' }}>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">Tampilkan di Footer</span>
                                <span class="block text-xs leading-snug text-stone-500 dark:text-stone-400">Tautan halaman muncul di bagian footer situs.</span>
                            </span>
                        </label>
                        @error('show_in_footer')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($isEdit)
                        <p class="mt-3 text-[11px] text-stone-400">
                            Slug: <code class="font-semibold">/page/{{ $page->slug }}</code>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-5 hidden items-center justify-between gap-3 lg:flex">
            <a href="{{ route('admin.pages.index') }}" class="adm-btn adm-btn-ghost">
                <x-admin.icon name="arrow-left" class="h-4 w-4" /> Batal
            </a>
            <button type="submit" class="adm-btn adm-btn-primary min-w-[160px]">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" />
                {{ $isEdit ? 'Perbarui Halaman' : 'Simpan Halaman' }}
            </button>
        </div>
    </form>

    {{-- Sticky mobile action bar --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200/80 bg-white/95 px-3 py-2.5 shadow-[0_-8px_30px_-18px_rgba(28,25,23,0.35)] backdrop-blur-md dark:border-stone-800 dark:bg-[#141110]/95 lg:hidden adm-safe-bottom">
        <div class="mx-auto flex max-w-6xl items-center gap-2">
            <a href="{{ route('admin.pages.index') }}" class="adm-btn adm-btn-secondary flex-1">Batal</a>
            <button type="submit" form="page-form" class="adm-btn adm-btn-primary flex-[1.6]">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" />
                {{ $isEdit ? 'Perbarui Halaman' : 'Simpan Halaman' }}
            </button>
        </div>
    </div>

    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">

    @push('scripts')
        <script src="https://cdn.quilljs.com/1.3.7/quill.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const contentTextarea = document.getElementById('content');
                const editorElement = document.getElementById('quill-editor');
                if (!contentTextarea || !editorElement || !window.Quill) return;

                const quill = new Quill('#quill-editor', {
                    theme: 'snow',
                    placeholder: 'Tulis konten halaman di sini...',
                    modules: {
                        toolbar: [
                            [{ header: [1, 2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['link', 'blockquote', 'code-block', 'image'],
                            ['clean']
                        ]
                    }
                });

                if (contentTextarea.value) quill.root.innerHTML = contentTextarea.value;

                const wordCount = document.getElementById('page-word-count');
                const sync = () => {
                    const text = quill.getText().trim();
                    const words = text ? text.split(/\s+/).length : 0;
                    if (wordCount) wordCount.textContent = words + ' kata';
                    contentTextarea.value = quill.root.innerHTML;
                };
                quill.on('text-change', sync);
                sync();

                const form = document.getElementById('page-form');
                form.addEventListener('submit', function (e) {
                    contentTextarea.value = quill.root.innerHTML;
                    if (!contentTextarea.value.trim() || quill.getText().trim() === '') {
                        alert('Konten tidak boleh kosong!');
                        e.preventDefault();
                        quill.focus();
                    }
                });

                const firstError = document.querySelector('.adm-error');
                if (firstError) firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        </script>
    @endpush
</x-admin-layout>
