@php
    $pending = $pendingComments ?? 0;
    $link = fn (bool $active) => 'adm-nav-link' . ($active ? ' adm-nav-link-active' : '');
@endphp

<nav class="flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 py-5" aria-label="Navigasi admin">
    <div>
        <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-stone-500">Utama</p>
        <div class="space-y-1">
            <a href="{{ route('admin.dashboard') }}"
                class="{{ $link(request()->routeIs('admin.dashboard')) }}"
                @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                <x-admin.icon name="home" class="h-[18px] w-[18px] shrink-0" />
                <span class="truncate">Dashboard</span>
            </a>
            <a href="{{ route('admin.articles.index') }}"
                class="{{ $link(request()->routeIs('admin.articles.*')) }}"
                @if (request()->routeIs('admin.articles.*')) aria-current="page" @endif>
                <x-admin.icon name="newspaper" class="h-[18px] w-[18px] shrink-0" />
                <span class="truncate">Berita</span>
            </a>
        </div>
    </div>

    @role('admin|editor|super-admin')
        <div>
            <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-stone-500">Interaksi</p>
            <div class="space-y-1">
                <a href="{{ route('admin.comments.index') }}"
                    class="{{ $link(request()->routeIs('admin.comments.*')) }}"
                    @if (request()->routeIs('admin.comments.*')) aria-current="page" @endif>
                    <x-admin.icon name="chat" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Komentar</span>
                    @if ($pending > 0)
                        <span class="ms-auto min-w-[22px] rounded-full bg-silet-red px-1.5 py-0.5 text-center text-[10px] font-bold leading-none text-white">
                            {{ $pending > 99 ? '99+' : $pending }}
                        </span>
                    @endif
                </a>
            </div>
        </div>

        <div>
            <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-stone-500">Konten</p>
            <div class="space-y-1">
                @role('admin|super-admin')
                    <a href="{{ route('admin.categories.index') }}"
                        class="{{ $link(request()->routeIs('admin.categories.*')) }}"
                        @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                        <x-admin.icon name="folder" class="h-[18px] w-[18px] shrink-0" />
                        <span class="truncate">Kategori</span>
                    </a>
                    <a href="{{ route('admin.tags.index') }}"
                        class="{{ $link(request()->routeIs('admin.tags.*')) }}"
                        @if (request()->routeIs('admin.tags.*')) aria-current="page" @endif>
                        <x-admin.icon name="tag" class="h-[18px] w-[18px] shrink-0" />
                        <span class="truncate">Tag</span>
                    </a>
                @endrole
                <a href="{{ route('admin.pages.index') }}"
                    class="{{ $link(request()->routeIs('admin.pages.*')) }}"
                    @if (request()->routeIs('admin.pages.*')) aria-current="page" @endif>
                    <x-admin.icon name="page" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Halaman Statis</span>
                </a>
                <a href="{{ route('admin.prompts.index') }}"
                    class="{{ $link(request()->routeIs('admin.prompts.*')) }}"
                    @if (request()->routeIs('admin.prompts.*')) aria-current="page" @endif>
                    <x-admin.icon name="sparkles" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Prompt AI</span>
                </a>
                <a href="{{ route('admin.ads.index') }}"
                    class="{{ $link(request()->routeIs('admin.ads.*')) }}"
                    @if (request()->routeIs('admin.ads.*')) aria-current="page" @endif>
                    <x-admin.icon name="bolt" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Iklan</span>
                </a>
            </div>
        </div>
    @endrole

    @role('admin|super-admin')
        <div>
            <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-stone-500">Sistem</p>
            <div class="space-y-1">
                <a href="{{ route('admin.users.index') }}"
                    class="{{ $link(request()->routeIs('admin.users.*')) }}"
                    @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                    <x-admin.icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Pengguna</span>
                </a>
                <a href="{{ route('admin.roles.index') }}"
                    class="{{ $link(request()->routeIs('admin.roles.*')) }}"
                    @if (request()->routeIs('admin.roles.*')) aria-current="page" @endif>
                    <x-admin.icon name="shield" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Role &amp; Permission</span>
                </a>
                <a href="{{ route('admin.settings.index') }}"
                    class="{{ $link(request()->routeIs('admin.settings.*')) }}"
                    @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                    <x-admin.icon name="settings" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Pengaturan</span>
                </a>
            </div>
        </div>
    @endrole
</nav>
