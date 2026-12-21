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
        activeKey: 'dashboard',
        draggingKey: null,
        dragOverKey: null,
        canScrollLeft: false,
        canScrollRight: false,
        _navigatedHandler: null,
        _urlChangedHandler: null,

        init() {
            this.loadTabs();
            this.syncFromMain();

            this._navigatedHandler = () => {
                this.syncFromMain();
                this.$nextTick(() => this.scrollActiveIntoView());
            };
            this._urlChangedHandler = () => this.syncActiveUrl();

            document.addEventListener('livewire:navigated', this._navigatedHandler);
            window.addEventListener('simftth-url-changed', this._urlChangedHandler);
            window.addEventListener('popstate', this._urlChangedHandler);

            this.$nextTick(() => {
                this.scrollActiveIntoView();
                this.updateScrollButtons();
            });
        },

        destroy() {
            if (this._navigatedHandler) {
                document.removeEventListener('livewire:navigated', this._navigatedHandler);
            }
            if (this._urlChangedHandler) {
                window.removeEventListener('simftth-url-changed', this._urlChangedHandler);
                window.removeEventListener('popstate', this._urlChangedHandler);
            }
        },

        loadTabs() {
            let loaded = [];
            try {
                const raw = localStorage.getItem(this.storageKey);
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    loaded = parsed.filter((t) => t && typeof t.key === 'string' && typeof t.url === 'string' && this.isSameOrigin(t.url));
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
                    pinned: true,
                    lastActive: Date.now(),
                });
            }

            // Ensure dashboard is always first and pinned
            this.tabs = loaded
                .map((t) => (t.key === 'dashboard' ? { ...t, pinned: true } : t))
                .sort((a, b) => (a.pinned === b.pinned ? 0 : a.pinned ? -1 : 1))
                .slice(0, this.maxTabs);
        },

        saveTabs() {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.tabs));
            } catch {
                // Ignore storage quota errors
            }
        },

        syncFromMain() {
            const main = document.querySelector('main[data-tab-key]');
            if (!main) {
                return;
            }

            const key = main.dataset.tabKey || 'dashboard';
            const title = (main.dataset.tabTitle || 'Halaman').trim();
            const url = window.location.href;
            const path = this.normalizePath(url);
            const pinned = main.dataset.tabPinned === 'true' || key === 'dashboard';

            const existingIndex = this.tabs.findIndex((t) => t.key === key);
            if (existingIndex !== -1) {
                this.tabs[existingIndex] = {
                    ...this.tabs[existingIndex],
                    title,
                    url,
                    path,
                    pinned,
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
                    this.tabs.splice(evictCandidates[0].idx, 1);
                }

                this.tabs.push({
                    key,
                    title,
                    url,
                    path,
                    pinned,
                    lastActive: Date.now(),
                });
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
            this.saveTabs();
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
            this.navigate(tab.url);
        },

        onDragStart(event, tab) {
            if (tab.pinned) {
                event.preventDefault();
                return;
            }
            this.draggingKey = tab.key;
            this.dragOverKey = null;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', tab.key);
            }
        },

        onDragOver(event, targetTab) {
            if (!this.draggingKey || targetTab.pinned || this.draggingKey === targetTab.key) {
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

            if (!sourceKey || targetTab.pinned || sourceKey === targetTab.key) {
                return;
            }

            const fromIdx = this.tabs.findIndex((t) => t.key === sourceKey);
            const toIdx = this.tabs.findIndex((t) => t.key === targetTab.key);
            if (fromIdx === -1 || toIdx === -1 || this.tabs[fromIdx].pinned) {
                return;
            }

            const [moved] = this.tabs.splice(fromIdx, 1);
            const minIndex = this.tabs[0]?.pinned ? 1 : 0;
            const safeIndex = Math.max(minIndex, toIdx);
            this.tabs.splice(safeIndex, 0, moved);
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

            const wasActive = key === this.activeKey;
            this.tabs.splice(idx, 1);
            this.saveTabs();

            if (wasActive) {
                const fallback = this.tabs[idx] || this.tabs[idx - 1] || this.tabs[0];
                if (fallback) {
                    this.navigate(fallback.url);
                }
            }

            this.$nextTick(() => this.updateScrollButtons());
        },

        closeOtherTabs() {
            const keep = this.tabs.filter((t) => t.pinned || t.key === this.activeKey);
            this.tabs = keep;
            this.saveTabs();
            this.$nextTick(() => this.updateScrollButtons());
        },

        closeAllTabs() {
            const pinned = this.tabs.filter((t) => t.pinned);
            this.tabs = pinned;
            this.saveTabs();
            if (pinned[0] && this.activeKey !== pinned[0].key) {
                this.navigate(pinned[0].url);
            }
            this.$nextTick(() => this.updateScrollButtons());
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
