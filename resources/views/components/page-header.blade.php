@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
])

<div class="mb-2 flex flex-col gap-2 border-b border-slate-200/80 pb-2 dark:border-slate-800/90 sm:mb-6 sm:flex-row sm:items-end sm:justify-between sm:gap-4 sm:pb-6">
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-2.5 hidden flex-wrap items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 sm:flex">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</span>
                    @endif
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="transition hover:text-sky-600 dark:hover:text-cyan-400">
                            {{ $crumb['label'] }}
                        </a>
                    @else
                        <span class="{{ $loop->last ? 'font-semibold text-slate-700 dark:text-slate-200' : '' }}" @if ($loop->last) aria-current="page" @endif>
                            {{ $crumb['label'] }}
                        </span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($eyebrow)
            <p class="hidden items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400 sm:inline-flex">
                {{ $eyebrow }}
            </p>
        @endif

        <h1 class="text-base font-bold tracking-tight text-slate-900 dark:text-white sm:mt-1 sm:text-3xl">{{ $title }}</h1>

        @if ($description)
            <p class="mt-1.5 hidden max-w-3xl text-sm leading-6 text-slate-600 dark:text-slate-400 sm:block">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions) && $actions->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-1.5 sm:gap-2.5">
            {{ $actions }}
        </div>
    @endif
</div>
