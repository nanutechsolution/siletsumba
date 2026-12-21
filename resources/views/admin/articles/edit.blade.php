<x-admin-layout title="Edit Berita" :hideBottomNav="true">
    @php
        $authUser = Auth::user();
        $isEditorial = $authUser->hasAnyRole(['admin', 'editor', 'super-admin']);
    @endphp

    <x-admin.page-header
        eyebrow="Editor Berita"
        :title="'Edit Berita'"
        description="Perbarui konten, gambar, dan status publikasi berita.">
        <x-slot:actions>
            @if ($article->is_published)
                <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"
                    class="adm-btn adm-btn-secondary">
                    <x-admin.icon name="eye" class="h-[18px] w-[18px]" /> Lihat Publik
                </a>
            @else
                <a href="{{ route('admin.articles.preview', $article->slug) }}" target="_blank" rel="noopener"
                    class="adm-btn adm-btn-secondary">
                    <x-admin.icon name="eye" class="h-[18px] w-[18px]" /> Preview
                </a>
            @endif
        </x-slot:actions>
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

    <form action="{{ route('admin.articles.update', $article->slug) }}" method="POST" enctype="multipart/form-data" id="article-form" novalidate>
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">

            {{-- ===== Kolom utama ===== --}}
            <div class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-8">

                <div class="adm-card p-4 sm:p-5">
                    <label for="title" class="adm-label">Judul Berita <span class="text-silet-red">*</span></label>
                    <textarea name="title" id="title" rows="2" required
                        class="adm-input adm-input-lg adm-title-input font-display text-lg font-semibold leading-snug sm:text-xl">{{ old('title', $article->title) }}</textarea>
                    @error('title')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                    <div class="mt-2 flex items-center justify-between text-[11px] text-stone-400">
                        <span>Maksimal 255 karakter</span>
                        <span id="title-count">0 / 255</span>
                    </div>
                </div>

                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <label for="editor" class="adm-label !mb-0">Konten Berita <span class="text-silet-red">*</span></label>
                        <span id="word-count" class="text-[11px] font-medium text-stone-400">0 kata</span>
                    </div>
                    <div class="adm-editor">
                        <div id="editor"></div>
                    </div>
                    <input type="hidden" name="content" id="content-input" value="{{ old('content', $article->content) }}">
                    @error('content')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Gambar --}}
                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="adm-section-title">Gambar Berita</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Kelola galeri gambar untuk artikel ini.</p>
                        </div>
                        <span class="adm-chip bg-stone-100 text-stone-600 dark:bg-white/5 dark:text-stone-300">
                            {{ $article->getMedia('images')->count() }} gambar
                        </span>
                    </div>

                    {{-- Gambar saat ini --}}
                    <div class="mb-5">
                        <p class="adm-label">Gambar Saat Ini</p>
                        <div id="old-image-preview" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            @forelse ($article->getMedia('images') as $media)
                                @php
                                    try {
                                        $imgUrl = $media->hasGeneratedConversion('responsive') ? $media->getUrl('responsive') : $media->getUrl();
                                    } catch (\Throwable $e) {
                                        $imgUrl = $media->getUrl();
                                    }
                                @endphp
                                <div class="group relative aspect-[4/3] overflow-hidden rounded-xl border border-stone-200 bg-stone-100 dark:border-stone-700 dark:bg-white/5" data-id="{{ $media->id }}">
                                    <img src="{{ $imgUrl }}" alt="Gambar artikel" loading="lazy" class="h-full w-full object-cover">
                                    <button type="button"
                                        class="delete-old-image absolute right-1.5 top-1.5 flex h-8 w-8 items-center justify-center rounded-full bg-black/65 text-white backdrop-blur transition hover:bg-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                                        aria-label="Hapus gambar ini" title="Hapus gambar">
                                        <x-admin.icon name="x" class="h-4 w-4" />
                                    </button>
                                </div>
                            @empty
                                <div class="col-span-full flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-stone-200 py-8 text-center dark:border-stone-800">
                                    <x-admin.icon name="image" class="h-6 w-6 text-stone-300 dark:text-stone-600" />
                                    <p class="text-xs text-stone-500 dark:text-stone-400">Belum ada gambar.</p>
                                </div>
                            @endforelse
                        </div>
                        <div id="delete-images"></div>
                    </div>

                    {{-- Tambah gambar baru --}}
                    <div>
                        <label for="new-images" class="adm-label">Tambah Gambar Baru</label>
                        <input type="file" name="new_images[]" id="new-images" multiple accept="image/*"
                            class="block w-full cursor-pointer rounded-xl border border-stone-300 bg-white text-sm text-stone-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-stone-100 file:px-4 file:py-2.5 file:text-[13px] file:font-semibold file:text-stone-700 hover:file:bg-stone-200 dark:border-stone-700 dark:bg-stone-950/40 dark:text-stone-300 dark:file:bg-white/10 dark:file:text-stone-200 dark:hover:file:bg-white/15">
                        @error('new_images.*')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                        <div id="new-image-preview" class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3"></div>
                    </div>
                </div>
            </div>

            {{-- ===== Sidebar ===== --}}
            <div class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-4">

                {{-- Publikasi --}}
                <div class="adm-card p-4 sm:p-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="adm-section-title">Publikasi</h2>
                        <x-status-badge :status="$article->status" :scheduled-at="$article->scheduled_at" />
                    </div>

                    @if ($isEditorial)
                        <div x-data="{ status: '{{ old('status', $article->status) }}' }" class="space-y-2.5">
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
                                    value="{{ old('scheduled_at', $article->scheduled_at ? $article->scheduled_at->format('Y-m-d\TH:i') : '') }}"
                                    class="adm-input">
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
                                Perubahan disimpan sebagai <span class="font-semibold text-stone-700 dark:text-stone-200">Draft</span> untuk ditinjau editor.
                            </p>
                        </div>
                    @endif

                    @if ($isEditorial)
                    <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-3 transition hover:border-stone-300 dark:border-stone-800 dark:hover:border-stone-700">
                        <input type="checkbox" name="is_breaking" value="1" class="adm-check mt-0.5"
                            {{ old('is_breaking', $article->is_breaking) ? 'checked' : '' }}>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">Breaking News</span>
                            <span class="block text-xs leading-snug text-stone-500 dark:text-stone-400">Tampil lebih menonjol di beranda dengan label "Breaking".</span>
                        </span>
                    </label>
                    @error('is_breaking')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                    @endif
                </div>

                {{-- Kategori & Tag --}}
                <div class="adm-card p-4 sm:p-5">
                    <h2 class="adm-section-title mb-3">Klasifikasi</h2>

                    <div class="mb-4">
                        <label for="category_id" class="adm-label">Kategori <span class="text-silet-red">*</span></label>
                        <select name="category_id" id="category_id" required class="adm-input">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $article->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tags" class="adm-label">Tag</label>
                        <select name="tags[]" id="tags" multiple placeholder="Pilih atau ketik tag...">
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->id }}" @if (in_array($tag->id, old('tags', $article->tags->pluck('id')->toArray()))) selected @endif>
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
                    <div>
                        <label for="location_short" class="adm-label">Lokasi Singkat</label>
                        <input type="text" name="location_short" id="location_short"
                            value="{{ old('location_short', $article->location_short) }}"
                            placeholder="Wewewa Barat, Sumba Barat Daya" class="adm-input">
                        <p class="adm-help">Nama daerah / kabupaten.</p>
                        @error('location_short')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Info artikel --}}
                <div class="adm-card-soft p-4 text-xs text-stone-500 dark:text-stone-400">
                    <dl class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <dt>Penulis</dt>
                            <dd class="truncate font-semibold text-stone-700 dark:text-stone-200">{{ $article->user->name ?? 'Admin' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt>Dibuat</dt>
                            <dd class="font-medium text-stone-700 dark:text-stone-200">{{ $article->created_at->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt>Terakhir diperbarui</dt>
                            <dd class="font-medium text-stone-700 dark:text-stone-200">{{ $article->updated_at->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt>Dilihat</dt>
                            <dd class="font-medium text-stone-700 dark:text-stone-200">{{ number_format($article->views ?? 0) }} kali</dd>
                        </div>
                    </dl>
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
                Perbarui Berita
            </button>
        </div>
    </form>

    {{-- ===== Sticky mobile action bar ===== --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200/80 bg-white/95 px-3 py-2.5 shadow-[0_-8px_30px_-18px_rgba(28,25,23,0.35)] backdrop-blur-md dark:border-stone-800 dark:bg-[#141110]/95 lg:hidden adm-safe-bottom">
        <div class="mx-auto flex max-w-6xl items-center gap-2">
            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-secondary flex-1">Batal</a>
            <button type="submit" form="article-form" class="adm-btn adm-btn-primary flex-[1.6]">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Perbarui Berita
            </button>
        </div>
    </div>

    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
        <script src="https://cdn.quilljs.com/1.3.7/quill.js"></script>
        <script>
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
                        placeholder: 'Pilih atau ketik tag...',
                    });
                }

                // ==== Quill ====
                const contentInput = document.getElementById('content-input');
                const editorElement = document.getElementById('editor');
                if (contentInput && editorElement && window.Quill) {
                    const quill = new Quill('#editor', {
                        theme: 'snow',
                        placeholder: 'Tulis konten berita di sini...',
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

                    if (contentInput.value) quill.root.innerHTML = contentInput.value;

                    const wordCount = document.getElementById('word-count');
                    const updateWordCount = () => {
                        const text = quill.getText().trim();
                        const words = text ? text.split(/\s+/).length : 0;
                        if (wordCount) wordCount.textContent = words + ' kata';
                        contentInput.value = quill.root.innerHTML;
                    };
                    quill.on('text-change', updateWordCount);
                    updateWordCount();

                    const form = document.getElementById('article-form');
                    form.addEventListener('submit', function (e) {
                        contentInput.value = quill.root.innerHTML;
                        if (!contentInput.value.trim() || quill.getText().trim() === '') {
                            alert('Konten tidak boleh kosong!');
                            e.preventDefault();
                            quill.focus();
                        }
                    });
                }

                // ==== Hapus gambar lama ====
                const deletedImageIds = [];
                const oldImagePreviewContainer = document.getElementById('old-image-preview');
                const deleteImagesContainer = document.getElementById('delete-images');

                if (oldImagePreviewContainer && deleteImagesContainer) {
                    oldImagePreviewContainer.addEventListener('click', function (e) {
                        const deleteButton = e.target.closest('.delete-old-image');
                        if (!deleteButton) return;

                        const imageContainer = deleteButton.closest('[data-id]');
                        if (!imageContainer) return;
                        const imageId = imageContainer.dataset.id;

                        if (confirm('Apakah Anda yakin ingin menghapus gambar ini?')) {
                            deletedImageIds.push(imageId);
                            deleteImagesContainer.innerHTML = '';
                            deletedImageIds.forEach(id => {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'delete_images[]';
                                input.value = id;
                                deleteImagesContainer.appendChild(input);
                            });
                            imageContainer.remove();
                        }
                    });
                }

                // ==== Preview gambar baru ====
                const newImagesInput = document.getElementById('new-images');
                const newImagePreviewContainer = document.getElementById('new-image-preview');
                if (newImagesInput && newImagePreviewContainer) {
                    newImagesInput.addEventListener('change', function (event) {
                        newImagePreviewContainer.innerHTML = '';
                        Array.from(event.target.files).forEach(file => {
                            if (!file.type.startsWith('image/')) return;
                            const container = document.createElement('div');
                            container.className = 'relative aspect-[4/3] overflow-hidden rounded-xl border border-stone-200 bg-stone-100 dark:border-stone-700 dark:bg-white/5';
                            const img = document.createElement('img');
                            img.src = URL.createObjectURL(file);
                            img.alt = file.name;
                            img.className = 'h-full w-full object-cover';
                            const caption = document.createElement('span');
                            caption.className = 'absolute inset-x-0 bottom-0 truncate bg-black/55 px-2 py-1 text-[10px] font-medium text-white';
                            caption.textContent = file.name;
                            container.appendChild(img);
                            container.appendChild(caption);
                            newImagePreviewContainer.appendChild(container);
                        });
                    });
                }

                // ==== Scroll ke error pertama ====
                const firstError = document.querySelector('.adm-error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        </script>
    @endpush
</x-admin-layout>
