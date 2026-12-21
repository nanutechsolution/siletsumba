@props(['status', 'scheduledAt' => null])

@php
    $config = match ($status) {
        'published' => ['label' => 'Terbit', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20', 'dot' => 'bg-emerald-500'],
        'draft' => ['label' => 'Draft', 'class' => 'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20', 'dot' => 'bg-amber-500'],
        'scheduled' => ['label' => 'Dijadwalkan', 'class' => 'bg-sky-50 text-sky-700 ring-sky-600/15 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20', 'dot' => 'bg-sky-500'],
        'pending' => ['label' => 'Pending', 'class' => 'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20', 'dot' => 'bg-amber-500'],
        'approved' => ['label' => 'Disetujui', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20', 'dot' => 'bg-emerald-500'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/20', 'dot' => 'bg-red-500'],
        default => ['label' => ucfirst((string) $status), 'class' => 'bg-stone-100 text-stone-600 ring-stone-500/15 dark:bg-white/5 dark:text-stone-300 dark:ring-white/10', 'dot' => 'bg-stone-400'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold leading-none ring-1 ring-inset ' . $config['class']]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $config['dot'] }}"></span>
    <span class="truncate">
        {{ $config['label'] }}@if ($status === 'scheduled' && $scheduledAt){{ ' · ' . \Carbon\Carbon::parse($scheduledAt)->translatedFormat('d M Y, H:i') }}@endif
    </span>
</span>
