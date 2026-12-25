import './bootstrap';
import './charts';
import './map';
import './pwa';
import './workspace-tabs';

function registerActionMenu() {
    if (!window.Alpine || window.__simftthActionMenuRegistered) {
        return;
    }

    window.__simftthActionMenuRegistered = true;

    window.Alpine.data('simftthActionMenu', () => ({
        open: false,
        top: 0,
        left: 0,
        _scrollHandler: null,
        init() {
            this._scrollHandler = () => {
                if (this.open) {
                    this.close();
                }
            };
            window.addEventListener('scroll', this._scrollHandler, true);
        },
        destroy() {
            if (this._scrollHandler) {
                window.removeEventListener('scroll', this._scrollHandler, true);
            }
        },
        toggle() {
            if (this.open) {
                this.close();
                return;
            }
            this.open = true;
            this.$nextTick(() => this.reposition());
        },
        reposition() {
            const btn = this.$refs.trigger;
            const menu = this.$refs.menu;
            if (!btn || !menu) {
                return;
            }
            const rect = btn.getBoundingClientRect();
            const menuWidth = menu.offsetWidth || 192;
            const menuHeight = menu.offsetHeight || 160;
            const gap = 6;
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < menuHeight + 16 && rect.top > menuHeight + 16;

            this.top = Math.max(12, openUp ? rect.top - menuHeight - gap : rect.bottom + gap);
            this.left = Math.min(
                Math.max(12, rect.right - menuWidth),
                window.innerWidth - menuWidth - 12,
            );
        },
        close() {
            this.open = false;
        },
    }));
}

document.addEventListener('alpine:init', registerActionMenu);
document.addEventListener('livewire:init', registerActionMenu);
registerActionMenu();
