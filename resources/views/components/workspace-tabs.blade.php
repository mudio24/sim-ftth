@props([
    'userId' => 0,
    'dashboardUrl' => '',
    'maxTabs' => 10,
])

<div
    x-data="simftthWorkspaceTabs({
        storageKey: 'simftth-tabs-{{ $userId }}',
        dashboardUrl: @js($dashboardUrl),
        maxTabs: {{ (int) $maxTabs }},
    })"
    x-init="init()"
    class="sticky top-16 z-20 border-b border-slate-200/90 bg-slate-100/95 backdrop-blur-md transition-colors dark:border-[#1e2d45] dark:bg-[#091020]/95"
    aria-label="Tab halaman kerja"
>
    <div class="flex h-10 items-center gap-1 px-2 sm:px-4 lg:px-6">
        {{-- Scroll Left --}}
        <button
            type="button"
            x-show="canScrollLeft"
            x-cloak
            @click="scrollTabs(-220)"
            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-sky-400 hover:text-sky-700 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-cyan-400 dark:hover:text-cyan-300"
            title="Geser tab ke kiri"
            aria-label="Geser tab ke kiri"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6" />
            </svg>
        </button>

        {{-- Tab Strip --}}
        <div
            x-ref="strip"
            @scroll.passive="updateScrollButtons()"
            @resize.window="updateScrollButtons()"
            class="workspace-tab-strip flex min-w-0 flex-1 items-center gap-1.5 overflow-x-auto py-1"
            role="tablist"
        >
            <template x-for="tab in tabs" :key="tab.key">
                <div
                    :data-tab-chip="tab.key"
                    role="tab"
                    :aria-selected="(tab.key === activeKey).toString()"
                    :draggable="(!tab.pinned).toString()"
                    @dragstart="onDragStart($event, tab)"
                    @dragover="onDragOver($event, tab)"
                    @dragleave="onDragLeave(tab)"
                    @drop="onDrop($event, tab)"
                    @dragend="onDragEnd()"
                    class="group relative inline-flex h-8 shrink-0 items-center overflow-hidden rounded-lg border text-xs transition select-none"
                    :class="[
                        tab.key === activeKey
                            ? 'border-sky-300 bg-white font-bold text-slate-900 shadow-xs dark:border-cyan-500/50 dark:bg-[#0f1729] dark:text-white'
                            : 'border-slate-200/80 bg-slate-50/80 font-medium text-slate-600 hover:border-slate-300 hover:bg-white hover:text-slate-900 dark:border-[#1e2d45] dark:bg-[#0c1426] dark:text-slate-400 dark:hover:border-[#2e4363] dark:hover:bg-[#121e36] dark:hover:text-slate-100',
                        !tab.pinned ? 'cursor-grab active:cursor-grabbing' : '',
                        draggingKey === tab.key ? 'opacity-50 scale-95' : '',
                        dragOverKey === tab.key ? 'ring-2 ring-sky-500/80 dark:ring-cyan-400/80' : ''
                    ]"
                >
                    <span
                        x-show="tab.key === activeKey"
                        class="noc-stripe-blue pointer-events-none absolute inset-x-0 top-0 h-0.5"
                    ></span>

                    <a
                        :href="tab.url"
                        draggable="false"
                        @click="handleTabClick($event, tab)"
                        class="inline-flex h-full max-w-44 items-center gap-1.5 px-2.5 sm:max-w-52"
                        :title="tab.title"
                    >
                        <span
                            class="h-1.5 w-1.5 shrink-0 rounded-full"
                            :class="tab.pinned
                                ? 'bg-amber-400'
                                : (tab.key === activeKey ? 'bg-sky-500 dark:bg-cyan-400' : 'bg-slate-300 dark:bg-slate-600')"
                        ></span>
                        <span class="truncate" x-text="tab.title"></span>
                    </a>

                    <button
                        x-show="!tab.pinned"
                        type="button"
                        @click.stop="closeTab(tab.key)"
                        class="mr-1 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-100 hover:text-rose-700 dark:text-slate-500 dark:hover:bg-rose-500/20 dark:hover:text-rose-300"
                        :aria-label="'Tutup tab ' + tab.title"
                        title="Tutup tab"
                    >
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- Scroll Right --}}
        <button
            type="button"
            x-show="canScrollRight"
            x-cloak
            @click="scrollTabs(220)"
            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-sky-400 hover:text-sky-700 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-cyan-400 dark:hover:text-cyan-300"
            title="Geser tab ke kanan"
            aria-label="Geser tab ke kanan"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
            </svg>
        </button>

        {{-- Tab Actions Dropdown --}}
        <div x-data="{ open: false }" class="relative shrink-0" x-show="tabs.length > 1">
            <button
                type="button"
                @click="open = !open"
                @click.outside="open = false"
                class="inline-flex h-7 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 transition hover:border-sky-400 hover:text-sky-700 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-cyan-400 dark:hover:text-cyan-300"
                title="Aksi tab"
                aria-label="Menu aksi tab"
            >
                <span class="font-mono tabular-nums" x-text="tabs.length + '/' + maxTabs"></span>
                <span aria-hidden="true">&#9662;</span>
            </button>

            <div
                x-cloak
                x-show="open"
                x-transition
                class="absolute right-0 z-30 mt-1.5 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl dark:border-[#24344d] dark:bg-[#0f1729]"
            >
                <button
                    type="button"
                    @click="closeOtherTabs(); open = false"
                    class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Tutup tab lain
                </button>
                <button
                    type="button"
                    @click="closeAllTabs(); open = false"
                    class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                >
                    Tutup semua tab
                </button>
            </div>
        </div>
    </div>
</div>
