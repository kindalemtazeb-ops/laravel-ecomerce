<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch, watchEffect } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Footer from './Footer.vue';
import Navbar from './Navbar.vue';

const page = usePage();

const storefront = computed(() => page.props.storefront);
const user = computed(() => page.props.auth?.user ?? null);
const liveCartCount = ref(Math.max(0, Number(page.props.cartCount ?? 0)));
const cartCount = computed(() => liveCartCount.value);
const locale = computed(() => page.props.locale ?? 'en');

watch(() => page.props.cartCount, (value) => {
    liveCartCount.value = Math.max(0, Number(value ?? 0));
});

function handleCartUpdated(event) {
    if (typeof event?.detail?.count === 'number') {
        liveCartCount.value = Math.max(0, event.detail.count);
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('habesha:cart-updated', handleCartUpdated);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('habesha:cart-updated', handleCartUpdated);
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

        <main class="flex-1 overflow-x-clip">
            <slot />
        </main>

        <Footer :storefront="storefront" :user="user" />
    </div>
</template>
