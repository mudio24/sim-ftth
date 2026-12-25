function initSimftthPwa() {
    if (window.__simftthPwaInitialized) {
        return;
    }

    window.__simftthPwaInitialized = true;
    window.__simftthDeferredInstallPrompt = null;

    const isStandalone =
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;

    window.__simftthIsStandalone = isStandalone;

    if ('serviceWorker' in navigator) {
        const isLocalhost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
        if (window.isSecureContext || isLocalhost) {
            const registerSw = () => {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
                    // Ignore SW registration failure silently in restricted environments.
                });
            };

            if (document.readyState === 'complete') {
                registerSw();
            } else {
                window.addEventListener('load', registerSw, { once: true });
            }
        }
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        window.__simftthDeferredInstallPrompt = event;
        window.dispatchEvent(new CustomEvent('simftth:pwa-install-available', { detail: { canInstall: true } }));
    });

    window.addEventListener('appinstalled', () => {
        window.__simftthDeferredInstallPrompt = null;
        window.__simftthIsStandalone = true;
        window.dispatchEvent(new CustomEvent('simftth:pwa-installed'));
    });

    window.__simftthTriggerPwaInstall = async () => {
        const promptEvent = window.__simftthDeferredInstallPrompt;
        if (!promptEvent) {
            return false;
        }

        promptEvent.prompt();
        const result = await promptEvent.userChoice.catch(() => null);
        window.__simftthDeferredInstallPrompt = null;
        window.dispatchEvent(new CustomEvent('simftth:pwa-install-available', { detail: { canInstall: false } }));

        return result?.outcome === 'accepted';
    };
}

function registerPwaAlpineComponent() {
    if (!window.Alpine || window.__simftthPwaAlpineRegistered) {
        return;
    }

    window.__simftthPwaAlpineRegistered = true;

    window.Alpine.data('simftthPwaBanner', () => ({
        canInstall: Boolean(window.__simftthDeferredInstallPrompt) && !window.__simftthIsStandalone,
        installed: Boolean(window.__simftthIsStandalone),
        showManualHint: false,
        dismissed: false,
        init() {
            try {
                this.dismissed = localStorage.getItem('simftth-pwa-dismissed') === '1';
            } catch {
                this.dismissed = false;
            }

            window.addEventListener('simftth:pwa-install-available', (event) => {
                this.canInstall = Boolean(event.detail?.canInstall) && !this.installed;
            });
            window.addEventListener('simftth:pwa-installed', () => {
                this.installed = true;
                this.canInstall = false;
                this.showManualHint = false;
            });
        },
        async install() {
            const triggered = await window.__simftthTriggerPwaInstall?.();
            if (!triggered) {
                this.showManualHint = !this.showManualHint;
            }
        },
        dismiss() {
            this.dismissed = true;
            try {
                localStorage.setItem('simftth-pwa-dismissed', '1');
            } catch {
                // Ignore storage quota issues.
            }
        },
    }));
}

initSimftthPwa();
document.addEventListener('alpine:init', registerPwaAlpineComponent);
document.addEventListener('livewire:init', registerPwaAlpineComponent);
registerPwaAlpineComponent();
