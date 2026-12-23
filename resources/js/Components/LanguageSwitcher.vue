<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineProps({
    variant: {
        type: String,
        default: 'surface',
    },
});

const page = usePage();
const locale = computed(() => page.props.locale ?? 'en');
const storefront = computed(() => page.props.storefront ?? {});
const locales = computed(() => storefront.value.locales ?? {});
const languageUrls = computed(() => storefront.value.languageUrls ?? {});
const languageLabel = computed(() => storefront.value.labels?.language ?? 'Language');

function switchLanguage(languageUrl) {
    if (typeof languageUrl === 'string') {
        window.location.href = languageUrl;
    }
}
</script>

<template>
    <details class="relative">
        <summary
            class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
            :class="
                variant === 'header'
                    ? 'border-white/25 bg-white/10 text-white hover:border-amber-300 hover:bg-white/15'
                    : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700'
            "
        >
            <span aria-hidden="true">🌐</span>
            <span class="hidden sm:inline">{{ languageLabel }}: </span>
            <span>{{ locales[locale] ?? locale }}</span>
        </summary>
        <div class="absolute right-0 z-50 mt-2 grid min-w-44 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <button
                v-for="(language, languageCode) in locales"
                :key="languageCode"
                type="button"
                :lang="languageCode"
                :aria-current="locale === languageCode ? 'true' : undefined"
                class="rounded-lg px-3 py-2 text-left transition hover:bg-slate-100 dark:hover:bg-slate-700"
                :class="locale === languageCode ? 'font-bold text-indigo-700 dark:text-amber-300' : ''"
                @click="switchLanguage(languageUrls[languageCode])"
            >
                {{ language }}
            </button>
        </div>
    </details>
</template>
