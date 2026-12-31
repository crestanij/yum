import { ref } from 'vue';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'fleet-appearance';

function updateDom(value: Appearance): void {
    if (typeof window === 'undefined') return;
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = value === 'dark' || (value === 'system' && prefersDark);
    document.documentElement.classList.toggle('dark', isDark);
}

const appearance = ref<Appearance>('system');

export function initializeTheme(): void {
    if (typeof window === 'undefined') return;
    const saved = (localStorage.getItem(STORAGE_KEY) as Appearance | null) ?? 'system';
    appearance.value = saved;
    updateDom(saved);

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (appearance.value === 'system') {
            updateDom('system');
        }
    });
}

export function useAppearance() {
    function setAppearance(value: Appearance) {
        appearance.value = value;
        if (typeof window !== 'undefined') {
            localStorage.setItem(STORAGE_KEY, value);
        }
        updateDom(value);
    }

    function toggleDark() {
        const isDark = document.documentElement.classList.contains('dark');
        setAppearance(isDark ? 'light' : 'dark');
    }

    return {
        appearance,
        setAppearance,
        toggleDark,
    };
}
