function registerWorkspaceTabs() {
    if (!window.Alpine || window.__simftthWorkspaceTabsRegistered) {
        return;
    }

    window.__simftthWorkspaceTabsRegistered = true;

    // Dispatch event when Livewire updates URL query params via history.replaceState
    if (!window.__simftthHistoryPatched && window.history && typeof window.history.replaceState === 'function') {
        const originalReplaceState = window.history.replaceState.bind(window.history);
        window.history.replaceState = function (...args) {
            const result = originalReplaceState(...args);
            window.dispatchEvent(new CustomEvent('simftth-url-changed'));
            return result;
        };
        window.__simftthHistoryPatched = true;
    }

    window.Alpine.data('simftthWorkspaceTabs', ({ storageKey, dashboardUrl, maxTabs = 10 }) => ({
        storageKey,
        dashboardUrl,
        maxTabs,
        tabs: [],
        closedTabs: [],
        activeKey: 'dashboard',
        dirtyKey: null,
        draggingKey: null,
        dragOverKey: null,
        canScrollLeft: false,
        canScrollRight: false,
        switcherSearch: '',
        contextMenu: {
            open: false,
            x: 0,
            y: 0,
            key: null,
        },
        _navigatedHandler: null,
        _urlChangedHandler: null,
        _storageHandler: null,
        _formInputHandler: null,
        _keydownHandler: null,
        _outsideClickHandler: null,

        init() {
            this.loadTabs();
            this.loadClosedTabs();
            this.syncFromMain();

            this._navigatedHandler = () => {
                this.dirtyKey = null;
                this.closeContextMenu();
                this.syncFromMain();
                this.$nextTick(() => this.scrollActiveIntoView());
            };
            this._urlChangedHandler = () => this.syncActiveUrl();
            this._storageHandler = (event) => {
                if (event.key === this.storageKey) {
                    this.loadTabs();
                    this.$nextTick(() => this.updateScrollButtons());
                } else if (event.key === this.closedStorageKey()) {
                    this.loadClosedTabs();
                }
            };
            this._formInputHandler = (event) => {
                const target = event.target;
                if (!(target instanceof HTMLElement)) {
                    return;
                }
                const form = target.closest('main[data-tab-key] form');
                if (!form) {
                    return;
                }
                // Only mark tabs dirty for mutating Wire forms, not index/map filter boxes
                const isMutatingForm = Array.from(form.attributes).some(
                    (attr) => attr.name === 'wire:submit' || attr.name.startsWith('wire:submit.')
                );
                if (isMutatingForm) {
                    this.dirtyKey = this.activeKey;
                }
            };
            this._keydownHandler = (event) => {
                if (event.key === 'Escape' && this.contextMenu.open) {
                    this.closeContextMenu();
                    return;
                }
                const tag = event.target?.tagName?.toLowerCase();
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
                    return;
                }
                if (event.altKey && !event.ctrlKey && !event.metaKey) {
                    if (event.shiftKey && event.key.toLowerCase() === 't') {
                        event.preventDefault();
                        this.reopenLastClosedTab();
                    } else if (!event.shiftKey && event.key.toLowerCase() === 'w') {
                        const active = this.tabs.find((t) => t.key === this.activeKey);
                        if (active && !active.pinned) {
                            event.preventDefault();
                            this.closeTab(active.key);
                        }
                    }
                }
            };
            this._outsideClickHandler = () => {
                if (this.contextMenu.open) {
                    this.closeContextMenu();
                }
            };

            document.addEventListener('livewire:navigated', this._navigatedHandler);
            document.addEventListener('input', this._formInputHandler, true);
            document.addEventListener('change', this._formInputHandler, true);
            document.addEventListener('keydown', this._keydownHandler);
            document.addEventListener('click', this._outsideClickHandler);
            window.addEventListener('simftth-url-changed', this._urlChangedHandler);
            window.addEventListener('popstate', this._urlChangedHandler);
            window.addEventListener('storage', this._storageHandler);

            this.$nextTick(() => {
                this.scrollActiveIntoView();
                this.updateScrollButtons();
            });
        },

        destroy() {
            if (this._navigatedHandler) {
                document.removeEventListener('livewire:navigated', this._navigatedHandler);
            }
            if (this._formInputHandler) {
                document.removeEventListener('input', this._formInputHandler, true);
                document.removeEventListener('change', this._formInputHandler, true);
            }
            if (this._keydownHandler) {
                document.removeEventListener('keydown', this._keydownHandler);
            }
            if (this._outsideClickHandler) {
                document.removeEventListener('click', this._outsideClickHandler);
            }
            if (this._urlChangedHandler) {
                window.removeEventListener('simftth-url-changed', this._urlChangedHandler);
                window.removeEventListener('popstate', this._urlChangedHandler);
            }
            if (this._storageHandler) {
                window.removeEventListener('storage', this._storageHandler);
            }
        },

        closedStorageKey() {
            return `${this.storageKey}:closed`;
        },

        isLockedPinKey(key) {
            return key === 'dashboard';
        },

        detectTypeFromKey(key, path) {
            if (key === 'dashboard') return 'dashboard';
            if (key.startsWith('odps.map')) return 'map';
            if (key === 'profile' || key === 'settings.index') return 'settings';
            if (key.endsWith('.index')) return 'list';
            if (key.endsWith('.create') || path.endsWith('/create')) return 'create';
            if (path.endsWith('/edit') || path.endsWith('/connection') || path.endsWith('/reset-password') || path.endsWith('/ports')) {
                return 'edit';
            }
            return 'detail';
        },

        sortTabsPinnedFirst(list) {
            const dashboard = list.filter((t) => this.isLockedPinKey(t.key));
            const pinnedOthers = list.filter((t) => !this.isLockedPinKey(t.key) && t.pinned);
            const unpinned = list.filter((t) => !this.isLockedPinKey(t.key) && !t.pinned);
            return [...dashboard, ...pinnedOthers, ...unpinned];
        },

        loadTabs() {
            let loaded = [];
            try {
                const raw = localStorage.getItem(this.storageKey);
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    loaded = parsed
                        .filter((t) => t && typeof t.key === 'string' && typeof t.url === 'string' && this.isSameOrigin(t.url))
                        .map((t) => {
                            const path = t.path || this.normalizePath(t.url);
                            const locked = this.isLockedPinKey(t.key);
                            return {
                                ...t,
                                path,
                                type: t.type || this.detectTypeFromKey(t.key, path),
                                lockedPin: locked,
                                pinned: locked || Boolean(t.pinned),
                                lastActive: t.lastActive || Date.now(),
                            };
                        });
                }
            } catch {
                loaded = [];
            }

            if (!loaded.some((t) => t.key === 'dashboard') && this.dashboardUrl) {
                loaded.unshift({
                    key: 'dashboard',
                    title: 'Dashboard',
                    url: this.dashboardUrl,
                    path: this.normalizePath(this.dashboardUrl),
                    type: 'dashboard',
                    lockedPin: true,
                    pinned: true,
                    lastActive: Date.now(),
                });
            }

            this.tabs = this.sortTabsPinnedFirst(loaded).slice(0, this.maxTabs);
        },

        saveTabs() {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.tabs));
            } catch {
                // Ignore storage quota errors
            }
        },

        loadClosedTabs() {
            try {
                const raw = localStorage.getItem(this.closedStorageKey());
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    this.closedTabs = parsed
                        .filter((t) => t && typeof t.key === 'string' && typeof t.url === 'string' && this.isSameOrigin(t.url))
                        .slice(0, 10);
                    return;
                }
            } catch {
                // Ignore invalid closed tab history
            }
            this.closedTabs = [];
        },

        saveClosedTabs() {
            try {
                localStorage.setItem(this.closedStorageKey(), JSON.stringify(this.closedTabs.slice(0, 10)));
            } catch {
                // Ignore storage quota errors
            }
        },

        recordClosedTabs(removedTabs) {
            const list = (Array.isArray(removedTabs) ? removedTabs : [removedTabs])
                .filter((t) => t && !this.isLockedPinKey(t.key));
            if (list.length === 0) {
                return;
            }
            let history = [...this.closedTabs];
            list.forEach((t) => {
                history = history.filter((entry) => entry.key !== t.key);
                history.unshift({
                    key: t.key,
                    title: t.title,
                    url: t.url,
                    path: t.path,
                    type: t.type || 'detail',
                    closedAt: Date.now(),
                });
            });
            this.closedTabs = history.slice(0, 10);
            this.saveClosedTabs();
        },

        syncFromMain() {
            const errorMain = document.querySelector('main[data-tab-error]');
            if (errorMain) {
                const errorPath = this.normalizePath(window.location.href);
                const beforeCount = this.tabs.length;
                this.tabs = this.tabs.filter((t) => t.lockedPin || t.path !== errorPath);
                if (this.tabs.length !== beforeCount) {
                    this.saveTabs();
                }
                return;
            }

            const main = document.querySelector('main[data-tab-key]');
            if (!main) {
                return;
            }

            const key = main.dataset.tabKey || 'dashboard';
            const title = (main.dataset.tabTitle || 'Halaman').trim();
            const url = window.location.href;
            const path = this.normalizePath(url);
            const type = main.dataset.tabType || this.detectTypeFromKey(key, path);
            const lockedPin = main.dataset.tabPinned === 'true' || this.isLockedPinKey(key);

            // If user reopened a previously closed tab via navigation, remove from closedTabs history
            if (this.closedTabs.some((t) => t.key === key)) {
                this.closedTabs = this.closedTabs.filter((t) => t.key !== key);
                this.saveClosedTabs();
            }

            const existingIndex = this.tabs.findIndex((t) => t.key === key);
            if (existingIndex !== -1) {
                const existing = this.tabs[existingIndex];
                this.tabs[existingIndex] = {
                    ...existing,
                    title,
                    url,
                    path,
                    type,
                    lockedPin,
                    pinned: lockedPin || Boolean(existing.pinned),
                    lastActive: Date.now(),
                };
            } else {
                // Evict oldest unpinned inactive tab when full
                while (this.tabs.length >= this.maxTabs) {
                    const evictCandidates = this.tabs
                        .map((tab, idx) => ({ tab, idx }))
                        .filter(({ tab }) => !tab.pinned && tab.key !== key);
                    if (evictCandidates.length === 0) {
                        break;
                    }
                    evictCandidates.sort((a, b) => (a.tab.lastActive || 0) - (b.tab.lastActive || 0));
                    const [evicted] = this.tabs.splice(evictCandidates[0].idx, 1);
                    this.recordClosedTabs(evicted);
                }

                this.tabs.push({
                    key,
                    title,
                    url,
                    path,
                    type,
                    lockedPin,
                    pinned: lockedPin,
                    lastActive: Date.now(),
                });
                this.tabs = this.sortTabsPinnedFirst(this.tabs);
            }

            this.activeKey = key;
            this.saveTabs();
            this.$nextTick(() => this.updateScrollButtons());
        },

        syncActiveUrl() {
            const currentUrl = window.location.href;
            const currentPath = this.normalizePath(currentUrl);
            const active = this.tabs.find((t) => t.key === this.activeKey);
            if (!active || active.path !== currentPath || active.url === currentUrl) {
                return;
            }
            active.url = currentUrl;
            active.lastActive = Date.now();
            if (active.key.startsWith('odps.map:')) {
                const layer = new URL(currentUrl).searchParams.get('layerFilter') || 'all';
                active.title = layer === 'odps'
                    ? 'Peta Khusus ODP'
                    : (layer === 'customers' ? 'Peta Khusus Pelanggan' : 'Peta jaringan ODP & Pelanggan');
            }
            this.saveTabs();
        },

        confirmDiscardIfDirty(targetKey = this.activeKey) {
            if (!this.dirtyKey || this.dirtyKey !== targetKey) {
                return true;
            }
            const ok = window.confirm('Perubahan pada formulir di tab ini belum disimpan. Tetap lanjut dan abaikan perubahan?');
            if (ok) {
                this.dirtyKey = null;
            }
            return ok;
        },

        handleTabClick(event, tab) {
            // Allow Ctrl/Cmd/Shift/Middle click to open in a new browser tab
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }
            event.preventDefault();
            if (this.draggingKey) {
                return;
            }
            if (tab.key === this.activeKey && window.location.href === tab.url) {
                return;
            }
            if (!this.confirmDiscardIfDirty()) {
                return;
            }
            this.navigate(tab.url);
        },

        reloadTab(key) {
            const tab = this.tabs.find((t) => t.key === key);
            if (!tab) {
                return;
            }
            if (key === this.activeKey && !this.confirmDiscardIfDirty(key)) {
                return;
            }
            this.navigate(tab.url);
        },

        togglePin(key) {
            const idx = this.tabs.findIndex((t) => t.key === key);
            if (idx === -1 || this.isLockedPinKey(key)) {
                return;
            }
            this.tabs[idx].pinned = !this.tabs[idx].pinned;
            this.tabs = this.sortTabsPinnedFirst(this.tabs);
            this.saveTabs();
            this.$nextTick(() => {
                this.scrollActiveIntoView();
                this.updateScrollButtons();
            });
        },

        moveTab(key, delta) {
            const idx = this.tabs.findIndex((t) => t.key === key);
            if (idx === -1 || this.isLockedPinKey(key)) {
                return;
            }
            const tab = this.tabs[idx];
            const lockedOffset = this.tabs.filter((t) => this.isLockedPinKey(t.key)).length;
            const pinnedCount = this.tabs.filter((t) => t.pinned).length;
            const minIndex = tab.pinned ? lockedOffset : pinnedCount;
            const maxIndex = tab.pinned ? Math.max(minIndex, pinnedCount - 1) : this.tabs.length - 1;
            const targetIdx = Math.max(minIndex, Math.min(maxIndex, idx + delta));
            if (targetIdx === idx) {
                return;
            }
            const [moved] = this.tabs.splice(idx, 1);
            this.tabs.splice(targetIdx, 0, moved);
            this.saveTabs();
            this.$nextTick(() => {
                this.scrollActiveIntoView();
                this.updateScrollButtons();
            });
        },

        canMoveLeft(tab) {
            if (!tab || this.isLockedPinKey(tab.key)) {
                return false;
            }
            const idx = this.tabs.findIndex((t) => t.key === tab.key);
            const lockedOffset = this.tabs.filter((t) => this.isLockedPinKey(t.key)).length;
            const pinnedCount = this.tabs.filter((t) => t.pinned).length;
            const minIndex = tab.pinned ? lockedOffset : pinnedCount;
            return idx > minIndex;
        },

        canMoveRight(tab) {
            if (!tab || this.isLockedPinKey(tab.key)) {
                return false;
            }
            const idx = this.tabs.findIndex((t) => t.key === tab.key);
            const pinnedCount = this.tabs.filter((t) => t.pinned).length;
            const maxIndex = tab.pinned ? pinnedCount - 1 : this.tabs.length - 1;
            return idx !== -1 && idx < maxIndex;
        },

        onDragStart(event, tab) {
            if (this.isLockedPinKey(tab.key)) {
                event.preventDefault();
                return;
            }
            this.closeContextMenu();
            this.draggingKey = tab.key;
            this.dragOverKey = null;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', tab.key);
            }
        },

        onDragOver(event, targetTab) {
            if (!this.draggingKey || this.isLockedPinKey(targetTab.key) || this.draggingKey === targetTab.key) {
                return;
            }
            const sourceTab = this.tabs.find((t) => t.key === this.draggingKey);
            if (!sourceTab || Boolean(sourceTab.pinned) !== Boolean(targetTab.pinned)) {
                return;
            }
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            this.dragOverKey = targetTab.key;
        },

        onDragLeave(targetTab) {
            if (this.dragOverKey === targetTab.key) {
                this.dragOverKey = null;
            }
        },

        onDrop(event, targetTab) {
            event.preventDefault();
            const sourceKey = this.draggingKey || event.dataTransfer?.getData('text/plain');
            this.dragOverKey = null;
            this.draggingKey = null;

            if (!sourceKey || this.isLockedPinKey(targetTab.key) || sourceKey === targetTab.key) {
                return;
            }

            const fromIdx = this.tabs.findIndex((t) => t.key === sourceKey);
            const toIdx = this.tabs.findIndex((t) => t.key === targetTab.key);
            if (fromIdx === -1 || toIdx === -1 || this.isLockedPinKey(sourceKey)) {
                return;
            }
            if (Boolean(this.tabs[fromIdx].pinned) !== Boolean(this.tabs[toIdx].pinned)) {
                return;
            }

            const [moved] = this.tabs.splice(fromIdx, 1);
            this.tabs.splice(toIdx, 0, moved);
            this.saveTabs();
            this.$nextTick(() => this.updateScrollButtons());
        },

        onDragEnd() {
            this.draggingKey = null;
            this.dragOverKey = null;
        },

        closeTab(key) {
            const idx = this.tabs.findIndex((t) => t.key === key);
            if (idx === -1 || this.tabs[idx].pinned) {
                return;
            }
            if (key === this.activeKey && !this.confirmDiscardIfDirty(key)) {
                return;
            }

            const wasActive = key === this.activeKey;
            const [removed] = this.tabs.splice(idx, 1);
            this.recordClosedTabs(removed);
            this.saveTabs();

            if (wasActive) {
                const fallback = this.tabs[idx] || this.tabs[idx - 1] || this.tabs[0];
                if (fallback) {
                    this.navigate(fallback.url);
                }
            }

            this.$nextTick(() => this.updateScrollButtons());
        },

        closeTabsToRight(key) {
            const idx = this.tabs.findIndex((t) => t.key === key);
            if (idx === -1) {
                return;
            }
            const rightTabs = this.tabs.slice(idx + 1).filter((t) => !t.pinned);
            if (rightTabs.length === 0) {
                return;
            }
            const activeWillClose = rightTabs.some((t) => t.key === this.activeKey);
            if (activeWillClose && !this.confirmDiscardIfDirty()) {
                return;
            }

            const removeKeys = new Set(rightTabs.map((t) => t.key));
            this.tabs = this.tabs.filter((t) => !removeKeys.has(t.key));
            this.recordClosedTabs(rightTabs);
            this.saveTabs();

            if (activeWillClose) {
                this.navigate(this.tabs[idx].url);
            }
            this.$nextTick(() => this.updateScrollButtons());
        },

        closeOtherTabs(keepKey = this.activeKey) {
            const removed = this.tabs.filter((t) => !t.pinned && t.key !== keepKey);
            if (removed.length === 0) {
                return;
            }
            const activeWillClose = removed.some((t) => t.key === this.activeKey);
            if (activeWillClose && !this.confirmDiscardIfDirty()) {
                return;
            }

            this.tabs = this.tabs.filter((t) => t.pinned || t.key === keepKey);
            this.recordClosedTabs(removed);
            this.saveTabs();

            if (activeWillClose) {
                const target = this.tabs.find((t) => t.key === keepKey) || this.tabs[0];
                if (target) {
                    this.navigate(target.url);
                }
            }
            this.$nextTick(() => this.updateScrollButtons());
        },

        closeAllTabs() {
            const removed = this.tabs.filter((t) => !t.pinned);
            if (removed.length === 0) {
                return;
            }
            const activeWillClose = removed.some((t) => t.key === this.activeKey);
            if (activeWillClose && !this.confirmDiscardIfDirty()) {
                return;
            }

            const pinned = this.tabs.filter((t) => t.pinned);
            this.tabs = pinned;
            this.recordClosedTabs(removed);
            this.saveTabs();
            if (pinned[0] && this.activeKey !== pinned[0].key) {
                this.navigate(pinned[0].url);
            }
            this.$nextTick(() => this.updateScrollButtons());
        },

        reopenLastClosedTab() {
            if (this.closedTabs.length === 0) {
                return;
            }
            this.reopenClosedTab(this.closedTabs[0].key);
        },

        reopenClosedTab(key) {
            const idx = this.closedTabs.findIndex((t) => t.key === key);
            if (idx === -1) {
                return;
            }
            if (!this.confirmDiscardIfDirty()) {
                return;
            }
            const [item] = this.closedTabs.splice(idx, 1);
            this.saveClosedTabs();
            this.navigate(item.url);
        },

        openContextMenu(event, tab) {
            const menuWidth = 224;
            const menuHeight = 290;
            const x = Math.max(8, Math.min(event.clientX, window.innerWidth - menuWidth - 8));
            const y = Math.max(8, Math.min(event.clientY, window.innerHeight - menuHeight - 8));
            this.contextMenu = {
                open: true,
                x,
                y,
                key: tab.key,
            };
        },

        closeContextMenu() {
            if (this.contextMenu.open) {
                this.contextMenu.open = false;
                this.contextMenu.key = null;
            }
        },

        contextTab() {
            return this.tabs.find((t) => t.key === this.contextMenu.key) || null;
        },

        contextHasRightTabs() {
            if (!this.contextMenu.key) {
                return false;
            }
            const idx = this.tabs.findIndex((t) => t.key === this.contextMenu.key);
            return idx !== -1 && this.tabs.slice(idx + 1).some((t) => !t.pinned);
        },

        filteredTabs() {
            const q = (this.switcherSearch || '').trim().toLowerCase();
            if (!q) {
                return this.tabs;
            }
            return this.tabs.filter((t) => (t.title || '').toLowerCase().includes(q));
        },

        unpinnedCount() {
            return this.tabs.filter((t) => !t.pinned).length;
        },

        hasOtherClosableTabs(refKey = this.activeKey) {
            return this.tabs.some((t) => !t.pinned && t.key !== refKey);
        },

        navigate(url) {
            if (!this.isSameOrigin(url)) {
                return;
            }
            if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                window.Livewire.navigate(url);
            } else {
                window.location.href = url;
            }
        },

        scrollTabs(delta) {
            const strip = this.$refs.strip;
            if (strip) {
                strip.scrollBy({ left: delta, behavior: 'smooth' });
            }
        },

        scrollActiveIntoView() {
            const strip = this.$refs.strip;
            if (!strip) {
                return;
            }
            const activeEl = strip.querySelector(`[data-tab-chip="${CSS.escape(this.activeKey)}"]`);
            if (activeEl && typeof activeEl.scrollIntoView === 'function') {
                activeEl.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
            }
            this.updateScrollButtons();
        },

        updateScrollButtons() {
            const strip = this.$refs.strip;
            if (!strip) {
                this.canScrollLeft = false;
                this.canScrollRight = false;
                return;
            }
            this.canScrollLeft = strip.scrollLeft > 4;
            this.canScrollRight = strip.scrollLeft + strip.clientWidth < strip.scrollWidth - 4;
        },

        normalizePath(rawUrl) {
            try {
                return new URL(rawUrl, window.location.origin).pathname;
            } catch {
                return '';
            }
        },

        isSameOrigin(rawUrl) {
            try {
                return new URL(rawUrl, window.location.origin).origin === window.location.origin;
            } catch {
                return false;
            }
        },
    }));
}

document.addEventListener('alpine:init', registerWorkspaceTabs);
document.addEventListener('livewire:init', registerWorkspaceTabs);
registerWorkspaceTabs();
