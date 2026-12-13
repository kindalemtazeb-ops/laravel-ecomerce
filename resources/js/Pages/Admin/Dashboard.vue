<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    links: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-6">
        <header>
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ labels.intro }}</p>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article v-for="stat in [
                { label: labels.products, value: stats.products },
                { label: labels.vendors, value: stats.vendors },
                { label: labels.pendingVendors, value: stats.pendingVendors },
                { label: labels.orders, value: stats.orders },
                { label: labels.users, value: stats.users },
            ]" :key="stat.label" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ stat.label }}</p>
                <p class="mt-2 text-3xl font-black text-slate-950">{{ stat.value }}</p>
            </article>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Link v-for="action in [
                { label: labels.manageProducts, url: links.products },
                { label: labels.manageCategories, url: links.categories },
                { label: labels.manageOrders, url: links.orders },
                { label: labels.manageVendors, url: links.vendors },
                { label: labels.addAdmin, url: links.addAdmin },
            ]" :key="action.url" :href="action.url" class="rounded-2xl border border-slate-200 bg-white p-5 font-extrabold text-teal-900 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                {{ action.label }} →
            </Link>
        </div>
    </section>
</template>
