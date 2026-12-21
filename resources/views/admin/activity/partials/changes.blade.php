@php
    $limit = $limit ?? 4;
    $visibleChanges = array_slice($changes, 0, $limit);
    $hiddenChanges = array_slice($changes, $limit);
@endphp

@if (! empty($visibleChanges))
    <ul class="space-y-1 text-[12px] leading-snug">
        @foreach ($visibleChanges as $change)
            <li class="flex flex-wrap items-baseline gap-x-1 gap-y-0.5">
                <span class="font-semibold text-stone-600 dark:text-stone-300">{{ $change['label'] }}:</span>
                @if ($change['old'] !== null && $change['new'] !== null)
                    <span class="break-words text-rose-600 line-through decoration-rose-300 dark:text-rose-400">{{ $change['old'] }}</span>
                    <span class="text-stone-400" aria-hidden="true">&rarr;</span>
                    <span class="break-words font-medium text-emerald-700 dark:text-emerald-400">{{ $change['new'] }}</span>
                @elseif ($change['new'] !== null)
                    <span class="break-words font-medium text-emerald-700 dark:text-emerald-400">{{ $change['new'] }}</span>
                @elseif ($change['old'] !== null)
                    <span class="break-words text-stone-600 dark:text-stone-300">{{ $change['old'] }}</span>
                    @if ($change['cleared'] ?? false)
                        <span class="text-stone-400 italic">(dikosongkan)</span>
                    @endif
                @else
                    <span class="text-stone-400 italic">(kosong)</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif

@if (! empty($hiddenChanges))
    <details class="mt-1.5">
        <summary class="cursor-pointer select-none text-[11px] font-semibold text-silet-red hover:underline dark:text-red-400">
            +{{ count($hiddenChanges) }} perubahan lainnya
        </summary>
        <ul class="mt-1.5 space-y-1 border-l-2 border-stone-100 pl-2.5 text-[12px] leading-snug dark:border-stone-800">
            @foreach ($hiddenChanges as $change)
                <li class="flex flex-wrap items-baseline gap-x-1 gap-y-0.5">
                    <span class="font-semibold text-stone-600 dark:text-stone-300">{{ $change['label'] }}:</span>
                    @if ($change['old'] !== null && $change['new'] !== null)
                        <span class="break-words text-rose-600 line-through decoration-rose-300 dark:text-rose-400">{{ $change['old'] }}</span>
                        <span class="text-stone-400" aria-hidden="true">&rarr;</span>
                        <span class="break-words font-medium text-emerald-700 dark:text-emerald-400">{{ $change['new'] }}</span>
                    @elseif ($change['new'] !== null)
                        <span class="break-words font-medium text-emerald-700 dark:text-emerald-400">{{ $change['new'] }}</span>
                    @elseif ($change['old'] !== null)
                        <span class="break-words text-stone-600 dark:text-stone-300">{{ $change['old'] }}</span>
                        @if ($change['cleared'] ?? false)
                            <span class="text-stone-400 italic">(dikosongkan)</span>
                        @endif
                    @else
                        <span class="text-stone-400 italic">(kosong)</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </details>
@endif
