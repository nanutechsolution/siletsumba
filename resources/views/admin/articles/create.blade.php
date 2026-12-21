<x-admin-layout title="Tulis Berita" :hideBottomNav="true">
    @php
        $authUser = Auth::user();
        $isAdmin = $authUser->hasAnyRole(['admin', 'super-admin']);
        $isEditorial = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
    @endphp

    <x-admin.page-header
        eyebrow="Editor Berita"
        title="Tulis Berita Baru"
        description="Susun berita yang tajam dan terpercaya. Bagian bertanda wajib harus diisi."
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

    <form id="article-form" action="{{ route('admin.articles.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">

            {{-- ===== Kolom utama ===== --}}
            <div class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-8">

                {{-- Judul --}}
                <div class="adm-card p-4 sm:p-5">
                    <label for="title" class="adm-label">
                        Judul Berita <span class="text-silet-red">*</span>
                    </label>
                    <textarea name="title" id="title" rows="2" required
                        placeholder="Tulis judul yang jelas, singkat, dan kuat..."
                        class="adm-input adm-input-lg adm-title-input font-display text-lg font-semibold leading-snug sm:text-xl">{{ old('title') }}</textarea>
                    @error('title')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                    <div class="mt-2 flex items-center justify-between text-[11px] text-stone-400">
                        <span>Maksimal 255 karakter</span>
                        <span id="title-count">0 / 255</span>
                    </div>
                </div>

                {{-- Konten --}}
                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <label for="editor" class="adm-label !mb-0">
                            Isi Berita <span class="text-silet-red">*</span>
                        </label>
                        <span id="word-count" class="text-[11px] font-medium text-stone-400">0 kata</span>
                    </div>

                    @if ($isAdmin)
                        <div class="mb-3 rounded-xl border border-stone-200/80 bg-stone-50/70 p-3 dark:border-stone-800 dark:bg-white/[0.03]">
                            <div class="flex items-start gap-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sumba-gold/10 text-sumba-gold dark:text-amber-400">
                                    <x-admin.icon name="sparkles" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-semibold text-stone-800 dark:text-stone-100">Bantu tulis dengan AI</p>
                                    <p class="text-xs leading-relaxed text-stone-500 dark:text-stone-400">
                                        Isi fakta &amp; kutipan di bawah, lalu pilih template untuk membuat draft konten.
                                    </p>
                                    <div class="mt-2.5 flex flex-wrap gap-2">
                                        @forelse ($prompts as $prompt)
                                            @php
                                                $hexColor = ltrim($prompt->color ?: '#57534e', '#');
                                                if (strlen($hexColor) === 3) {
                                                    $hexColor = $hexColor[0] . $hexColor[0] . $hexColor[1] . $hexColor[1] . $hexColor[2] . $hexColor[2];
                                                }
                                                $luminance = 0;
                                                if (strlen($hexColor) === 6 && ctype_xdigit($hexColor)) {
                                                    $luminance = 0.299 * hexdec(substr($hexColor, 0, 2))
                                                        + 0.587 * hexdec(substr($hexColor, 2, 2))
                                                        + 0.114 * hexdec(substr($hexColor, 4, 2));
                                                }
                                                $promptTextColor = $luminance > 165 ? '#1c1917' : '#ffffff';
                                            @endphp
                                            <button type="button"
                                                class="adm-btn adm-btn-sm shadow-sm hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                                                style="background-color: {{ $prompt->color ?: '#57534e' }}; color: {{ $promptTextColor }};"
                                                data-prompt-name="{{ $prompt->name }}"
                                                data-prompt-template="{{ $prompt->prompt_template }}"
                                                title="{{ $prompt->description }}">
                                                {{ $prompt->button_text }}
                                            </button>
                                        @empty
                                            <span class="text-xs text-stone-400">Belum ada template prompt.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="adm-editor">
                        <div id="editor"></div>
                    </div>
                    <textarea name="content" id="content" class="hidden">{{ old('content') }}</textarea>
                    @error('content')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Fakta / Kutipan (untuk AI) --}}
                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-4">
                        <h2 class="adm-section-title">Bahan Berita</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                            Data pendukung untuk template AI dan referensi redaksi.
                        </p>
                    </div>

                    @if ($isAdmin)
                        <div class="mb-4">
                            <label for="facts" class="adm-label">Fakta / Kronologi</label>
                            <textarea name="facts" id="facts" rows="4"
                                placeholder="Masukkan kronologi, data, atau poin penting yang AI gunakan untuk menulis berita"
                                class="adm-input">{{ old('facts') }}</textarea>
                            <p class="adm-help">Isi informasi yang jelas dan lengkap. AI memakai data ini untuk menyusun konten.</p>
                            @error('facts')
                                <p class="adm-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="quotes" class="adm-label">Kutipan / Narasumber</label>
                        <textarea name="quotes" id="quotes" rows="3"
                            placeholder="Masukkan pernyataan narasumber atau kutipan yang relevan"
                            class="adm-input">{{ old('quotes') }}</textarea>
                        <p class="adm-help">Kutipan langsung dari narasumber atau pernyataan penting.</p>
                        @error('quotes')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ===== Sidebar ===== --}}
            <div class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-4">

                {{-- Publikasi --}}
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Publikasi</h2>

                    @if ($isEditorial)
                        <div x-data="{ status: '{{ old('status', 'draft') }}' }" class="space-y-2.5">
                            @foreach ([
                                ['value' => 'draft', 'label' => 'Draft', 'desc' => 'Belum tampil ke publik', 'icon' => 'edit'],
                                ['value' => 'published', 'label' => 'Terbit Sekarang', 'desc' => 'Langsung tampil di situs', 'icon' => 'globe'],
                                ['value' => 'scheduled', 'label' => 'Jadwalkan', 'desc' => 'Terbit otomatis di waktu tertentu', 'icon' => 'calendar'],
                            ] as $opt)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition"
                                    :class="status === '{{ $opt['value'] }}'
                                        ? 'border-silet-red bg-silet-red/[0.04] ring-1 ring-silet-red dark:bg-silet-red/10'
                                        : 'border-stone-200 bg-white hover:border-stone-300 dark:border-stone-800 dark:bg-white/[0.02] dark:hover:border-stone-700'">
                                    <input type="radio" name="status" value="{{ $opt['value'] }}" x-model="status" class="sr-only">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition"
                                        :class="status === '{{ $opt['value'] }}' ? 'bg-silet-red text-white' : 'bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400'">
                                        <x-admin.icon :name="$opt['icon']" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">{{ $opt['label'] }}</span>
                                        <span class="block text-xs leading-snug text-stone-500 dark:text-stone-400">{{ $opt['desc'] }}</span>
                                    </span>
                                    <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition"
                                        :class="status === '{{ $opt['value'] }}' ? 'border-silet-red bg-silet-red' : 'border-stone-300 dark:border-stone-600'">
                                        <span class="h-1.5 w-1.5 rounded-full bg-white" x-show="status === '{{ $opt['value'] }}'"></span>
                                    </span>
                                </label>
                            @endforeach

                            <div x-show="status === 'scheduled'" x-transition x-cloak class="rounded-xl border border-dashed border-stone-300 bg-stone-50/70 p-3 dark:border-stone-700 dark:bg-white/[0.02]">
                                <label for="scheduled_at" class="adm-label">Tanggal &amp; Jam Terbit</label>
                                <input type="datetime-local" name="scheduled_at" id="scheduled_at"
                                    value="{{ old('scheduled_at') }}" class="adm-input">
                                <p class="adm-help">Wajib diisi jika memilih jadwal terbit.</p>
                                @error('scheduled_at')
                                    <p class="adm-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="status" value="draft">
                        <div class="flex items-start gap-2.5 rounded-xl bg-stone-50 p-3 dark:bg-white/[0.03]">
                            <x-admin.icon name="lock" class="mt-0.5 h-4 w-4 shrink-0 text-stone-400" />
                            <p class="text-xs leading-relaxed text-stone-500 dark:text-stone-400">
                                Artikel dari penulis disimpan sebagai <span class="font-semibold text-stone-700 dark:text-stone-200">Draft</span> dan akan ditinjau editor sebelum terbit.
                            </p>
                        </div>
                    @endif

                    <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-3 transition hover:border-stone-300 dark:border-stone-800 dark:hover:border-stone-700">
                        <input type="checkbox" name="is_breaking" value="1" class="adm-check mt-0.5"
                            {{ old('is_breaking') ? 'checked' : '' }}>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">Breaking News</span>
                            <span class="block text-xs leading-snug text-stone-500 dark:text-stone-400">Tampil lebih menonjol di beranda dengan label "Breaking".</span>
                        </span>
                    </label>
                    @error('is_breaking')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kategori & Tag --}}
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Klasifikasi</h2>

                    <div class="mb-4">
                        <label for="category_id" class="adm-label">Kategori <span class="text-silet-red">*</span></label>
                        <select name="category_id" id="category_id" required class="adm-input">
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tags" class="adm-label">Tag <span class="text-silet-red">*</span></label>
                        <select id="tags" name="tags[]" multiple placeholder="Pilih atau ketik tag baru...">
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->id }}" {{ in_array($tag->id, old('tags', [])) ? 'selected' : '' }}>
                                    {{ $tag->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="adm-help">Ketik untuk menambah tag baru atau pilih dari daftar.</p>
                        @error('tags')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Lokasi --}}
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Lokasi</h2>
                    <div class="space-y-4">
                        <div>
                            <label for="location_short" class="adm-label">Lokasi Singkat <span class="text-silet-red">*</span></label>
                            <input type="text" name="location_short" id="location_short"
                                value="{{ old('location_short') }}" placeholder="Wewewa Barat, Sumba Barat Daya" class="adm-input">
                            <p class="adm-help">Nama daerah / kabupaten.</p>
                            @error('location_short')
                                <p class="adm-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="location" class="adm-label">Lokasi Detail</label>
                            <input type="text" name="location" id="location"
                                value="{{ old('location') }}" placeholder="Desa / Kecamatan / Kota, Sumba" class="adm-input">
                            <p class="adm-help">Lokasi lengkap untuk konteks berita.</p>
                            @error('location')
                                <p class="adm-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Gambar Utama --}}
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Gambar Utama <span class="text-silet-red">*</span></h2>

                    <div x-data="imageUploader()">
                        <div @dragover.prevent="dragOver = true" @dragleave.prevent="dragOver = false"
                            @drop.prevent="handleDrop($event)"
                            :class="dragOver
                                ? 'border-silet-red bg-silet-red/[0.04]'
                                : 'border-stone-300 bg-stone-50/70 hover:border-stone-400 dark:border-stone-700 dark:bg-white/[0.02] dark:hover:border-stone-600'"
                            class="relative flex min-h-[160px] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed p-4 text-center transition">
                            <input type="file" name="image" accept="image/*" x-ref="input"
                                @change="handleFile($event)" class="absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
                                aria-label="Pilih gambar utama">

                            <template x-if="!preview">
                                <div class="pointer-events-none flex flex-col items-center gap-2 text-stone-400">
                                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white shadow-sm dark:bg-white/5">
                                        <x-admin.icon name="upload" class="h-5 w-5" />
                                    </span>
                                    <span class="text-[13px] font-medium text-stone-600 dark:text-stone-300">Ketuk untuk memilih gambar</span>
                                    <span class="text-[11px] text-stone-400">atau tarik &amp; lepas file ke sini</span>
                                </div>
                            </template>

                            <template x-if="preview">
                                <div class="relative w-full">
                                    <img :src="preview" alt="Pratinjau gambar" class="mx-auto max-h-56 w-full rounded-lg object-cover">
                                </div>
                            </template>
                        </div>

                        <template x-if="preview">
                            <div class="mt-2.5 flex items-center justify-between gap-2 rounded-lg bg-stone-50 px-3 py-2 dark:bg-white/[0.03]">
                                <div class="min-w-0 text-[11px] leading-tight text-stone-600 dark:text-stone-300">
                                    <p class="truncate font-semibold" x-text="fileName"></p>
                                    <p class="text-stone-400" x-text="fileSize"></p>
                                </div>
                                <button type="button" @click="resetFile()"
                                    class="adm-btn adm-btn-sm adm-btn-danger-soft shrink-0 !min-h-[34px] !px-2.5">
                                    Hapus
                                </button>
                            </div>
                        </template>

                        <p class="adm-help">Format JPG, PNG, GIF, atau SVG. Maksimal 5&nbsp;MB.</p>
                        @error('image')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Action bar (desktop) ===== --}}
        <div class="mt-5 hidden items-center justify-between gap-3 lg:flex">
            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-ghost">
                <x-admin.icon name="arrow-left" class="h-4 w-4" /> Batal
            </a>
            <button type="submit" class="adm-btn adm-btn-primary min-w-[160px]">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" />
                Simpan Berita
            </button>
        </div>
    </form>

    {{-- ===== Sticky mobile action bar ===== --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200/80 bg-white/95 px-3 py-2.5 shadow-[0_-8px_30px_-18px_rgba(28,25,23,0.35)] backdrop-blur-md dark:border-stone-800 dark:bg-[#141110]/95 lg:hidden adm-safe-bottom">
        <div class="mx-auto flex max-w-6xl items-center gap-2">
            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-secondary flex-1">Batal</a>
            <button type="submit" form="article-form" class="adm-btn adm-btn-primary flex-[1.6]">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Berita
            </button>
        </div>
    </div>

    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
        <script src="https://cdn.quilljs.com/1.3.7/quill.js"></script>
        <script>
            function imageUploader() {
                return {
                    file: null,
                    preview: null,
                    fileName: '',
                    fileSize: '',
                    dragOver: false,

                    handleFile(event) {
                        const f = event.target.files[0];
                        if (f) this.assignFile(f);
                    },

                    handleDrop(event) {
                        const f = event.dataTransfer.files[0];
                        if (!f) return;
                        this.assignFile(f);
                        this.$refs.input.files = event.dataTransfer.files;
                        this.dragOver = false;
                    },

                    assignFile(f) {
                        if (f.size > 5 * 1024 * 1024) {
                            alert('Ukuran maksimal 5MB!');
                            this.resetFile();
                            return;
                        }
                        this.file = f;
                        this.fileName = f.name;
                        this.fileSize = (f.size / 1024 / 1024).toFixed(2) + ' MB';

                        const reader = new FileReader();
                        reader.onload = e => this.preview = e.target.result;
                        reader.readAsDataURL(f);

                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(f);
                        this.$refs.input.files = dataTransfer.files;
                    },

                    resetFile() {
                        this.file = null;
                        this.preview = null;
                        this.fileName = '';
                        this.fileSize = '';
                        if (this.$refs.input) this.$refs.input.value = '';
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                // ==== Title counter ====
                const titleInput = document.getElementById('title');
                const titleCount = document.getElementById('title-count');
                if (titleInput && titleCount) {
                    const updateTitleCount = () => {
                        titleCount.textContent = titleInput.value.length + ' / 255';
                        titleCount.classList.toggle('text-silet-red', titleInput.value.length > 255);
                    };
                    titleInput.addEventListener('input', updateTitleCount);
                    updateTitleCount();
                }

                // ==== Tags (Tom Select) ====
                if (window.TomSelect && document.getElementById('tags')) {
                    new TomSelect('#tags', {
                        plugins: ['remove_button'],
                        create: true,
                        persist: false,
                        maxOptions: null,
                        sortField: { field: 'text', direction: 'asc' },
                        items: @json(old('tags', [])),
                        placeholder: 'Pilih atau ketik tag baru...',
                    });
                }

                // ==== Quill editor ====
                const editorElement = document.getElementById('editor');
                const contentTextarea = document.getElementById('content');
                if (!editorElement || !contentTextarea || !window.Quill) return;

                const editorQuill = new Quill('#editor', {
                    placeholder: 'Tulis isi berita di sini...',
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            [{ header: [1, 2, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            ['link', 'image'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['blockquote', 'code-block'],
                            ['clean']
                        ]
                    }
                });

                if (contentTextarea.value) editorQuill.root.innerHTML = contentTextarea.value;

                const wordCount = document.getElementById('word-count');
                const updateWordCount = () => {
                    const text = editorQuill.getText().trim();
                    const words = text ? text.split(/\s+/).length : 0;
                    if (wordCount) wordCount.textContent = words + ' kata';
                    contentTextarea.value = editorQuill.root.innerHTML;
                };
                editorQuill.on('text-change', updateWordCount);
                updateWordCount();

                const form = document.getElementById('article-form');
                if (form) {
                    form.addEventListener('submit', function (e) {
                        contentTextarea.value = editorQuill.root.innerHTML;
                        if (!contentTextarea.value.trim() || editorQuill.getText().trim() === '') {
                            alert('Konten tidak boleh kosong!');
                            e.preventDefault();
                            editorQuill.focus();
                        }
                    });
                }

                // ==== AI generation ====
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const aiButtons = Array.from(document.querySelectorAll('[data-prompt-name]'));

                function setButtonsLoading(activeButton, loading) {
                    aiButtons.forEach(btn => {
                        if (loading) {
                            btn.dataset.originalText = btn.innerHTML;
                            if (btn === activeButton) {
                                btn.innerHTML = '<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Membuat...';
                            }
                            btn.disabled = true;
                            btn.classList.add('opacity-50', 'cursor-not-allowed');
                        } else {
                            if (btn.dataset.originalText) btn.innerHTML = btn.dataset.originalText;
                            btn.disabled = false;
                            btn.classList.remove('opacity-50', 'cursor-not-allowed');
                        }
                    });
                }

                async function callAI(prompt, button) {
                    setButtonsLoading(button, true);
                    try {
                        const res = await fetch("{{ route('admin.articles.generate-content') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({ prompt })
                        });

                        const data = await res.json().catch(() => ({}));
                        if (res.ok && typeof data.content === 'string') {
                            try {
                                let content = data.content.replace(/^```html\s*/i, '').replace(/```$/, '').trim();
                                const delta = editorQuill.clipboard.convert(content);
                                editorQuill.setContents(delta, 'silent');
                                updateWordCount();
                                editorQuill.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            } catch (err) {
                                console.error('Gagal memuat konten AI:', err);
                                alert('Gagal memuat konten AI.');
                            }
                        } else {
                            alert('Gagal generate: ' + (data.error || data.message || 'Terjadi kesalahan.'));
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Kesalahan server/jaringan.');
                    } finally {
                        setButtonsLoading(button, false);
                    }
                }

                aiButtons.forEach(button => {
                    button.addEventListener('click', function () {
                        const promptTemplate = this.dataset.promptTemplate || '';
                        const promptName = this.dataset.promptName;
                        const title = (document.getElementById('title')?.value || '').trim();
                        const categorySelect = document.querySelector('select[name="category_id"]');
                        const category = categorySelect && categorySelect.selectedIndex >= 0
                            ? categorySelect.options[categorySelect.selectedIndex].text
                            : '';
                        const location = (document.getElementById('location')?.value || '').trim();
                        const facts = (document.getElementById('facts')?.value || '').trim();
                        const quotes = (document.getElementById('quotes')?.value || '').trim();
                        const content = contentTextarea.value.trim();

                        if (promptName === 'rapikan_tambah_konten') {
                            if (!content) {
                                alert('Masukkan konten terlebih dahulu untuk dirapikan & ditambahkan!');
                                editorQuill.focus();
                                return;
                            }
                            callAI(promptTemplate.replace(/{konten}/g, content), this);
                            return;
                        }

                        if (!title) {
                            alert('Masukkan judul terlebih dahulu!');
                            document.getElementById('title')?.focus();
                            return;
                        }
                        if (!location) {
                            alert('Masukkan Detail Lokasi terlebih dahulu!');
                            document.getElementById('location')?.focus();
                            return;
                        }
                        if (!facts) {
                            alert('Masukkan Fakta / Kronologi terlebih dahulu!');
                            document.getElementById('facts')?.focus();
                            return;
                        }

                        const finalPrompt = promptTemplate
                            .replace(/{title}/g, title)
                            .replace(/{category}/g, category)
                            .replace(/{location}/g, location || 'Tidak disebutkan')
                            .replace(/{facts}/g, facts || 'Tidak ada fakta tambahan')
                            .replace(/{quotes}/g, quotes || 'Tidak ada kutipan');
                        callAI(finalPrompt, this);
                    });
                });

                // ==== Scroll ke error pertama ====
                const firstError = document.querySelector('.adm-error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        </script>
    @endpush
</x-admin-layout>
