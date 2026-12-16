@props([
    'active' => true,
    'activeLabel' => 'Aktif',
    'inactiveLabel' => 'Nonaktif',
])

<span @class([
    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold',
    'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' => $active,
    'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' => ! $active,
])>
    <span @class([
        'h-1.5 w-1.5 rounded-full',
        'bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.75)]' => $active,
        'bg-slate-400 dark:bg-slate-500' => ! $active,
    ]) aria-hidden="true"></span>
    {{ $active ? $activeLabel : $inactiveLabel }}
</span>
