import { computed, ref } from 'vue';

const STORAGE_KEY = 'habeshacart_theme';

function readInitialTheme() {
    if (typeof window === 'undefined') {
        return 'light';
    }

    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            return saved;
        }
    } catch {
        // Ignore storage access errors in restricted contexts.
    }

    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

const currentTheme = ref(readInitialTheme());
let listenersBound = false;

function applyTheme(mode) {
    const normalized = mode === 'dark' ? 'dark' : 'light';
    currentTheme.value = normalized;

    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', normalized === 'dark');
        document.documentElement.style.colorScheme = normalized;
    }

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, normalized);
        } catch {
            // Ignore storage write errors.
        }
    }
}

function ensureSynced() {
    if (typeof window === 'undefined') {
        return;
    }

    applyTheme(readInitialTheme());

    if (!listenersBound) {
        listenersBound = true;
        window.addEventListener('storage', (event) => {
            if (event.key === STORAGE_KEY && (event.newValue === 'dark' || event.newValue === 'light')) {
                applyTheme(event.newValue);
            }
        });
    }
}

ensureSynced();

export function useTheme() {
    const isDark = computed(() => currentTheme.value === 'dark');

    function setTheme(mode) {
        applyTheme(mode);
    }

    function toggleTheme() {
        applyTheme(currentTheme.value === 'dark' ? 'light' : 'dark');
    }

    return {
        theme: computed(() => currentTheme.value),
        isDark,
        setTheme,
        toggleTheme,
    };
}
