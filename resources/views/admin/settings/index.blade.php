@php
    $settingValue = fn (string $key) => optional($settings[$key] ?? null)->value ?? '';
    $logoSetting = $settings['site_logo_url'] ?? null;
    $logoUrl = '';
    if ($logoSetting) {
        try {
            $logoUrl = $logoSetting->getFirstMediaUrl('site_logo_url') ?? '';
        } catch (\Throwable $e) {
            $logoUrl = '';
        }
    }
@endphp

<x-admin-layout title="Pengaturan">
    <x-admin.page-header
        eyebrow="Sistem"
        title="Pengaturan Website"
        description="Atur identitas situs, kontak redaksi, logo, dan tautan sosial media.">
    </x-admin.page-header>

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data"
        id="settings-form" class="mx-auto max-w-4xl" x-data="{ photoPreview: {{ \Illuminate\Support\Js::from($logoUrl) }} }">
        @csrf

        <div class="space-y-4 sm:space-y-5">
            {{-- ===== Identitas Situs ===== --}}
            <section class="adm-card p-4 sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400">
                        <x-admin.icon name="globe" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="adm-section-title">Identitas Situs</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Nama, deskripsi, dan logo yang tampil di situs publik.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="site_name" class="adm-label">Nama Situs</label>
                        <input type="text" name="site_name" id="site_name"
                            value="{{ old('site_name', $settingValue('site_name')) }}"
                            placeholder="Silet Sumba" class="adm-input">
                        @error('site_name')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="site_description" class="adm-label">Deskripsi Situs</label>
                        <textarea name="site_description" id="site_description" rows="3"
                            placeholder="Berita & Inspirasi dari Sumba"
                            class="adm-input">{{ old('site_description', $settingValue('site_description')) }}</textarea>
                        @error('site_description')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="contact_address" class="adm-label">Alamat Redaksi</label>
                        <textarea name="contact_address" id="contact_address" rows="3"
                            placeholder="Alamat kantor redaksi..."
                            class="adm-input">{{ old('contact_address', $settingValue('contact_address')) }}</textarea>
                        @error('contact_address')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="site_logo_url" class="adm-label">Logo Situs</label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                            <div class="flex h-24 w-full shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50 dark:border-stone-700 dark:bg-white/[0.03] sm:w-40">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Pratinjau logo" class="h-full w-full object-contain p-2">
                                </template>
                                <template x-if="!photoPreview">
                                    <span class="flex flex-col items-center gap-1 text-stone-400">
                                        <x-admin.icon name="image" class="h-6 w-6" />
                                        <span class="text-[11px]">Belum ada logo</span>
                                    </span>
                                </template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <input type="file" name="site_logo_url" id="site_logo_url" accept="image/*"
                                    class="block w-full cursor-pointer rounded-xl border border-stone-300 bg-white text-sm text-stone-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-stone-100 file:px-4 file:py-2.5 file:text-[13px] file:font-semibold file:text-stone-700 hover:file:bg-stone-200 dark:border-stone-700 dark:bg-stone-950/40 dark:text-stone-300 dark:file:bg-white/10 dark:file:text-stone-200 dark:hover:file:bg-white/15"
                                    x-ref="logoInput"
                                    @change="
                                        const file = $refs.logoInput.files[0];
                                        if (file) {
                                            const reader = new FileReader();
                                            reader.onload = e => photoPreview = e.target.result;
                                            reader.readAsDataURL(file);
                                        } else {
                                            photoPreview = {{ \Illuminate\Support\Js::from($logoUrl) }};
                                        }
                                    ">
                                <p class="adm-help">Format gambar, disarankan PNG transparan atau SVG. Pratinjau muncul di samping.</p>
                                @error('site_logo_url')
                                    <p class="adm-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ===== Kontak & Sosial ===== --}}
            <section class="adm-card p-4 sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sumba-gold/10 text-sumba-gold dark:text-amber-400">
                        <x-admin.icon name="mail" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="adm-section-title">Kontak &amp; Sosial Media</h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Informasi kontak dan tautan akun resmi.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="contact_email" class="adm-label">Email Kontak</label>
                        <input type="email" name="contact_email" id="contact_email"
                            value="{{ old('contact_email', $settingValue('contact_email')) }}"
                            placeholder="redaksi@siletsumba.com" class="adm-input" autocomplete="off">
                        @error('contact_email')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="contact_phone" class="adm-label">Nomor Telepon</label>
                        <input type="text" name="contact_phone" id="contact_phone"
                            value="{{ old('contact_phone', $settingValue('contact_phone')) }}"
                            placeholder="08xxxxxxxxxx" class="adm-input" autocomplete="off">
                        @error('contact_phone')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="social_facebook_url" class="adm-label">Facebook URL</label>
                        <input type="url" name="social_facebook_url" id="social_facebook_url"
                            value="{{ old('social_facebook_url', $settingValue('social_facebook_url')) }}"
                            placeholder="https://facebook.com/..." class="adm-input" autocomplete="off">
                        @error('social_facebook_url')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="social_twitter_url" class="adm-label">Twitter (X) URL</label>
                        <input type="url" name="social_twitter_url" id="social_twitter_url"
                            value="{{ old('social_twitter_url', $settingValue('social_twitter_url')) }}"
                            placeholder="https://x.com/..." class="adm-input" autocomplete="off">
                        @error('social_twitter_url')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="social_instagram_url" class="adm-label">Instagram URL</label>
                        <input type="url" name="social_instagram_url" id="social_instagram_url"
                            value="{{ old('social_instagram_url', $settingValue('social_instagram_url')) }}"
                            placeholder="https://instagram.com/..." class="adm-input" autocomplete="off">
                        @error('social_instagram_url')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('admin.dashboard') }}" class="adm-btn adm-btn-secondary">Batal</a>
                <button type="submit" class="adm-btn adm-btn-primary sm:min-w-[180px]">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Pengaturan
                </button>
            </div>
        </div>
    </form>
</x-admin-layout>
