<x-admin-layout title="Edit Tag">
    <x-admin.page-header
        eyebrow="Klasifikasi Konten"
        :title="'Edit Tag'"
        :description="'Perbarui nama tag ' . $tag->name . '.'"
        :actions="null">
    </x-admin.page-header>

    <div class="mx-auto max-w-2xl">
        <form action="{{ route('admin.tags.update', $tag) }}" method="POST" class="adm-card p-4 sm:p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="adm-label">Nama Tag <span class="text-silet-red">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name', $tag->name) }}"
                    class="adm-input adm-input-lg" required autofocus>
                <p class="adm-help">Slug saat ini: <code class="font-semibold">{{ $tag->slug }}</code></p>
                @error('name')
                    <p class="adm-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.tags.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Perbarui Tag
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
