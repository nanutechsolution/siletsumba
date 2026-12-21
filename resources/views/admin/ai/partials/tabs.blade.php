@php
    $aiTabs = [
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

<div class="-mx-3 mb-5 overflow-x-auto px-3 pb-1 scrollbar-hide sm:mx-0 sm:overflow-visible sm:px-0">
    <nav class="flex w-max gap-1.5 rounded-2xl border border-stone-200/80 bg-white p-1.5 shadow-sm dark:border-stone-800 dark:bg-[#1a1614] sm:w-full sm:flex-wrap"
        aria-label="Submenu AI Newsroom">
        @foreach ($aiTabs as $tab)
            @php $isActive = request()->routeIs($tab['pattern']); @endphp
            <a href="{{ route($tab['route']) }}"
                class="inline-flex min-h-[40px] shrink-0 items-center gap-2 rounded-xl px-3 text-[13px] font-semibold transition {{ $isActive ? 'bg-silet-red text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-white/[0.06] dark:hover:text-white' }}"
                @if ($isActive) aria-current="page" @endif>
                <x-admin.icon :name="$tab['icon']" class="h-4 w-4" />
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>
