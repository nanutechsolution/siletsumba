<x-admin-layout title="Tambah Prompt">
    <x-admin.page-header
        eyebrow="Konten"
        title="Tambah Prompt Baru"
        description="Buat template AI baru untuk membantu penulisan berita."
        :actions="null">
    </x-admin.page-header>

    <div class="mx-auto max-w-3xl">
        <form action="{{ route('admin.prompts.store') }}" method="POST" class="adm-card p-4 sm:p-6"
            x-data="{ buttonText: {{ \Illuminate\Support\Js::from(old('button_text', '')) }}, color: '{{ old('color', '#E41E2D') }}' }">
            @csrf

            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="adm-label">Nama (ID Unik) <span class="text-silet-red">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="rapikan_tambah_konten"
                            class="adm-input font-mono" required autofocus>
                        <p class="adm-help">Gunakan huruf kecil dan garis bawah.</p>
                        @error('name')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="button_text" class="adm-label">Teks Tombol <span class="text-silet-red">*</span></label>
                        <input type="text" name="button_text" id="button_text" x-model="buttonText"
                            value="{{ old('button_text') }}" placeholder="Rapikan Berita" class="adm-input" required>
                        @error('button_text')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="adm-label">Deskripsi <span class="text-silet-red">*</span></label>
                    <textarea name="description" id="description" rows="3" class="adm-input"
                        placeholder="Jelaskan kegunaan prompt ini untuk redaksi..." required>{{ old('description') }}</textarea>
                    @error('description')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prompt_template" class="adm-label">Template Prompt <span class="text-silet-red">*</span></label>
                    <textarea name="prompt_template" id="prompt_template" rows="10"
                        class="adm-input font-mono text-[13px] leading-relaxed"
                        placeholder="Tulis instruksi untuk AI di sini..." required>{{ old('prompt_template') }}</textarea>
                    <p class="adm-help">
                        Placeholder yang tersedia:
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{title}</code>
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{facts}</code>
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{quotes}</code>
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{category}</code>
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{location}</code>
                        <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{konten}</code>
                    </p>
                    @error('prompt_template')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="color" class="adm-label">Warna Tombol (Hex) <span class="text-silet-red">*</span></label>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="color" name="color" id="color" x-model="color"
                            value="{{ old('color', '#E41E2D') }}"
                            class="h-12 w-16 cursor-pointer rounded-xl border border-stone-300 bg-white p-1 shadow-sm dark:border-stone-700 dark:bg-stone-900" required>
                        <span class="pointer-events-none inline-flex items-center rounded-lg px-3.5 py-2 text-sm font-semibold text-white shadow-sm"
                            :style="`background-color: ${color}`"
                            x-text="buttonText || 'Pratinjau Tombol'">{{ old('button_text') ?: 'Pratinjau Tombol' }}</span>
                    </div>
                    @error('color')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.prompts.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Prompt
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
