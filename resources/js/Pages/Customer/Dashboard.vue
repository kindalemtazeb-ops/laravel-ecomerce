<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

defineProps({
    labels: {
        type: Object,
        required: true,
    },
    links: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-5xl gap-6">
        <div class="rounded-2xl bg-gradient-to-br from-teal-900 to-teal-700 p-6 text-white shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-teal-100">{{ labels.eyebrow }}</p>
            <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ labels.welcome }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-teal-50">{{ labels.description }}</p>
            <Link :href="links.shop" class="mt-5 inline-flex rounded-full bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">
                {{ labels.shop }}
            </Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="card in [
                    { title: labels.ordersTitle, description: labels.ordersDescription, label: labels.orders, url: links.orders },
                    { title: labels.wishlistTitle, description: labels.wishlistDescription, label: labels.wishlist, url: links.wishlist },
                    { title: labels.account, description: labels.account, label: labels.account, url: links.profile },
                ]"
                :key="card.url"
                :href="card.url"
                class="grid content-start gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-300 hover:shadow-md"
            >
                <h2 class="text-lg font-extrabold text-slate-900">{{ card.title }}</h2>
                <p class="text-sm leading-6 text-slate-600">{{ card.description }}</p>
                <span class="mt-2 text-sm font-bold text-teal-800">{{ card.label }} →</span>
            </Link>
        </div>
    </section>
</template>
