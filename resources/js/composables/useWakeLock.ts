import { onBeforeUnmount, ref } from 'vue';

export function useWakeLock() {
    const isSupported = typeof navigator !== 'undefined' && 'wakeLock' in navigator;
    const isActive = ref(false);
    const error = ref<string | null>(null);

    let sentinel: WakeLockSentinel | null = null;
    let wantActive = false;

    async function acquire() {
        if (!isSupported) return;
        try {
            sentinel = await navigator.wakeLock.request('screen');
            isActive.value = true;
            error.value = null;
            sentinel.addEventListener('release', () => {
                isActive.value = false;
            });
        } catch (err) {
            isActive.value = false;
            error.value = err instanceof Error ? err.message : 'Unable to keep screen awake.';
        }
    }

    async function enable() {
        wantActive = true;
        await acquire();
        document.addEventListener('visibilitychange', handleVisibilityChange);
    }

    async function disable() {
        wantActive = false;
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        if (sentinel) {
            try {
                await sentinel.release();
            } catch {
                // Ignore release errors.
            }
            sentinel = null;
        }
        isActive.value = false;
    }

    async function handleVisibilityChange() {
        if (wantActive && document.visibilityState === 'visible') {
            await acquire();
        }
    }

    onBeforeUnmount(() => {
        void disable();
    });

    return {
        isSupported,
        isActive,
        error,
        enable,
        disable,
    };
}
