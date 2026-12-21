@props([
    'title' => null,
    'hideBottomNav' => false,
])

@php
    $siteName = $settings['site_name']->value ?? 'Silet Sumba';
    $siteTagline = $settings['site_description']->value ?? 'Berita & Inspirasi dari Sumba';
    $logoUrl = '';
    if (isset($settings['site_logo_url'])) {
        try {
            $logoUrl = $settings['site_logo_url']->getFirstMediaUrl('site_logo_url');
        } catch (\Throwable $e) {
            $logoUrl = '';
        }
    }
    $authUser = Auth::user();
    $initials = collect(preg_split('/\s+/', trim((string) ($authUser->name ?? 'A'))))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $avatarUrl = '';
    if ($authUser && $authUser->hasMedia('profile_photos')) {
        try {
            $avatarUrl = $authUser->getFirstMediaUrl('profile_photos', 'small');
        } catch (\Throwable $e) {
            $avatarUrl = '';
        }
    }
    $pendingNav = $pendingComments ?? 0;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="adm-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#f6f4f0">

    <title>{{ $title ? $title . ' · ' : '' }}{{ $siteName }} — Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|source-serif-4:600,700,900&display=swap" rel="stylesheet" />

    <script>
        (function () {
            const stored = localStorage.getItem('color-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @livewireStyles
</head>

<body class="adm-body min-h-screen bg-[#f6f4f0] font-sans text-stone-900 antialiased selection:bg-silet-red/15 selection:text-silet-red dark:bg-[#0e0c0b] dark:text-stone-100"
    x-data="{ sidebarOpen: false }"
    x-effect="document.body.style.overflow = sidebarOpen ? 'hidden' : ''"
    @keydown.escape.window="sidebarOpen = false">

    <a href="#admin-main"
        class="sr-only z-[100] rounded-lg bg-silet-red px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:left-3 focus:top-3">
        Lewati ke konten
    </a>

    <div class="min-h-screen lg:flex">

        {{-- ===== Desktop Sidebar ===== --}}
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-white/[0.06] bg-[#15110f] text-stone-200 lg:flex">
            <div class="flex min-h-[64px] items-center gap-3 border-b border-white/[0.06] px-5 py-4">
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-9 w-9 rounded-lg object-cover ring-1 ring-white/10">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-silet-red font-display text-lg font-black text-white">S</span>
                    @endif
                    <span class="min-w-0">
                        <span class="block truncate font-display text-[17px] font-bold leading-tight text-white">{{ $siteName }}</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-stone-500">Editorial Desk</span>
                    </span>
                </a>
            </div>

            @include('admin.partials.nav')

            <div class="border-t border-white/[0.06] p-3">
                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                    class="adm-nav-link text-stone-400">
                    <x-admin.icon name="external" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Lihat situs publik</span>
                </a>
                <div class="mt-2 flex items-center gap-3 rounded-xl bg-white/[0.04] p-2.5">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $authUser->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-xs font-bold text-white">{{ $initials }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-semibold leading-tight text-white">{{ $authUser->name }}</p>
                        <p class="truncate text-[11px] leading-tight text-stone-500">{{ $authUser->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="adm-icon-btn !h-9 !w-9 !text-stone-400 hover:!bg-white/10 hover:!text-white" title="Keluar" aria-label="Keluar">
                            <x-admin.icon name="logout" class="h-[18px] w-[18px]" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ===== Mobile Drawer ===== --}}
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu admin">
            <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="sidebarOpen = false"></div>

            <aside x-show="sidebarOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="fixed inset-y-0 left-0 flex w-[86%] max-w-[320px] flex-col bg-[#15110f] text-stone-200 shadow-2xl">

                <div class="flex min-h-[64px] items-center justify-between gap-3 border-b border-white/[0.06] px-4 py-4">
                    <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-9 w-9 rounded-lg object-cover ring-1 ring-white/10">
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-silet-red font-display text-lg font-black text-white">S</span>
                        @endif
                        <span class="min-w-0">
                            <span class="block truncate font-display text-[17px] font-bold leading-tight text-white">{{ $siteName }}</span>
                            <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-stone-500">Editorial Desk</span>
                        </span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="adm-icon-btn !text-stone-400 hover:!bg-white/10 hover:!text-white" aria-label="Tutup menu">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                @include('admin.partials.nav')

                <div class="border-t border-white/[0.06] p-3">
                    <div class="flex items-center gap-3 rounded-xl bg-white/[0.04] p-3">
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $authUser->name }}" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-sm font-bold text-white">{{ $initials }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold leading-tight text-white">{{ $authUser->name }}</p>
                            <p class="truncate text-xs leading-tight text-stone-500">{{ $authUser->email }}</p>
                        </div>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        <a href="{{ route('profile.edit') }}" class="adm-btn adm-btn-sm border border-white/10 bg-white/[0.04] text-stone-200 hover:bg-white/10">
                            <x-admin.icon name="user" class="h-4 w-4" /> Profil
                        </a>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm border border-white/10 bg-white/[0.04] text-stone-200 hover:bg-white/10">
                            <x-admin.icon name="external" class="h-4 w-4" /> Situs
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="contents">
                            @csrf
                            <button type="submit" class="adm-btn adm-btn-sm border border-red-400/20 bg-red-500/10 text-red-300 hover:bg-red-500/20">
                                <x-admin.icon name="logout" class="h-4 w-4" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ===== Main column ===== --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">

            {{-- Topbar --}}
            <header class="sticky top-0 z-30 border-b border-stone-200/70 bg-[#f6f4f0]/85 backdrop-blur-md dark:border-stone-800/80 dark:bg-[#0e0c0b]/85">
                <div class="flex h-14 items-center gap-2 px-3 sm:px-5 lg:h-16 lg:px-8">
                    <button type="button" @click="sidebarOpen = true"
                        class="adm-icon-btn -ms-1 lg:hidden" aria-label="Buka menu">
                        <x-admin.icon name="menu" class="h-[22px] w-[22px]" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 lg:hidden">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-7 w-7 rounded-md object-cover">
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-silet-red font-display text-sm font-black text-white">S</span>
                            @endif
                            <span class="truncate font-display text-[15px] font-bold text-stone-900 dark:text-white">{{ $title ?: $siteName }}</span>
                        </a>
                        <div class="hidden min-w-0 items-center gap-2 text-sm lg:flex">
                            <span class="text-stone-400">Admin</span>
                            <x-admin.icon name="chevron-right" class="h-3.5 w-3.5 text-stone-300 dark:text-stone-600" />
                            <span class="truncate font-semibold text-stone-800 dark:text-stone-100">{{ $title ?: 'Dashboard' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 sm:gap-2">
                        <a href="{{ route('admin.articles.create') }}"
                            class="adm-btn adm-btn-sm adm-btn-primary hidden sm:inline-flex lg:hidden">
                            <x-admin.icon name="plus" class="h-4 w-4" /> Tulis
                        </a>

                        <button type="button" onclick="window.toggleAdminTheme && window.toggleAdminTheme()"
                            class="adm-icon-btn" aria-label="Ganti mode terang/gelap" title="Ganti tema">
                            <x-admin.icon name="sun" class="h-5 w-5 hidden dark:block" />
                            <x-admin.icon name="moon" class="h-5 w-5 dark:hidden" />
                        </button>

                        {{-- User menu (desktop) --}}
                        <div class="relative hidden lg:block" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 transition hover:bg-stone-200/60 dark:hover:bg-white/[0.06]" :aria-expanded="open">
                                @if ($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $authUser->name }}" class="h-8 w-8 rounded-full object-cover">
                                @else
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-[11px] font-bold text-white">{{ $initials }}</span>
                                @endif
                                <span class="hidden max-w-[140px] truncate text-sm font-semibold text-stone-700 dark:text-stone-200 xl:block">{{ $authUser->name }}</span>
                                <x-admin.icon name="chevron-down" class="h-4 w-4 text-stone-400" />
                            </button>

                            <div x-show="open" x-cloak x-transition.origin.top.right
                                class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 shadow-xl dark:border-stone-700 dark:bg-[#1a1614]">
                                <div class="border-b border-stone-100 px-3 py-2.5 dark:border-stone-800">
                                    <p class="truncate text-sm font-semibold text-stone-900 dark:text-white">{{ $authUser->name }}</p>
                                    <p class="truncate text-xs text-stone-500">{{ $authUser->email }}</p>
                                </div>
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 dark:text-stone-200 dark:hover:bg-white/[0.06]">
                                    <x-admin.icon name="user" class="h-4 w-4" /> Profil Saya
                                </a>
                                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 dark:text-stone-200 dark:hover:bg-white/[0.06]">
                                    <x-admin.icon name="external" class="h-4 w-4" /> Lihat Situs
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                                        <x-admin.icon name="logout" class="h-4 w-4" /> Keluar
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Avatar (mobile) opens drawer --}}
                        <button type="button" @click="sidebarOpen = true" class="lg:hidden" aria-label="Buka menu akun">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $authUser->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-white dark:ring-stone-800">
                            @else
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-[11px] font-bold text-white ring-2 ring-white dark:ring-stone-800">{{ $initials }}</span>
                            @endif
                        </button>
                    </div>
                </div>
            </header>

            {{-- Main content --}}
            <main id="admin-main" class="flex-1 px-3 pb-28 pt-4 sm:px-5 sm:pt-6 lg:px-8 lg:pb-10 lg:pt-8 {{ $hideBottomNav ? 'pb-28' : '' }}">
                <div class="mx-auto w-full min-w-0 max-w-6xl">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- ===== Mobile Bottom Navigation ===== --}}
    @unless ($hideBottomNav)
        <nav class="adm-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-stone-200/80 bg-white/95 shadow-[0_-8px_30px_-18px_rgba(28,25,23,0.35)] backdrop-blur-md dark:border-stone-800 dark:bg-[#141110]/95 lg:hidden"
            aria-label="Navigasi utama">
            <div class="mx-auto flex h-16 max-w-md items-stretch px-1.5">
                @php
                    $bottomBase = 'relative flex min-w-0 flex-1 flex-col items-center justify-center gap-0.5 rounded-xl px-1 text-[10px] font-semibold transition';
                    $bottomIdle = 'text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white';
                    $bottomActive = 'text-silet-red dark:text-red-400';
                @endphp

                <a href="{{ route('admin.dashboard') }}"
                    class="{{ $bottomBase }} {{ request()->routeIs('admin.dashboard') ? $bottomActive : $bottomIdle }}"
                    @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <x-admin.icon name="home" class="h-[22px] w-[22px]" />
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.articles.index') }}"
                    class="{{ $bottomBase }} {{ request()->routeIs('admin.articles.index') || request()->routeIs('admin.articles.edit') ? $bottomActive : $bottomIdle }}"
                    @if (request()->routeIs('admin.articles.index') || request()->routeIs('admin.articles.edit')) aria-current="page" @endif>
                    <x-admin.icon name="newspaper" class="h-[22px] w-[22px]" />
                    <span>Berita</span>
                </a>

                <div class="relative flex flex-1 items-center justify-center">
                    <a href="{{ route('admin.articles.create') }}"
                        class="-mt-7 flex h-14 w-14 flex-col items-center justify-center rounded-2xl bg-silet-red text-white shadow-lg shadow-silet-red/30 ring-4 ring-[#f6f4f0] transition active:scale-95 dark:ring-[#0e0c0b]"
                        aria-label="Tulis berita baru">
                        <x-admin.icon name="plus" class="h-6 w-6" />
                        <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wide">Tulis</span>
                    </a>
                </div>

                @role('admin|editor|super-admin')
                    <a href="{{ route('admin.comments.index') }}"
                        class="{{ $bottomBase }} {{ request()->routeIs('admin.comments.*') ? $bottomActive : $bottomIdle }}"
                        @if (request()->routeIs('admin.comments.*')) aria-current="page" @endif>
                        <span class="relative">
                            <x-admin.icon name="chat" class="h-[22px] w-[22px]" />
                            @if ($pendingNav > 0)
                                <span class="absolute -right-2.5 -top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-silet-red px-1 text-[9px] font-bold text-white">
                                    {{ $pendingNav > 99 ? '99+' : $pendingNav }}
                                </span>
                            @endif
                        </span>
                        <span>Komentar</span>
                    </a>
                @endrole

                <button type="button" @click="sidebarOpen = true"
                    class="{{ $bottomBase }} {{ $bottomIdle }}">
                    <x-admin.icon name="grid" class="h-[22px] w-[22px]" />
                    <span>Menu</span>
                </button>
            </div>
        </nav>
    @endunless

    {{-- ===== Flash Notifications ===== --}}
    @if (session('success') || session('error'))
        <div class="pointer-events-none fixed inset-x-3 bottom-20 z-[70] flex flex-col items-center gap-2 sm:inset-x-auto sm:bottom-5 sm:right-5 sm:items-end lg:bottom-5 {{ $hideBottomNav ? '!bottom-24 lg:!bottom-5' : '' }}"
            x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            @if (session('success'))
                <div class="adm-toast pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-3.5 shadow-xl dark:border-emerald-500/20 dark:bg-[#1a1614]" role="status">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <x-admin.icon name="check-circle" class="h-[18px] w-[18px]" />
                    </span>
                    <p class="min-w-0 flex-1 self-center text-sm font-medium text-stone-800 dark:text-stone-100">{{ session('success') }}</p>
                    <button type="button" @click="show = false" class="adm-icon-btn !h-8 !w-8" aria-label="Tutup notifikasi">
                        <x-admin.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif
            @if (session('error'))
                <div class="adm-toast pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border border-red-200 bg-white p-3.5 shadow-xl dark:border-red-500/20 dark:bg-[#1a1614]" role="alert">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-300">
                        <x-admin.icon name="alert" class="h-[18px] w-[18px]" />
                    </span>
                    <p class="min-w-0 flex-1 self-center text-sm font-medium text-stone-800 dark:text-stone-100">{{ session('error') }}</p>
                    <button type="button" @click="show = false" class="adm-icon-btn !h-8 !w-8" aria-label="Tutup notifikasi">
                        <x-admin.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif
        </div>
    @endif

    @stack('scripts')
    @livewireScripts

    <script>
        window.toggleAdminTheme = function () {
            const root = document.documentElement;
            const isDark = root.classList.toggle('dark');
            localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
            document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
                meta.setAttribute('content', isDark ? '#0e0c0b' : '#f6f4f0');
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark');
            document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
                meta.setAttribute('content', isDark ? '#0e0c0b' : '#f6f4f0');
            });
        });
    </script>
</body>
</html>
