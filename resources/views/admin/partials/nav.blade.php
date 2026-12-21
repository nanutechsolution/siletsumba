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

    @php
        $aiActive = request()->routeIs('admin.ai.*');
        $aiSubLinks = [
            ['route' => 'admin.ai.dashboard', 'pattern' => 'admin.ai.dashboard', 'label' => 'Dashboard AI', 'icon' => 'grid'],
            ['route' => 'admin.ai.writer.index', 'pattern' => 'admin.ai.writer.*', 'label' => 'AI Article Writer', 'icon' => 'edit'],
            ['route' => 'admin.ai.editor.index', 'pattern' => 'admin.ai.editor.*', 'label' => 'AI Editor Assistant', 'icon' => 'sparkles'],
            ['route' => 'admin.ai.fact-check.index', 'pattern' => 'admin.ai.fact-check.*', 'label' => 'AI Fact-Checking', 'icon' => 'shield'],
            ['route' => 'admin.ai.seo.index', 'pattern' => 'admin.ai.seo.*', 'label' => 'AI SEO Assistant', 'icon' => 'search'],
            ['route' => 'admin.ai.image.index', 'pattern' => 'admin.ai.image.*', 'label' => 'AI Image Studio', 'icon' => 'image'],
            ['route' => 'admin.ai.history', 'pattern' => 'admin.ai.history', 'label' => 'Riwayat AI', 'icon' => 'clock'],
            ['route' => 'admin.ai.settings.index', 'pattern' => 'admin.ai.settings.*', 'label' => 'Pengaturan AI', 'icon' => 'settings'],
        ];
    @endphp
    <div x-data="{ aiOpen: {{ $aiActive ? 'true' : 'false' }} }">
        <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-stone-500">AI Newsroom</p>
        <button type="button" @click="aiOpen = !aiOpen"
            class="adm-nav-link w-full {{ $aiActive ? 'adm-nav-link-active' : '' }}"
            :aria-expanded="aiOpen" aria-expanded="{{ $aiActive ? 'true' : 'false' }}">
            <span class="flex h-[18px] w-[18px] shrink-0 items-center justify-center rounded-md bg-silet-red/25 text-red-300">
                <x-admin.icon name="sparkles" class="h-3.5 w-3.5" />
            </span>
            <span class="flex-1 truncate text-left">Menu AI Newsroom</span>
            <x-admin.icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform" ::class="aiOpen ? 'rotate-180' : ''" />
        </button>
        <div x-show="aiOpen" class="mt-1 space-y-0.5" @if (!$aiActive) style="display: none" @endif>
            @foreach ($aiSubLinks as $aiLink)
                <a href="{{ route($aiLink['route']) }}"
                    class="adm-nav-link !min-h-[38px] !py-1.5 !pl-9 text-[13px] {{ request()->routeIs($aiLink['pattern']) ? 'adm-nav-link-active' : '' }}"
                    @if (request()->routeIs($aiLink['pattern'])) aria-current="page" @endif>
                    <x-admin.icon :name="$aiLink['icon']" class="h-4 w-4 shrink-0" />
                    <span class="truncate">{{ $aiLink['label'] }}</span>
                </a>
            @endforeach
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
                <a href="{{ route('admin.activity.index') }}"
                    class="{{ $link(request()->routeIs('admin.activity.*')) }}"
                    @if (request()->routeIs('admin.activity.*')) aria-current="page" @endif>
                    <x-admin.icon name="history" class="h-[18px] w-[18px] shrink-0" />
                    <span class="truncate">Log Aktivitas</span>
                </a>
            </div>
        </div>
    @endrole
</nav>
