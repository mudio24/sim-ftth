<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.toasts.push({
                id,
                type: detail.type ?? 'success',
                message: detail.message ?? ''
            });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2.5 px-4 sm:px-0"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition
            class="pointer-events-auto flex items-start justify-between gap-3 overflow-hidden rounded-2xl border px-4 py-3 text-sm font-medium shadow-xl backdrop-blur-md"
            :class="toast.type === 'error'
                ? 'border-orange-400/50 bg-gradient-to-r from-orange-600/95 to-rose-600/95 text-white'
                : 'border-cyan-400/40 bg-gradient-to-r from-blue-600/95 to-cyan-600/95 text-white'"
            :role="toast.type === 'error' ? 'alert' : 'status'"
        >
            <span x-text="toast.message"></span>
            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 rounded-lg px-1.5 py-0.5 text-xs opacity-80 hover:opacity-100"
                aria-label="Tutup notifikasi"
            >
                &times;
            </button>
        </div>
    </template>
</div>
