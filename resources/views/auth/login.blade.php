<x-auth-layout title="Masuk ke Portal">
    @if (session('status'))
        <div role="status"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
            <svg class="mt-0.5 h-4 w-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div class="mb-7">
        <span class="inline-flex items-center gap-2 rounded-full bg-silet-red/[0.08] px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-silet-red dark:bg-silet-red/15 dark:text-red-400">
            <span class="h-1.5 w-1.5 rounded-full bg-silet-red" aria-hidden="true"></span>
            Portal Redaksi
        </span>
        <h2 class="mt-4 font-serif text-[2rem] font-bold leading-[1.15] tracking-tight text-stone-900 dark:text-white">
            Selamat datang kembali
        </h2>
        <p class="mt-2.5 text-sm leading-relaxed text-stone-600 dark:text-stone-400">
            Masuk dengan akun redaksi Anda untuk mengelola berita, komentar, dan konten portal.
        </p>
    </div>

    <form method="POST" action="{{ route('login') }}" x-data="{ show: false, submitting: false }"
        @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;">
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-semibold tracking-wide text-stone-700 dark:text-stone-300">
                Email
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400 dark:text-stone-500" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    autocomplete="username" inputmode="email" placeholder="nama@siletsumba.com"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    @class([
                        'block w-full rounded-xl border bg-stone-50/70 py-3.5 pl-11 pr-4 text-[15px] text-stone-900 placeholder:text-stone-400 shadow-sm transition focus:bg-white focus:outline-none focus:ring-4 dark:bg-stone-950/40 dark:text-white dark:placeholder:text-stone-500 dark:focus:bg-stone-950/70',
                        'border-red-400 focus:border-red-500 focus:ring-red-500/10 dark:border-red-500/70' => $errors->has('email'),
                        'border-stone-300 focus:border-silet-red focus:ring-silet-red/10 dark:border-stone-700' => ! $errors->has('email'),
                    ])>
            </div>
            @error('email')
                <ul id="email-error" class="mt-1.5 space-y-1 text-xs font-medium text-red-600 dark:text-red-400">
                    @foreach ($errors->get('email') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @enderror
        </div>

        {{-- Password --}}
        <div class="mt-5">
            <label for="password" class="mb-1.5 block text-[13px] font-semibold tracking-wide text-stone-700 dark:text-stone-300">
                Kata sandi
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400 dark:text-stone-500" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </span>
                <input id="password" name="password" :type="show ? 'text' : 'password'" required
                    autocomplete="current-password" placeholder="Masukkan kata sandi"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    @class([
                        'block w-full rounded-xl border bg-stone-50/70 py-3.5 pl-11 pr-12 text-[15px] text-stone-900 placeholder:text-stone-400 shadow-sm transition focus:bg-white focus:outline-none focus:ring-4 dark:bg-stone-950/40 dark:text-white dark:placeholder:text-stone-500 dark:focus:bg-stone-950/70',
                        'border-red-400 focus:border-red-500 focus:ring-red-500/10 dark:border-red-500/70' => $errors->has('password'),
                        'border-stone-300 focus:border-silet-red focus:ring-silet-red/10 dark:border-stone-700' => ! $errors->has('password'),
                    ])>

                <button type="button" @click="show = !show" :aria-pressed="show.toString()"
                    :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    aria-label="Tampilkan kata sandi" title="Tampilkan / sembunyikan kata sandi"
                    class="absolute inset-y-1.5 right-1.5 flex w-10 items-center justify-center rounded-lg text-stone-400 transition hover:bg-stone-100 hover:text-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:text-stone-500 dark:hover:bg-white/10 dark:hover:text-stone-200">
                    <template x-if="!show">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </template>
                    <template x-if="show">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </template>
                </button>
            </div>
            @error('password')
                <ul id="password-error" class="mt-1.5 space-y-1 text-xs font-medium text-red-600 dark:text-red-400">
                    @foreach ($errors->get('password') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @enderror
        </div>

        {{-- Ingat saya & lupa sandi --}}
        <div class="mt-5 flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-stone-600 dark:text-stone-400">
                <input id="remember_me" type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-stone-300 text-silet-red shadow-sm focus:ring-silet-red/30 dark:border-stone-600 dark:bg-stone-900 dark:focus:ring-offset-stone-900">
                <span>Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}"
                    class="whitespace-nowrap rounded-md text-sm font-medium text-stone-600 underline decoration-stone-300 underline-offset-4 transition hover:text-silet-red hover:decoration-silet-red focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:text-stone-400 dark:decoration-stone-600 dark:hover:text-red-400">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <button type="submit" x-bind:disabled="submitting"
            class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-silet-red px-4 py-3.5 text-sm font-bold tracking-wide text-white shadow-[0_16px_36px_-16px_rgba(228,30,45,0.85)] transition hover:bg-[#c81927] focus:outline-none focus-visible:ring-4 focus-visible:ring-silet-red/25 active:scale-[0.99] disabled:cursor-wait disabled:opacity-75">
            <span x-text="submitting ? 'Memeriksa akun…' : 'Masuk ke Portal'">Masuk ke Portal</span>
            <svg x-show="!submitting" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
            </svg>
            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
            </svg>
        </button>
    </form>

    <div class="mt-6 flex items-center gap-2 rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-3 text-xs leading-relaxed text-stone-500 dark:border-white/[0.07] dark:bg-white/[0.03] dark:text-stone-400">
        <svg class="h-4 w-4 flex-shrink-0 text-stone-400 dark:text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
        </svg>
        <span>Akses terbatas untuk tim redaksi. Hubungi admin jika Anda belum memiliki akun.</span>
    </div>
</x-auth-layout>
