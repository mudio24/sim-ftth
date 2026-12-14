@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
])

<div class="mb-6 flex flex-col gap-4 border-b border-slate-200/80 pb-6 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-2.5 flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-500">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span aria-hidden="true" class="text-slate-300">/</span>
                    @endif
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="transition hover:text-sky-700">
                            {{ $crumb['label'] }}
                        </a>
                    @else
                        <span class="{{ $loop->last ? 'font-semibold text-slate-700' : '' }}" @if ($loop->last) aria-current="page" @endif>
                            {{ $crumb['label'] }}
                        </span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($eyebrow)
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-700">{{ $eyebrow }}</p>
        @endif

        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>

        @if ($description)
            <p class="mt-1.5 max-w-3xl text-sm leading-6 text-slate-600">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions) && $actions->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            {{ $actions }}
        </div>
    @endif
</div>
