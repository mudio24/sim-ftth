@props([
    'title' => 'Data Window',
    'code' => 'table.win',
    'paginator' => null,
    'unit' => 'data',
    'storageKey' => 'simftth-window-view',
])

@php
    $total = $paginator ? $paginator->total() : 0;
    $firstItem = $paginator ? ($paginator->firstItem() ?? 0) : 0;
    $lastItem = $paginator ? ($paginator->lastItem() ?? 0) : 0;
    $currentPage = $paginator ? $paginator->currentPage() : 1;
    $lastPage = $paginator ? $paginator->lastPage() : 1;
@endphp

<div
    x-data="{
        viewMode: localStorage.getItem('{{ $storageKey }}') === 'grid' ? 'grid' : 'table',
        minimized: false,
        maximized: false,
        setView(mode) {
            this.viewMode = mode === 'grid' ? 'grid' : 'table';
            this.minimized = false;
            localStorage.setItem('{{ $storageKey }}', this.viewMode);
        },
        toggleMinimize() {
            if (this.maximized) {
                this.maximized = false;
            }
            this.minimized = !this.minimized;
        },
        toggleMaximize() {
            this.minimized = false;
            this.maximized = !this.maximized;
        }
    }"
    data-window-view="table"
    :data-window-view="viewMode"
    @keydown.escape.window="maximized = false"
