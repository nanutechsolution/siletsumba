<x-admin-layout title="Tambah Tag">
    <x-admin.page-header
        eyebrow="Klasifikasi Konten"
        title="Tambah Tag"
        description="Buat kata kunci baru untuk berita."
        :actions="null">
    </x-admin.page-header>

    <div class="mx-auto max-w-2xl">
        <form action="{{ route('admin.tags.store') }}" method="POST" class="adm-card p-4 sm:p-6">
            @csrf

            <div>
                <label for="name" class="adm-label">Nama Tag <span class="text-silet-red">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Sumba Barat Daya"
                    class="adm-input adm-input-lg" required autofocus>
                <p class="adm-help">Slug akan dibuat otomatis dari nama tag.</p>
                @error('name')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.tags.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Tag
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
