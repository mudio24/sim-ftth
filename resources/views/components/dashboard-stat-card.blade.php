@props(['card'])

@php
    $isSolid = in_array($card['style'], ['solid-blue', 'solid-amber', 'solid-emerald'], true);
    $cardClasses = match ($card['style']) {
        'solid-blue' => 'noc-box-blue rounded-xl transition hover:-translate-y-0.5 hover:brightness-105',
        'solid-emerald' => 'noc-box-emerald rounded-xl transition hover:-translate-y-0.5 hover:brightness-105',
        'solid-amber' => 'noc-box-amber rounded-xl transition hover:-translate-y-0.5 hover:brightness-105',
        default => 'noc-card rounded-xl overflow-hidden transition hover:-translate-y-0.5 hover:border-sky-400/70 dark:hover:border-cyan-500/50',
    };
    $stripeClass = match ($card['style']) {
        'stripe-amber' => 'noc-stripe-amber',
        'stripe-emerald' => 'noc-stripe-emerald',
        'stripe-mixed' => 'noc-stripe-mixed',
        default => 'noc-stripe-blue',
    };
    $badgeClasses = match ($card['style']) {
        'solid-blue' => 'bg-white/20 text-white',
        'solid-emerald' => 'bg-white/20 text-white',
        'solid-amber' => 'bg-slate-950/15 text-slate-950',
        'stripe-amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        'stripe-emerald' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        default => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-cyan-300',
    };
    $labelColor = match ($card['style']) {
        'solid-blue' => 'text-sky-100',
        'solid-emerald' => 'text-emerald-100',
        'solid-amber' => 'text-slate-900/80',
        default => 'text-slate-500 dark:text-slate-400',
    };
    $valueColor = match ($card['style']) {
        'solid-blue', 'solid-emerald' => 'text-white',
        'solid-amber' => 'text-slate-950',
        default => 'text-slate-900 dark:text-white',
    };
    $hintColor = match ($card['style']) {
        'solid-blue' => 'text-sky-100/90',
        'solid-emerald' => 'text-emerald-100/90',
        'solid-amber' => 'text-slate-900/75 font-medium',
        default => 'text-slate-500 dark:text-slate-400',
    };
@endphp

@if ($card['url'])
    <a href="{{ $card['url'] }}" class="group block {{ $cardClasses }}">
@else
    <article class="{{ $cardClasses }}">
@endif
    @if (! $isSolid)
        <div class="{{ $stripeClass }} h-0.5 w-full"></div>
    @endif
    <div class="px-2.5 py-2 sm:px-3.5 sm:py-2.5">
        <div class="flex items-center justify-between gap-1.5 sm:gap-2">
            <p class="truncate text-[10px] font-bold uppercase tracking-wider {{ $labelColor }}">
                {{ $card['label'] }}
            </p>
            <span class="shrink-0 rounded-full px-1.5 py-0.5 font-mono text-[9px] font-bold tracking-wider {{ $badgeClasses }}">
                {{ $card['tag'] }}
            </span>
        </div>
        <p class="mt-0.5 font-mono text-lg font-extrabold leading-tight tracking-tight tabular-nums sm:mt-1 sm:text-2xl {{ $valueColor }}">
            {{ number_format($card['value'], 0, ',', '.') }}
        </p>
        <p class="mt-0.5 truncate text-[10px] leading-tight sm:text-[11px] {{ $hintColor }}" title="{{ $card['hint'] }}">
            {{ $card['hint'] }}
        </p>
    </div>
@if ($card['url'])
    </a>
@else
    </article>
@endif
