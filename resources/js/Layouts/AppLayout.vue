<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch, watchEffect } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Footer from './Footer.vue';
import Navbar from './Navbar.vue';
import { pjaxNavigate, runInlineScripts } from '../utils/pjax';

const page = usePage();

const storefront = computed(() => page.props.storefront);
const user = computed(() => page.props.auth?.user ?? null);
const liveCartCount = ref(Math.max(0, Number(page.props.cartCount ?? 0)));
const cartCount = computed(() => liveCartCount.value);
const locale = computed(() => page.props.locale ?? 'en');
const bladeContent = ref(null);
let removeInertiaStartListener = null;
let removeInertiaNavigateListener = null;

watch(() => page.props.cartCount, (value) => {
    liveCartCount.value = Math.max(0, Number(value ?? 0));
});

function handleCartUpdated(event) {
    if (typeof event?.detail?.count === 'number') {
        liveCartCount.value = Math.max(0, event.detail.count);
    }
}

async function handlePjaxBlade(event) {
    const detail = event?.detail;
    if (!detail?.html) {
        return;
    }

    bladeContent.value = {
        html: detail.html,
        className: detail.className || 'flex-1 overflow-x-clip',
        url: detail.url,
    };

    await nextTick();
    window.dispatchEvent(new CustomEvent('habesha:url-changed', { detail: { url: detail.url } }));
    if (Array.isArray(detail.scripts) && detail.scripts.length) {
        runInlineScripts(detail.scripts);
    }
}

function handlePopState(event) {
    if (event.state?.pjaxBlade && event.state?.url) {
        pjaxNavigate(event.state.url, { pushState: false });
        return;
    }

    const currentPath = `${window.location.pathname}${window.location.search}`;
    if (bladeContent.value) {
        bladeContent.value = null;
    }

    window.dispatchEvent(new CustomEvent('habesha:url-changed', { detail: { url: currentPath } }));

    if (page.url !== currentPath) {
        router.visit(currentPath, { replace: true, preserveScroll: true });
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('habesha:cart-updated', handleCartUpdated);
        window.addEventListener('habesha:pjax-blade', handlePjaxBlade);
        window.addEventListener('popstate', handlePopState);
    }

    removeInertiaStartListener = router.on('start', () => {
        if (bladeContent.value) {
            bladeContent.value = null;
        }
    });

    removeInertiaNavigateListener = router.on('navigate', (event) => {
        if (bladeContent.value) {
            bladeContent.value = null;
        }
        const nextUrl = event?.detail?.page?.url || `${window.location.pathname}${window.location.search}`;
        window.dispatchEvent(new CustomEvent('habesha:url-changed', { detail: { url: nextUrl } }));
    });
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('habesha:cart-updated', handleCartUpdated);
        window.removeEventListener('habesha:pjax-blade', handlePjaxBlade);
        window.removeEventListener('popstate', handlePopState);
    }

    if (typeof removeInertiaStartListener === 'function') {
        removeInertiaStartListener();
    }
    if (typeof removeInertiaNavigateListener === 'function') {
        removeInertiaNavigateListener();
    }
});

watchEffect(() => {
    if (typeof document !== 'undefined') {
        document.documentElement.dir = locale.value === 'ar' ? 'rtl' : 'ltr';
        document.documentElement.lang = locale.value;
    }
});
</script>

<template>
    <div
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
        class="flex min-h-screen flex-col bg-white font-sans text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <Navbar
            :storefront="storefront"
            :user="user"
            :cart-count="cartCount"
            :locale="locale"
        />

        <main
            v-if="bladeContent"
            key="blade-main"
            data-blade-main
            :class="bladeContent.className"
            v-html="bladeContent.html"
        />
        <main v-else key="inertia-main" class="flex-1 overflow-x-clip">
            <slot />
        </main>

        <Footer :storefront="storefront" :user="user" />
    </div>
</template>
