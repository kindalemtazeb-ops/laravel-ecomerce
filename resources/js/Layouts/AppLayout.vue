<script setup>
import { computed, watchEffect } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Footer from './Footer.vue';
import Navbar from './Navbar.vue';

const page = usePage();

const storefront = computed(() => page.props.storefront);
const user = computed(() => page.props.auth?.user ?? null);
const cartCount = computed(() => Math.max(0, Number(page.props.cartCount ?? 0)));
const locale = computed(() => page.props.locale ?? 'en');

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
        class="flex min-h-screen flex-col overflow-x-hidden bg-white font-sans text-slate-900"
    >
        <Navbar
            :storefront="storefront"
            :user="user"
            :cart-count="cartCount"
            :locale="locale"
        />

        <main class="flex-1">
            <slot />
        </main>

        <Footer :storefront="storefront" :user="user" />
    </div>
</template>
