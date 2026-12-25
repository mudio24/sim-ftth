@props([
    'value' => null,
    'label' => null,
    'unit' => 'dBm',
])

@php
    $numeric = $value !== null && $value !== '' ? (float) $value : null;
    $category = app(\App\Services\AppSettingsService::class)->classifyOpticalPower($numeric);

    if ($category === 'unknown') {
        $tone = 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800/70 dark:text-slate-400 dark:border-slate-700/70';
        $dot = 'bg-slate-400';
        $status = 'Belum diukur';
    } elseif ($category === 'optimal') {
        $tone = 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30';
        $dot = 'bg-emerald-500';
        $status = 'Optimal';
    } elseif ($category === 'warning') {
        $tone = 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30';
        $dot = 'bg-gradient-to-r from-orange-500 to-yellow-400';
        $status = 'Warning';
    } else {
        $tone = 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30';
        $dot = 'bg-rose-500 animate-pulse';
        $status = 'Kritis';
    }
@endphp

<span
    title="{{ $label ? $label.': ' : '' }}{{ $status }}"
    {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums {$tone}"]) }}
>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
    @if ($numeric !== null)
        <span>{{ number_format($numeric, 2, '.', '') }} {{ $unit }}</span>
    @else
        <span>—</span>
    @endif
</span>
