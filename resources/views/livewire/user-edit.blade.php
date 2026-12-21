<div class="mx-auto max-w-4xl">
    <form wire:submit="submit" class="space-y-4 sm:space-y-5">
        {{-- ===== Data Akun ===== --}}
        <section class="adm-card p-4 sm:p-6">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-400">
                    <x-admin.icon name="user" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="adm-section-title">Akun Pengguna</h2>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Perbarui nama, email, password, dan role.</p>
                </div>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="adm-label">Nama Lengkap <span class="text-silet-red">*</span></label>
                        <input wire:model.live="name" id="name" type="text" class="adm-input" autocomplete="off">
                        @error('name')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="adm-label">Email <span class="text-silet-red">*</span></label>
                        <input wire:model.live="email" id="email" type="email" class="adm-input" autocomplete="off">
                        @error('email')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="adm-label">Password Baru</label>
                        <div class="relative">
                            <input wire:model="password" id="password" type="{{ $type }}" autocomplete="new-password"
                                placeholder="Kosongkan jika tidak diubah" class="adm-input pr-12">
                            <button type="button" wire:click="togglePassword"
                                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-stone-400 hover:text-stone-700 dark:hover:text-stone-200"
                                aria-label="Tampilkan atau sembunyikan password">
                                <x-admin.icon name="eye" class="h-[18px] w-[18px]" />
                            </button>
                        </div>
                        <p class="adm-help">Minimal 8 karakter. Biarkan kosong untuk mempertahankan password lama.</p>
                        @error('password')
                            <p class="adm-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="adm-label">Konfirmasi Password</label>
                        <input wire:model="password_confirmation" id="password_confirmation" type="{{ $type }}"
                            autocomplete="new-password" placeholder="Ulangi password baru" class="adm-input">
                    </div>
                </div>

                <div>
                    <label for="role" class="adm-label">Peran <span class="text-silet-red">*</span></label>
                    <select wire:model.defer="role" id="role" class="adm-input">
                        @foreach ($roles as $r)
                            <option value="{{ $r->name }}">{{ ucfirst($r->name) }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- ===== Profil Publik ===== --}}
        <section class="adm-card p-4 sm:p-6">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sumba-gold/10 text-sumba-gold dark:text-amber-400">
                    <x-admin.icon name="id-card" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="adm-section-title">Profil Publik</h2>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Foto, bio, dan tautan sosial pengguna.</p>
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="profile_photo_path" class="adm-label">Foto Profil</label>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        @if ($profile_photo_path)
                            <img src="{{ $profile_photo_path->temporaryUrl() }}" alt="Pratinjau foto"
                                class="h-20 w-20 shrink-0 rounded-full border border-stone-200 object-cover shadow-sm dark:border-stone-700">
                        @elseif ($user->profile_photo_path)
                            <img src="{{ Storage::url($user->profile_photo_path) }}" alt="Foto profil saat ini"
                                class="h-20 w-20 shrink-0 rounded-full border border-stone-200 object-cover shadow-sm dark:border-stone-700">
                        @else
                            <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-400 dark:bg-white/5">
                                <x-admin.icon name="user" class="h-8 w-8" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <input wire:model.live="profile_photo_path" id="profile_photo_path" type="file" accept="image/*"
                                class="block w-full cursor-pointer rounded-xl border border-stone-300 bg-white text-sm text-stone-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-stone-100 file:px-4 file:py-2.5 file:text-[13px] file:font-semibold file:text-stone-700 hover:file:bg-stone-200 dark:border-stone-700 dark:bg-stone-950/40 dark:text-stone-300 dark:file:bg-white/10 dark:file:text-stone-200 dark:hover:file:bg-white/15">
                            <p class="adm-help">Format gambar, maksimal 2 MB.</p>
                            @error('profile_photo_path')
                                <p class="adm-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div x-data="{ isUploading: false, progress: 0 }" x-on:livewire-upload-start="isUploading = true"
                        x-on:livewire-upload-finish="isUploading = false" x-on:livewire-upload-error="isUploading = false"
                        x-on:livewire-upload-progress="progress = $event.detail.progress">
                        <div x-show="isUploading" x-cloak class="mt-3">
                            <p class="mb-1.5 text-xs text-stone-500 dark:text-stone-400">Mengunggah foto... <span x-text="progress + '%'"></span></p>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-stone-200 dark:bg-white/10">
                                <div class="h-full rounded-full bg-silet-red transition-all duration-300" :style="`width: ${progress}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="bio" class="adm-label">Bio</label>
                    <textarea wire:model.live="bio" id="bio" rows="3"
                        placeholder="Tulis deskripsi singkat pengguna..." class="adm-input"></textarea>
                    @error('bio')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="adm-label">Social Media</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <input wire:model.live="social_links.fb" type="url" placeholder="Facebook URL"
                            class="adm-input" aria-label="Facebook URL">
                        <input wire:model.live="social_links.ig" type="url" placeholder="Instagram URL"
                            class="adm-input" aria-label="Instagram URL">
                        <input wire:model.live="social_links.twitter" type="url" placeholder="Twitter URL"
                            class="adm-input" aria-label="Twitter URL">
                    </div>
                    @error('social_links.*')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('admin.users.index') }}" class="adm-btn adm-btn-secondary">
                <x-admin.icon name="arrow-left" class="h-4 w-4" /> Batal
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                class="adm-btn adm-btn-primary sm:min-w-[180px] disabled:opacity-60">
                <span wire:loading.remove wire:target="submit" class="inline-flex items-center gap-2">
                    <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Perbarui Pengguna
                </span>
                <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                    <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    Memproses...
                </span>
            </button>
        </div>
    </form>
</div>
