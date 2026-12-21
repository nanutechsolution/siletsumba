@props(['title', 'eyebrow' => null, 'description' => null])

<div class="mb-5 flex flex-col gap-3 sm:mb-7 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="mb-1 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-silet-red dark:text-red-400">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-silet-red"></span>
                {{ $eyebrow }}
            </p>
        @endif
        <h1 class="font-display text-[1.65rem] font-bold leading-[1.15] tracking-tight text-stone-900 dark:text-white sm:text-4xl">
            {{ $title }}
        </h1>
        @if ($description)
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-stone-500 dark:text-stone-400 sm:text-[15px]">
                {{ $description }}
            </p>
        @endif
    </div>
    @if (isset($actions) && $actions->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
