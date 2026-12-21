<x-admin-layout title="Edit Kategori">
    <x-admin.page-header
        eyebrow="Klasifikasi Konten"
        :title="'Edit Kategori'"
        :description="'Perbarui informasi kategori ' . $category->name . '.'"
        :actions="null">
    </x-admin.page-header>

    <div class="mx-auto max-w-2xl">
        <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="adm-card p-4 sm:p-6"
            x-data="{ color: '{{ old('color', $category->color ?? '#E41E2D') }}', name: {{ \Illuminate\Support\Js::from(old('name', $category->name)) }} }">
            @csrf
            @method('PUT')

            <div class="space-y-5">
                <div>
                    <label for="name" class="adm-label">Nama Kategori <span class="text-silet-red">*</span></label>
                    <input type="text" name="name" id="name" x-model="name" value="{{ old('name', $category->name) }}"
                        class="adm-input adm-input-lg" required autofocus>
                    @error('name')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                    <p class="adm-help">Slug saat ini: <code class="font-semibold">{{ $category->slug }}</code></p>
                </div>

                <div>
                    <label for="color" class="adm-label">Warna Kategori</label>
                    <div class="flex items-center gap-3">
                        <input type="color" name="color" id="color" x-model="color"
                            value="{{ old('color', $category->color ?? '#E41E2D') }}"
                            class="h-12 w-16 cursor-pointer rounded-xl border border-stone-300 bg-white p-1 shadow-sm dark:border-stone-700 dark:bg-stone-900">
                        <code class="rounded-lg bg-stone-100 px-2.5 py-1.5 text-xs font-semibold text-stone-600 dark:bg-white/5 dark:text-stone-300"
                            x-text="color.toUpperCase()">{{ strtoupper(old('color', $category->color ?? '#E41E2D')) }}</code>
                    </div>
                    @error('color')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="adm-label">Pratinjau</p>
                    <div class="adm-card-soft flex items-center gap-3 p-3.5">
                        <span class="h-9 w-9 shrink-0 rounded-lg" :style="`background-color: ${color}`"></span>
                        <span class="truncate text-sm font-semibold text-stone-800 dark:text-stone-100" x-text="name || 'Nama Kategori'">{{ $category->name }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Perbarui Kategori
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
