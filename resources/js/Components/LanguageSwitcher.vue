<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { ajaxRequest } from '../utils/ajax';
import { finishProgressBar, pjaxNavigate, startProgressBar } from '../utils/pjax';

defineProps({
    variant: {
        type: String,
        default: 'surface',
    },
});

const page = usePage();
const isOpen = ref(false);
const containerRef = ref(null);

const locale = computed(() => page.props.locale ?? 'en');
const storefront = computed(() => page.props.storefront ?? {});
const locales = computed(() => storefront.value.locales ?? {});
const languageUrls = computed(() => storefront.value.languageUrls ?? {});
const languageLabel = computed(() => storefront.value.labels?.language ?? 'Language');

function toggleOpen() {
    isOpen.value = !isOpen.value;
}

function closeDropdown() {
    isOpen.value = false;
}

async function switchLanguage(languageCode, languageUrl) {
    isOpen.value = false;
    if (typeof languageUrl !== 'string') {
        return;
    }

    startProgressBar();
    try {
        const result = await ajaxRequest(languageUrl, { method: 'POST' });
        if (result.redirected) {
            return;
        }

        if (result.ok) {
            const nextLocale = result.data?.locale || languageCode;
            const nextDir = result.data?.dir || (nextLocale === 'ar' ? 'rtl' : 'ltr');
            document.documentElement.lang = nextLocale;
            document.documentElement.dir = nextDir;
            router.reload({ preserveScroll: true });
            const currentPath = `${window.location.pathname}${window.location.search}`;
            if (['/contact', '/help', '/about', '/vendor/register'].some((p) => currentPath === p || currentPath.startsWith(`${p}/`))) {
                await pjaxNavigate(window.location.href, { pushState: false });
            }
            return;
        }
    } catch {
        // Fallback to standard navigation
    } finally {
        finishProgressBar();
    }

    window.location.href = languageUrl;
}

function handleDocumentClick(event) {
    if (isOpen.value && containerRef.value && !containerRef.value.contains(event.target)) {
        closeDropdown();
    }
}

function handleDocumentKeydown(event) {
    if (isOpen.value && event.key === 'Escape') {
        closeDropdown();
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleDocumentKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleDocumentKeydown);
});
</script>

<template>
    <div ref="containerRef" class="relative">
        <button
            type="button"
            :aria-expanded="isOpen"
            aria-haspopup="menu"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
            :class="
                variant === 'header'
                    ? 'border-white/25 bg-white/10 text-white hover:border-amber-300 hover:bg-white/15'
                    : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700'
            "
            @click="toggleOpen"
        >
            <span aria-hidden="true">🌐</span>
            <span class="hidden sm:inline">{{ languageLabel }}: </span>
            <span>{{ locales[locale] ?? locale }}</span>
        </button>

        <div
            v-if="isOpen"
            role="menu"
            class="absolute right-0 z-50 mt-2 grid min-w-44 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        >
            <button
                v-for="(language, languageCode) in locales"
                :key="languageCode"
                type="button"
                role="menuitem"
                :lang="languageCode"
                :aria-current="locale === languageCode ? 'true' : undefined"
                class="rounded-lg px-3 py-2 text-left transition hover:bg-slate-100 dark:hover:bg-slate-700"
                :class="locale === languageCode ? 'font-bold text-indigo-700 dark:text-amber-300' : ''"
                @click="switchLanguage(languageCode, languageUrls[languageCode])"
            >
                {{ language }}
            </button>
        </div>
    </div>
</template>
