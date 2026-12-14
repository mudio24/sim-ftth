@props([
    'active' => true,
    'activeLabel' => 'Aktif',
    'inactiveLabel' => 'Nonaktif',
])

<span @class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
    'bg-emerald-50 text-emerald-800' => $active,
    'bg-slate-100 text-slate-600' => ! $active,
])>
    <span @class([
        'h-1.5 w-1.5 rounded-full',
        'bg-emerald-600' => $active,
        'bg-slate-400' => ! $active,
    ]) aria-hidden="true"></span>
    {{ $active ? $activeLabel : $inactiveLabel }}
</span>
