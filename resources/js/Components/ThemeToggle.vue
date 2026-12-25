<script setup>
import { useTheme } from '../composables/useTheme';

defineProps({
    variant: {
        type: String,
        default: 'header',
    },
});

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <button
        type="button"
        :aria-pressed="isDark"
        :aria-label="isDark ? $t('Switch to light mode') : $t('Switch to dark mode')"
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
        :class="
            variant === 'header'
                ? 'border-white/25 bg-white/10 text-white hover:border-amber-300 hover:bg-white/15'
                : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700'
        "
        @click="toggleTheme"
    >
        <svg
            v-if="isDark"
            class="h-3.5 w-3.5 text-amber-400"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
        </svg>
        <svg
            v-else
            class="h-3.5 w-3.5"
            :class="variant === 'header' ? 'text-amber-300' : 'text-slate-700'"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" />
        </svg>
        <span>{{ isDark ? $t('Light') : $t('Dark') }}</span>
    </button>
</template>
