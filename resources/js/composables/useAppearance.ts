import { ref } from 'vue';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'yum-theme';
const appearance = ref<Appearance>('system');

function applyTheme(value: Appearance) {
    if (typeof window === 'undefined') return;
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = value === 'dark' || (value === 'system' && prefersDark);
    document.documentElement.classList.toggle('dark', isDark);
}

export function initializeTheme() {
    if (typeof window === 'undefined') return;
    const stored = (localStorage.getItem(STORAGE_KEY) as Appearance | null) ?? 'system';
    appearance.value = ['light', 'dark', 'system'].includes(stored) ? stored : 'system';
    applyTheme(appearance.value);

    const media = window.matchMedia('(prefers-color-scheme: dark)');
    media.addEventListener('change', () => {
        if (appearance.value === 'system') {
            applyTheme('system');
        }
    });
}

export function useAppearance() {
    function updateAppearance(next: Appearance) {
        appearance.value = next;
        localStorage.setItem(STORAGE_KEY, next);
        applyTheme(next);
    }

    function cycleAppearance() {
        const isDarkNow = document.documentElement.classList.contains('dark');
        updateAppearance(isDarkNow ? 'light' : 'dark');
    }

    return {
        appearance,
        updateAppearance,
        cycleAppearance,
    };
}
