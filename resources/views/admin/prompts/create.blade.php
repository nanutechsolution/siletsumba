<x-admin-layout title="Tambah Template Gaya Redaksi">
    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="Tambah Template Gaya Redaksi"
        description="Buat panduan gaya penulisan baru untuk AI Article Writer."
        :actions="null">
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')

    <div class="mx-auto max-w-3xl">
        <form action="{{ route('admin.prompts.store') }}" method="POST" class="adm-card p-4 sm:p-6">
            @csrf

            <div class="space-y-5">
                <div>
                    <label for="name" class="adm-label">Nama (ID Unik) <span class="text-silet-red">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="laporan_khusus"
                        class="adm-input font-mono" required autofocus>
                    <p class="adm-help">Gunakan huruf kecil dan garis bawah. Nama ini tampil di pilihan Template Gaya Redaksi pada AI Article Writer.</p>
                    @error('name')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="adm-label">Deskripsi <span class="text-silet-red">*</span></label>
                    <textarea name="description" id="description" rows="3" class="adm-input"
                        placeholder="Jelaskan kegunaan gaya penulisan ini untuk redaksi..." required>{{ old('description') }}</textarea>
                    @error('description')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prompt_template" class="adm-label">Panduan Gaya <span class="text-silet-red">*</span></label>
                    <textarea name="prompt_template" id="prompt_template" rows="10"
                        class="adm-input font-mono text-[13px] leading-relaxed"
                        placeholder="Tulis arahan gaya penulisan untuk AI di sini..." required>{{ old('prompt_template') }}</textarea>
                    <div class="adm-help space-y-1.5">
                        <p>
                            Placeholder yang tersedia:
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{title}</code>
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{category}</code>
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{location}</code>
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{facts}</code>
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{quotes}</code>
                            <code class="mx-0.5 rounded bg-stone-100 px-1 py-0.5 text-[11px] font-semibold dark:bg-white/10">{konten}</code>
                            (fakta + kutipan).
                        </p>
                        <p>Tulis arahan gaya, sudut pandang, dan struktur. Instruksi format HTML/JSON di dalam template otomatis diabaikan agar hasil AI Article Writer tetap sesuai format berita.</p>
                    </div>
                    @error('prompt_template')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.prompts.index') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Template
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