>
    {{-- Backdrop rendered as sibling BEHIND the maximized panel --}}
    <template x-if="maximized">
        <div
            class="fixed inset-0 z-40 bg-slate-900/35 backdrop-blur-xs dark:bg-slate-950/75"
            @click="maximized = false"
            aria-hidden="true"
        ></div>
    </template>

    <div
        :class="maximized
            ? 'fixed inset-2 sm:inset-4 z-50 flex flex-col overflow-hidden rounded-2xl border border-slate-300 bg-white shadow-2xl dark:border-cyan-500/40 dark:bg-[#0b1222]'
            : 'noc-card flex flex-col overflow-hidden'"
    >

    {{-- Top Gradient Accent --}}
    <div class="noc-stripe-mixed h-1 w-full shrink-0"></div>

    {{-- Window Titlebar --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-100 px-3.5 py-2.5 dark:border-[#1e2d45] dark:bg-[#091020]">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="noc-box-blue inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2" />
                    <path stroke-linecap="round" d="M3 9h18M9 9v11" />
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="truncate font-mono text-xs font-bold text-slate-900 dark:text-slate-100">{{ $code }}</span>
                    <span class="hidden text-xs text-slate-400 sm:inline">&mdash;</span>
                    <span class="hidden truncate text-xs font-semibold text-slate-600 dark:text-slate-400 sm:inline">{{ $title }}</span>
                </div>
            </div>
            <span class="noc-box-amber ml-1 rounded-full px-2 py-0.5 font-mono text-[10px] font-extrabold tabular-nums">
                {{ number_format($total, 0, ',', '.') }} {{ $unit }}
            </span>
        </div>

        <div class="flex items-center gap-2">
            {{-- View Mode Toggle (Tabel Window vs Kotak Window) --}}
            <div class="hidden items-center rounded-lg border border-slate-200 bg-white p-0.5 dark:border-[#24344d] dark:bg-[#060c18] md:inline-flex" role="group" aria-label="Mode tampilan data">
                <button
                    type="button"
                    @click="setView('table')"
                    :class="viewMode === 'table'
                        ? 'noc-box-blue'
                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    class="inline-flex h-7 items-center gap-1.5 rounded-md px-2.5 text-[11px] font-bold transition"
                    title="Tampilan Tabel Window"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M3 6h18M3 12h18M3 18h18" />
                    </svg>
                    <span>Tabel</span>
                </button>
                <button
                    type="button"
                    @click="setView('grid')"
                    :class="viewMode === 'grid'
                        ? 'noc-box-blue'
                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    class="inline-flex h-7 items-center gap-1.5 rounded-md px-2.5 text-[11px] font-bold transition"
                    title="Tampilan Kotak Window"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <rect x="14" y="14" width="7" height="7" rx="1" />
                    </svg>
                    <span>Kotak</span>
                </button>
            </div>

            {{-- Window Controls (Minimize & Maximize) --}}
            <div class="inline-flex items-center gap-1">
                <button
                    type="button"
                    @click="toggleMinimize()"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-200 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-amber-400 dark:hover:text-amber-300"
                    :title="minimized ? 'Bentangkan window' : 'Perkecil window'"
                    :aria-label="minimized ? 'Bentangkan window' : 'Perkecil window'"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" d="M5 12h14" />
                    </svg>
                </button>
                <button
                    type="button"
                    @click="toggleMaximize()"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-200 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-cyan-400 dark:hover:text-cyan-300"
                    :title="maximized ? 'Kembalikan ukuran normal (Esc)' : 'Perbesar window penuh'"
                    :aria-label="maximized ? 'Kembalikan ukuran normal' : 'Perbesar window penuh'"
                >
                    <template x-if="!maximized">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <rect x="5" y="5" width="14" height="14" rx="1.5" />
                        </svg>
                    </template>
                    <template x-if="maximized">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 4h11a1 1 0 0 1 1 1v11M4 8h11a1 1 0 0 1 1 1v11H5a1 1 0 0 1-1-1V8z" />
                        </svg>
                    </template>
                </button>
            </div>
        </div>
    </div>

    {{-- Window Body --}}
    <div x-show="!minimized" x-transition.opacity.duration.150ms class="flex min-h-0 flex-1 flex-col">
        {{-- Search & Filter Toolbar --}}
        @if (isset($toolbar))
            <div class="shrink-0 border-b border-slate-200 bg-slate-50 p-4 dark:border-[#1e2d45] dark:bg-[#0b1325]">
                {{ $toolbar }}
            </div>
        @endif

        {{-- Desktop Window Table Pane --}}
        <div
            data-window-pane="table"
            :class="maximized ? 'min-h-0 flex-1 overflow-auto bg-white dark:bg-[#0f1729]' : 'max-h-[62vh] overflow-auto bg-white dark:bg-[#0f1729]'"
        >
            {{ $table }}
        </div>

        {{-- Desktop Kotak (Grid) & Mobile Card Pane --}}
        @if (isset($grid))
            <div
                data-window-pane="grid"
                :class="maximized ? 'min-h-0 flex-1 overflow-auto bg-white dark:bg-[#0f1729]' : 'max-h-[62vh] overflow-auto bg-white dark:bg-[#0f1729]'"
            >
                {{ $grid }}
            </div>
        @endif

        {{-- Window Status Bar & Pagination --}}
        <div class="flex shrink-0 flex-col gap-3 border-t border-slate-200 bg-slate-100 px-4 py-2.5 text-xs dark:border-[#1e2d45] dark:bg-[#091020] sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3 font-mono text-[11px] text-slate-600 dark:text-slate-400">
                <span>
                    Baris <strong class="text-slate-900 dark:text-slate-100">{{ $firstItem }}–{{ $lastItem }}</strong> dari <strong class="text-slate-900 dark:text-slate-100">{{ number_format($total, 0, ',', '.') }}</strong> {{ $unit }}
                </span>
                <span class="hidden sm:inline text-slate-300 dark:text-slate-700">|</span>
                <span class="hidden sm:inline">Hal. {{ $currentPage }}/{{ $lastPage }}</span>
                <span x-show="maximized" x-cloak class="rounded bg-cyan-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-cyan-600 dark:text-cyan-300">Tekan Esc untuk keluar Full Window</span>
            </div>

            @if ($paginator && $paginator->hasPages())
                <div class="overflow-x-auto">
                    {{ $paginator->links() }}
                </div>
            @endif
        </div>
    </div>
    </div>
</div>
