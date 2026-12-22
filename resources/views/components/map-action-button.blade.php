@props([
    'latitude' => null,
    'longitude' => null,
    'label' => 'Peta',
    'title' => null,
    'disabledTitle' => 'Koordinat GPS belum tersedia',
    'compact' => false,
    'class' => '',
])

@php
    $hasCoords = $latitude !== null && $longitude !== null && $latitude !== '' && $longitude !== '';
    $sizeClass = $compact ? 'min-h-8 px-2.5 py-1' : 'min-h-9 px-3 py-1.5';
    $tooltip = $hasCoords
        ? ($title ?: 'Buka lokasi di Google Maps')
        : $disabledTitle;
@endphp

@if ($hasCoords)
    <a
        href="https://www.google.com/maps?q={{ $latitude }},{{ $longitude }}"
        target="_blank"
        rel="noopener noreferrer"
        title="{{ $tooltip }}"
        aria-label="{{ $tooltip }}"
        class="inline-flex {{ $sizeClass }} items-center gap-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-sky-700 transition hover:border-sky-300 hover:bg-sky-50 {{ $class }}"
    >
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M9.69 18.933l.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 00.281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 103 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 002.273 1.765 11.842 11.842 0 00.976.544l.062.029.018.008.006.003zM10 11.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" />
        </svg>
        <span>{{ $label }}</span>
    </a>
@else
    <span
        aria-disabled="true"
        title="{{ $tooltip }}"
        class="inline-flex {{ $sizeClass }} cursor-not-allowed items-center gap-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-400 opacity-45 {{ $class }}"
    >
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M9.69 18.933l.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 00.281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 103 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 002.273 1.765 11.842 11.842 0 00.976.544l.062.029.018.008.006.003zM10 11.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" />
        </svg>
        <span>{{ $label }}</span>
    </span>
@endif
