@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-xs text-stone-500 dark:text-stone-400">
            Menampilkan
            <span class="font-semibold text-stone-700 dark:text-stone-200">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-stone-700 dark:text-stone-200">{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-stone-700 dark:text-stone-200">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="adm-btn adm-btn-sm adm-btn-secondary cursor-not-allowed opacity-40" aria-disabled="true">
                    <x-admin.icon name="chevron-right" class="h-4 w-4 rotate-180" /> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="adm-btn adm-btn-sm adm-btn-secondary">
                    <x-admin.icon name="chevron-right" class="h-4 w-4 rotate-180" /> Sebelumnya
                </a>
            @endif

            <span class="px-2 text-xs font-semibold tabular-nums text-stone-500 dark:text-stone-400">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="adm-btn adm-btn-sm adm-btn-secondary">
                    Berikutnya <x-admin.icon name="chevron-right" class="h-4 w-4" />
                </a>
            @else
                <span class="adm-btn adm-btn-sm adm-btn-secondary cursor-not-allowed opacity-40" aria-disabled="true">
                    Berikutnya <x-admin.icon name="chevron-right" class="h-4 w-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
