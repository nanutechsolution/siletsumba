@props(['title' => null])

@php
    $siteName = $settings['site_name']?->value ?? 'Silet Sumba';
    $siteTagline = $settings['site_description']?->value ?? 'Berita & Inspirasi dari Sumba';
    $logoUrl = $siteLogoUrl ?? asset('images/logo-fallback.png');
    $faviconUrl = $siteFaviconUrl ?? asset('favicon.ico');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#15110f">

    <title>{{ $title ? $title . ' — ' : '' }}{{ $siteName }}</title>

    <link rel="icon" href="{{ $faviconUrl }}">

    {{-- Mode gelap diterapkan sebelum render agar tidak berkedip --}}
    <script>
        (() => {
            const stored = localStorage.getItem('color-theme') || localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', stored === 'dark' || (!stored && prefersDark));
        })();
    </script>

    {{-- Font: Inter (isi) + Source Serif 4 (judul) --}}
    @php
        $fontUrl = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap';
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="{{ $fontUrl }}">
    <link rel="stylesheet" href="{{ $fontUrl }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $fontUrl }}"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#f6f4f0] font-sans text-stone-900 antialiased selection:bg-silet-red/15 selection:text-silet-red dark:bg-[#0e0c0b] dark:text-stone-100">
    <a href="#auth-content"
        class="sr-only z-[100] rounded-lg bg-silet-red px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:left-3 focus:top-3">
        Lewati ke formulir
    </a>

    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">

        {{-- Panel editorial (desktop) --}}
        <aside class="relative hidden overflow-hidden bg-[#15110f] text-stone-200 lg:flex lg:min-h-screen lg:flex-col lg:justify-between">
            <div class="tenun-strip absolute inset-x-0 top-0" aria-hidden="true"></div>

            {{-- Aksen dekoratif --}}
            <div class="pointer-events-none absolute -right-28 top-20 h-80 w-80 rounded-full bg-silet-red/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-sumba-gold/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(255,255,255,0.055),transparent_42%)]" aria-hidden="true"></div>

            <div class="relative px-10 pb-4 pt-14 xl:px-16">
                <a href="{{ url('/') }}" class="inline-flex max-w-md items-center gap-3.5 rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40">
                    <img src="{{ $logoUrl }}" alt="Logo {{ $siteName }}"
                        class="h-12 w-12 flex-shrink-0 rounded-xl object-cover ring-1 ring-white/15">
                    <span class="min-w-0">
                        <span class="block truncate font-serif text-[1.7rem] font-bold leading-none text-white">{{ $siteName }}</span>
                        <span class="mt-1.5 block truncate text-[10px] font-semibold uppercase tracking-[0.22em] text-stone-400">
                            {{ $siteTagline }}
                        </span>
                    </span>
                </a>
            </div>

            <div class="relative px-10 py-10 xl:px-16">
                <p class="inline-flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-[0.24em] text-silet-red">
                    <span class="h-px w-6 bg-silet-red" aria-hidden="true"></span>
                    Ruang Kerja Redaksi
                </p>

                <h1 class="mt-6 max-w-xl font-serif text-4xl font-bold leading-[1.12] tracking-tight text-white xl:text-[2.85rem]">
                    Berita yang berdampak, lahir dari ruang redaksi yang tertata.
                </h1>

                <p class="mt-6 max-w-md text-sm leading-relaxed text-stone-400">
                    Satu pintu untuk menulis, menerbitkan, dan menjaga kualitas informasi bagi pembaca Sumba.
                </p>

                <ul class="mt-9 max-w-md space-y-3.5">
                    @foreach ([
                        ['Tulis, jadwalkan, dan terbitkan berita dengan alur editorial yang rapi.'],
                        ['Pantau performa artikel dan moderasi komentar pembaca.'],
                        ['Percepat liputan dengan AI Newsroom untuk riset, tulis, dan SEO.'],
                    ] as $feature)
                        <li class="flex items-start gap-3 text-sm leading-relaxed text-stone-300">
                            <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-silet-red/15 text-silet-red">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5" />
                                </svg>
                            </span>
                            <span>{{ $feature[0] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative border-t border-white/[0.07] px-10 py-6 xl:px-16">
                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-stone-500">
                    <span>© {{ date('Y') }} {{ $siteName }}. Hak cipta dilindungi.</span>
                    <a href="{{ url('/') }}"
                        class="inline-flex items-center gap-1.5 rounded-full text-stone-400 transition hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Kunjungi situs
                    </a>
                </div>
            </div>
        </aside>

        {{-- Panel formulir --}}
        <main id="auth-content" class="relative flex min-h-screen flex-col">
            {{-- Header mobile --}}
            <header class="flex items-center justify-between gap-3 px-5 pt-5 sm:px-8 lg:hidden">
                <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/40">
                    <img src="{{ $logoUrl }}" alt="Logo {{ $siteName }}" class="h-9 w-9 flex-shrink-0 rounded-lg object-cover ring-1 ring-stone-900/10 dark:ring-white/15">
                    <span class="min-w-0">
                        <span class="block truncate font-serif text-xl font-bold leading-none text-silet-red dark:text-white">{{ $siteName }}</span>
                        <span class="mt-1 block truncate text-[9px] font-semibold uppercase tracking-[0.18em] text-stone-500 dark:text-stone-400">Portal Redaksi</span>
                    </span>
                </a>

                <div class="flex flex-shrink-0 items-center gap-2">
                    <button type="button" onclick="toggleAuthTheme()" aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-stone-300 bg-white/70 text-stone-600 transition hover:border-stone-400 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:border-stone-700 dark:bg-white/5 dark:text-stone-300 dark:hover:text-white">
                        <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4m11.4-11.4 1.4-1.4" />
                        </svg>
                        <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
                        </svg>
                    </button>
                    <a href="{{ url('/') }}" aria-label="Kembali ke situs"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-stone-300 bg-white/70 text-stone-600 transition hover:border-stone-400 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:border-stone-700 dark:bg-white/5 dark:text-stone-300 dark:hover:text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 10.5 9-7.5 9 7.5M5.25 9.75V20a1 1 0 0 0 1 1h3.5v-5.5h4.5V21h3.5a1 1 0 0 0 1-1V9.75M9.75 21v-5.5h4.5V21" />
                        </svg>
                    </a>
                </div>
            </header>

            {{-- Aksi desktop --}}
            <div class="hidden items-center justify-end gap-2.5 px-10 pt-6 lg:flex xl:px-14">
                <button type="button" onclick="toggleAuthTheme()" aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-stone-300 bg-white/70 text-stone-600 transition hover:border-stone-400 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:border-stone-700 dark:bg-white/5 dark:text-stone-300 dark:hover:text-white">
                    <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4m11.4-11.4 1.4-1.4" />
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
                    </svg>
                </button>
                <a href="{{ url('/') }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-full border border-stone-300 bg-white/70 px-3.5 text-xs font-semibold text-stone-600 transition hover:border-stone-400 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-silet-red/30 dark:border-stone-700 dark:bg-white/5 dark:text-stone-300 dark:hover:text-white">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali ke situs
                </a>
            </div>

            <div class="flex flex-1 items-center justify-center px-4 py-7 sm:px-8 sm:py-10 lg:px-10">
                <div class="w-full max-w-[440px]">
                    <div class="rounded-[28px] border border-stone-200/80 bg-white p-6 shadow-[0_28px_80px_-38px_rgba(28,25,23,0.45)] dark:border-white/10 dark:bg-[#171311] sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-5 text-center text-xs leading-relaxed text-stone-500 dark:text-stone-500">
                        Dilindungi untuk tim redaksi {{ $siteName }}.
                    </p>
                </div>
            </div>

            <footer class="px-5 pb-6 text-center text-[11px] text-stone-500 dark:text-stone-600 lg:hidden">
                © {{ date('Y') }} {{ $siteName }}
            </footer>
        </main>
    </div>

    <script>
        function toggleAuthTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            } catch (e) {
                // Abaikan jika penyimpanan diblokir.
            }
        }
    </script>
</body>

</html>
