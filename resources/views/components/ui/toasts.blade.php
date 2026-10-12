{{--
    The one toast stack, included once by each layout (app, dashboard).
    Listens for the window `toast` event — what Livewire's
    $this->dispatch('toast', message: …, type: success|error|warning|info)
    and Alpine's $dispatch('toast', {…}) both fire — and turns the session
    flashes `status` / `error` into toasts on page load. Same colors and
    icons as the inline <x-ui.flash>. Top-centre on phones (clear of the
    bottom nav and floating buttons), top-right from sm:.

    resources/js/request-feedback.js uses window.smUi (below) to toast a
    translated message when a Livewire request fails or the phone goes
    offline — the shared error state for every list and action.
--}}
<div x-data="toastManager()" @toast.window="add($event.detail)"
     class="fixed top-3 inset-x-3 sm:inset-x-auto sm:top-4 sm:right-4 z-[200] flex flex-col items-center sm:items-end gap-2 pointer-events-none"
     aria-live="polite">
    <template x-for="t in toasts" :key="t.id">
        <div x-show="t.visible"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :class="{
                'bg-success-600': t.type==='success',
                'bg-danger-600':  t.type==='error',
                'bg-info-600':    t.type==='info',
                'bg-warning-600': t.type==='warning'
             }"
             :role="t.type === 'error' ? 'alert' : 'status'"
             class="pointer-events-auto flex items-center gap-3 text-white text-sm font-medium pl-4 pr-1 py-1 rounded-xl shadow-lg w-full sm:w-auto sm:min-w-[260px] max-w-sm">
            <template x-if="t.icon === 'bell'">
                <svg class="w-5 h-5 shrink-0 toast-bell-shake" fill="currentColor" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </template>
            <span x-show="t.icon !== 'bell'" x-text="t.type==='success' ? '✓' : (t.type==='error' ? '✕' : (t.type==='warning' ? '!' : 'ℹ'))" class="font-bold shrink-0" aria-hidden="true"></span>
            <span x-text="t.message" class="flex-1 leading-snug py-2"></span>
            <button type="button" @click="remove(t.id)"
                    class="shrink-0 w-10 h-10 flex items-center justify-center opacity-70 hover:opacity-100 transition-opacity text-lg leading-none"
                    aria-label="{{ __('ui.dismiss') }}">×</button>
        </div>
    </template>
</div>

<script>
    window.smUi = {
        requestFailed: @json(__('ui.request_failed')),
        offline: @json(__('ui.offline')),
        backOnline: @json(__('ui.back_online')),
        debug: @json((bool) config('app.debug')),
    };
    function toastManager() {
        return {
            toasts: [],
            add({ message, type = 'success', icon = null, duration = 3500 }) {
                if (! message) return;
                // The same message twice in a row (e.g. a double-tapped
                // action) shows once.
                if (this.toasts.some(t => t.visible && t.message === message)) return;
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type, icon, visible: true });
                setTimeout(() => this.remove(id), type === 'error' ? Math.max(duration, 5000) : duration);
            },
            remove(id) {
                const t = this.toasts.find(x => x.id === id);
                if (t) t.visible = false;
                setTimeout(() => { this.toasts = this.toasts.filter(x => x.id !== id); }, 200);
            }
        }
    }
    @if(session('status'))
    document.addEventListener('DOMContentLoaded', () => {
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: @json(session('status')), type: 'success' } }));
    });
    @endif
    @if(session('error'))
    document.addEventListener('DOMContentLoaded', () => {
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: @json(session('error')), type: 'error' } }));
    });
    @endif
</script>
