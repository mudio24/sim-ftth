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
    class="relative z-20 border-b border-slate-200/90 bg-slate-100/95 backdrop-blur-md transition-colors dark:border-[#1e2d45] dark:bg-[#091020]/95"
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
            @scroll.passive="updateScrollButtons(); closeContextMenu()"
            @resize.window="updateScrollButtons(); closeContextMenu()"
            class="workspace-tab-strip flex min-w-0 flex-1 items-center gap-1.5 overflow-x-auto py-1"
            role="tablist"
        >
            <template x-for="tab in tabs" :key="tab.key">
                <div
                    :data-tab-chip="tab.key"
                    role="tab"
                    :aria-selected="(tab.key === activeKey).toString()"
                    :draggable="(!isLockedPinKey(tab.key)).toString()"
                    @dragstart="onDragStart($event, tab)"
                    @dragover="onDragOver($event, tab)"
                    @dragleave="onDragLeave(tab)"
                    @drop="onDrop($event, tab)"
                    @dragend="onDragEnd()"
                    @contextmenu.prevent.stop="openContextMenu($event, tab)"
                    class="group relative inline-flex h-8 shrink-0 items-center overflow-hidden rounded-lg border text-xs transition select-none"
                    :class="[
                        tab.key === activeKey
                            ? 'border-sky-300 bg-white font-bold text-slate-900 shadow-xs dark:border-cyan-500/50 dark:bg-[#0f1729] dark:text-white'
                            : 'border-slate-200/80 bg-slate-50/80 font-medium text-slate-600 hover:border-slate-300 hover:bg-white hover:text-slate-900 dark:border-[#1e2d45] dark:bg-[#0c1426] dark:text-slate-400 dark:hover:border-[#2e4363] dark:hover:bg-[#121e36] dark:hover:text-slate-100',
                        !isLockedPinKey(tab.key) ? 'cursor-grab active:cursor-grabbing' : '',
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
                        :title="tab.title + (tab.pinned ? ' (Disematkan)' : '') + (dirtyKey === tab.key ? ' — Belum disimpan' : '')"
                    >
                        {{-- Type Icon --}}
                        <span class="relative inline-flex shrink-0 items-center justify-center">
                            <template x-if="tab.type === 'dashboard'">
                                <svg class="h-3.5 w-3.5 text-amber-500 dark:text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z" />
                                </svg>
                            </template>
                            <template x-if="tab.type === 'map'">
                                <svg class="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13 6-3m-6 3V7m6 10 4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7" />
                                </svg>
                            </template>
                            <template x-if="tab.type === 'edit' || tab.type === 'create'">
                                <svg class="h-3.5 w-3.5 text-sky-600 dark:text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.1 2.1 0 1 1 2.97 2.97L7.5 18.79 3 20l1.21-4.5L16.862 3.487Z" />
                                </svg>
                            </template>
                            <template x-if="tab.type === 'settings'">
                                <svg class="h-3.5 w-3.5 text-violet-600 dark:text-violet-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" />
                                </svg>
                            </template>
                            <template x-if="tab.type === 'list'">
                                <svg class="h-3.5 w-3.5 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                                </svg>
                            </template>
                            <template x-if="!['dashboard','map','edit','create','settings','list'].includes(tab.type)">
                                <span
                                    class="h-1.5 w-1.5 rounded-full"
                                    :class="tab.key === activeKey ? 'bg-sky-500 dark:bg-cyan-400' : 'bg-slate-400 dark:bg-slate-500'"
                                ></span>
                            </template>
                        </span>

                        <span class="truncate" x-text="tab.title"></span>

                        {{-- User-pinned indicator (non-dashboard) --}}
                        <span
                            x-show="tab.pinned && !isLockedPinKey(tab.key)"
                            class="inline-flex h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400"
                            title="Tab disematkan"
                        ></span>

                        {{-- Unsaved changes dot --}}
                        <span
                            x-show="dirtyKey === tab.key"
                            x-cloak
                            class="inline-flex h-2 w-2 shrink-0 rounded-full bg-orange-500 ring-2 ring-orange-500/30"
                            title="Ada perubahan belum disimpan"
                        ></span>
                    </a>

                    <button
                        x-show="!tab.pinned"
                        type="button"
                        @click.stop="closeTab(tab.key)"
                        class="mr-1 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-100 hover:text-rose-700 dark:text-slate-500 dark:hover:bg-rose-500/20 dark:hover:text-rose-300"
                        :aria-label="'Tutup tab ' + tab.title"
                        title="Tutup tab (Alt+W)"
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

        {{-- Quick Switcher & Tab Actions Dropdown --}}
        <div x-data="{ open: false }" class="relative shrink-0" x-show="tabs.length > 1 || closedTabs.length > 0">
            <button
                type="button"
                @click="open = !open; if (open) { switcherSearch = ''; }"
                @click.outside="open = false"
                class="inline-flex h-7 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 transition hover:border-sky-400 hover:text-sky-700 dark:border-[#24344d] dark:bg-[#111c32] dark:text-slate-300 dark:hover:border-cyan-400 dark:hover:text-cyan-300"
                title="Daftar semua tab &amp; aksi"
                aria-label="Daftar semua tab dan menu aksi tab"
            >
                <span class="font-mono tabular-nums" x-text="tabs.length + '/' + maxTabs"></span>
                <span aria-hidden="true">&#9662;</span>
            </button>

            <div
                x-cloak
                x-show="open"
                x-transition
                @click.stop
                class="absolute right-0 z-30 mt-1.5 w-72 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl dark:border-[#24344d] dark:bg-[#0f1729]"
            >
                {{-- Quick Search --}}
                <div x-show="tabs.length >= 5" class="mb-1.5 px-1 pt-0.5">
                    <input
                        type="search"
                        x-model="switcherSearch"
                        placeholder="Cari tab terbuka..."
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-sky-400 focus:bg-white focus:outline-none dark:border-[#24344d] dark:bg-[#091020] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:border-cyan-500"
                    />
                </div>

                {{-- Open Tabs List --}}
                <div class="max-h-56 space-y-0.5 overflow-y-auto pr-0.5">
                    <template x-for="tab in filteredTabs()" :key="'dd-' + tab.key">
                        <div
                            class="flex items-center gap-1 rounded-lg px-2 py-1.5 text-xs transition"
                            :class="tab.key === activeKey
                                ? 'bg-sky-50 font-bold text-sky-800 dark:bg-cyan-500/15 dark:text-cyan-300'
                                : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800/80'"
                        >
                            <button
                                type="button"
                                @click="if (confirmDiscardIfDirty()) { navigate(tab.url); open = false; }"
                                class="flex min-w-0 flex-1 items-center gap-1.5 text-left"
                            >
                                <span
                                    class="h-1.5 w-1.5 shrink-0 rounded-full"
                                    :class="tab.pinned ? 'bg-amber-400' : (tab.key === activeKey ? 'bg-sky-500 dark:bg-cyan-400' : 'bg-slate-300 dark:bg-slate-600')"
                                ></span>
                                <span class="truncate" x-text="tab.title"></span>
                            </button>

                            <button
                                x-show="!isLockedPinKey(tab.key)"
                                type="button"
                                @click="togglePin(tab.key)"
                                class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-[11px] transition hover:bg-amber-100 hover:text-amber-700 dark:hover:bg-amber-500/20 dark:hover:text-amber-300"
                                :class="tab.pinned ? 'text-amber-500 dark:text-amber-400' : 'text-slate-400 dark:text-slate-500'"
                                :title="tab.pinned ? 'Lepas pin tab' : 'Pin tab'"
                                :aria-label="tab.pinned ? 'Lepas pin tab ' + tab.title : 'Pin tab ' + tab.title"
                            >
                                <svg class="h-3 w-3" viewBox="0 0 24 24" :fill="tab.pinned ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 3H8l1 6-3 3v2h5v7l1 1 1-1v-7h5v-2l-3-3 1-6Z" />
                                </svg>
                            </button>

                            <button
                                x-show="!tab.pinned"
                                type="button"
                                @click="closeTab(tab.key)"
                                class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-slate-400 transition hover:bg-rose-100 hover:text-rose-700 dark:text-slate-500 dark:hover:bg-rose-500/20 dark:hover:text-rose-300"
                                title="Tutup tab"
                                :aria-label="'Tutup tab ' + tab.title"
                            >
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Undo & Bulk Actions --}}
                <div class="mt-1.5 space-y-0.5 border-t border-slate-100 pt-1.5 dark:border-[#1e2d45]">
                    <button
                        x-show="closedTabs.length > 0"
                        type="button"
                        @click="reopenLastClosedTab(); open = false"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-sky-700 hover:bg-sky-50 dark:text-cyan-300 dark:hover:bg-cyan-500/15"
                    >
                        <span class="truncate" x-text="'Buka lagi: ' + (closedTabs[0]?.title || 'Tab')"></span>
                        <span class="shrink-0 font-mono text-[10px] opacity-75">Alt+Shift+T</span>
                    </button>

                    <button
                        x-show="hasOtherClosableTabs()"
                        type="button"
                        @click="closeOtherTabs(); open = false"
                        class="block w-full rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        Tutup tab lain
                    </button>
                    <button
                        x-show="unpinnedCount() > 0"
                        type="button"
                        @click="closeAllTabs(); open = false"
                        class="block w-full rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                    >
                        Tutup semua tab
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Right-Click Tab Context Menu --}}
    <div
        x-cloak
        x-show="contextMenu.open"
        @click.stop
        :style="`left: ${contextMenu.x}px; top: ${contextMenu.y}px;`"
        class="fixed z-50 w-56 rounded-xl border border-slate-200 bg-white p-1.5 text-left text-xs shadow-2xl dark:border-[#24344d] dark:bg-[#0f1729]"
        role="menu"
    >
        <template x-if="contextTab()">
            <div class="space-y-0.5">
                <div class="border-b border-slate-100 px-2.5 py-1.5 text-[11px] font-bold text-slate-500 dark:border-[#1e2d45] dark:text-slate-400">
                    <span class="block truncate" x-text="contextTab().title"></span>
                </div>

                <button
                    type="button"
                    @click="reloadTab(contextTab().key); closeContextMenu()"
                    class="block w-full rounded-lg px-2.5 py-1.5 text-left font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Muat ulang tab
                </button>

                <button
                    x-show="!isLockedPinKey(contextTab().key)"
                    type="button"
                    @click="togglePin(contextTab().key); closeContextMenu()"
                    class="block w-full rounded-lg px-2.5 py-1.5 text-left font-medium text-amber-700 hover:bg-amber-50 dark:text-amber-300 dark:hover:bg-amber-500/15"
                    x-text="contextTab().pinned ? 'Lepas pin tab' : 'Pin tab (kunci)'"
                ></button>

                <div x-show="!isLockedPinKey(contextTab().key)" class="flex gap-1 px-1 py-0.5">
                    <button
                        type="button"
                        :disabled="!canMoveLeft(contextTab())"
                        @click="moveTab(contextTab().key, -1); closeContextMenu()"
                        class="flex-1 rounded-lg border border-slate-200 px-2 py-1 text-center font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-35 dark:border-[#24344d] dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        &larr; Geser kiri
                    </button>
                    <button
                        type="button"
                        :disabled="!canMoveRight(contextTab())"
                        @click="moveTab(contextTab().key, 1); closeContextMenu()"
                        class="flex-1 rounded-lg border border-slate-200 px-2 py-1 text-center font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-35 dark:border-[#24344d] dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        Geser kanan &rarr;
                    </button>
                </div>

                <div class="my-1 border-t border-slate-100 dark:border-[#1e2d45]"></div>

                <button
                    x-show="!contextTab().pinned"
                    type="button"
                    @click="closeTab(contextTab().key); closeContextMenu()"
                    class="block w-full rounded-lg px-2.5 py-1.5 text-left font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700 dark:text-slate-200 dark:hover:bg-rose-500/15 dark:hover:text-rose-300"
                >
                    Tutup tab ini
                </button>

                <button
                    x-show="contextHasRightTabs()"
                    type="button"
                    @click="closeTabsToRight(contextTab().key); closeContextMenu()"
                    class="block w-full rounded-lg px-2.5 py-1.5 text-left font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Tutup tab di kanan
                </button>

                <button
                    x-show="hasOtherClosableTabs(contextTab().key)"
                    type="button"
                    @click="closeOtherTabs(contextTab().key); closeContextMenu()"
                    class="block w-full rounded-lg px-2.5 py-1.5 text-left font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Tutup tab lain
                </button>
            </div>
        </template>
    </div>
</div>
