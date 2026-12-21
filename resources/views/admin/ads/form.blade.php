@php
    $isEdit = isset($ad);
    $currentImage = $isEdit && $ad->image ? Storage::url($ad->image) : '';
@endphp

<x-admin-layout :title="$isEdit ? 'Edit Iklan' : 'Tambah Iklan'">
    <x-admin.page-header
        eyebrow="Konten"
        :title="$isEdit ? 'Edit Iklan' : 'Tambah Iklan'"
        :description="$isEdit ? 'Perbarui banner iklan ' . $ad->title . '.' : 'Buat banner iklan baru untuk situs.'"
        :actions="null">
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mx-auto mb-5 flex max-w-3xl items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-200" role="alert">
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

    <form action="{{ $isEdit ? route('admin.ads.update', $ad) : route('admin.ads.store') }}"
        method="POST" enctype="multipart/form-data" class="mx-auto max-w-3xl adm-card p-4 sm:p-6"
        x-data="{ imagePreview: {{ \Illuminate\Support\Js::from($currentImage) }} }">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5">
            <div>
                <label for="title" class="adm-label">Judul Iklan <span class="text-silet-red">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title', $ad->title ?? '') }}"
                    placeholder="Contoh: Promo Akhir Tahun" class="adm-input adm-input-lg" required autofocus>
                @error('title')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="image" class="adm-label">Gambar Banner</label>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div class="flex aspect-[16/6] w-full shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50 dark:border-stone-700 dark:bg-white/[0.03] sm:w-56">
                        <template x-if="imagePreview">
                            <img :src="imagePreview" alt="Pratinjau banner" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!imagePreview">
                            <span class="flex flex-col items-center gap-1 text-stone-400">
                                <x-admin.icon name="image" class="h-6 w-6" />
                                <span class="text-[11px]">Belum ada gambar</span>
                            </span>
                        </template>
                    </div>
                    <div class="min-w-0 flex-1">
                        <input type="file" name="image" id="image" accept="image/*"
                            class="block w-full cursor-pointer rounded-xl border border-stone-300 bg-white text-sm text-stone-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-stone-100 file:px-4 file:py-2.5 file:text-[13px] file:font-semibold file:text-stone-700 hover:file:bg-stone-200 dark:border-stone-700 dark:bg-stone-950/40 dark:text-stone-300 dark:file:bg-white/10 dark:file:text-stone-200 dark:hover:file:bg-white/15"
                            @change="
                                const file = $event.target.files[0];
                                if (file) {
                                    const reader = new FileReader();
                                    reader.onload = e => imagePreview = e.target.result;
                                    reader.readAsDataURL(file);
                                } else {
                                    imagePreview = {{ \Illuminate\Support\Js::from($currentImage) }};
                                }
                            ">
                        <p class="adm-help">Format gambar, maksimal 2 MB.{{ $isEdit && $ad->image ? ' Biarkan kosong jika tidak ingin mengganti gambar.' : '' }}</p>
                        @error('image')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="url" class="adm-label">URL Tujuan</label>
                <input type="url" name="url" id="url" value="{{ old('url', $ad->url ?? '') }}"
                    placeholder="https://contoh.com/promo" class="adm-input" autocomplete="off">
                <p class="adm-help">Tautan saat banner iklan diklik.</p>
                @error('url')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="position" class="adm-label">Posisi Iklan <span class="text-silet-red">*</span></label>
                <select name="position" id="position" class="adm-input" required>
                    <option value="leaderboard" {{ old('position', $ad->position ?? 'sidebar') === 'leaderboard' ? 'selected' : '' }}>Leaderboard</option>
                    <option value="sidebar" {{ old('position', $ad->position ?? 'sidebar') === 'sidebar' ? 'selected' : '' }}>Sidebar</option>
                    <option value="skyscraper" {{ old('position', $ad->position ?? 'sidebar') === 'skyscraper' ? 'selected' : '' }}>Skyscraper</option>
                </select>
                @error('position')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-3 transition hover:border-stone-300 dark:border-stone-800 dark:hover:border-stone-700">
                    <input type="checkbox" name="is_active" value="1" class="adm-check mt-0.5"
                        {{ old('is_active', $ad->is_active ?? true) ? 'checked' : '' }}>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-stone-900 dark:text-stone-100">Aktifkan Iklan</span>
                        <span class="block text-xs leading-snug text-stone-500 dark:text-stone-400">Iklan hanya tampil di situs jika opsi ini dicentang.</span>
                    </span>
                </label>
                @error('is_active')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.ads.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
            <button type="submit" class="adm-btn adm-btn-primary">
                <x-admin.icon name="save" class="h-[18px] w-[18px]" />
                {{ $isEdit ? 'Perbarui Iklan' : 'Simpan Iklan' }}
            </button>
        </div>
    </form>
</x-admin-layout>
