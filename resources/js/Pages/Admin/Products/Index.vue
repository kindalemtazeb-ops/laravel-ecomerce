<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '../../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    createUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

function approveProduct(product) {
    router.put(product.approveUrl, {}, { preserveScroll: true });
}

function deleteProduct(product) {
    if (window.confirm(props.labels.deleteConfirm)) {
        router.delete(product.deleteUrl);
    }
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ labels.productCount }}</p>
            </div>
            <Link :href="createUrl" class="rounded-full bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 hover:bg-amber-400">
                {{ labels.addProduct }}
            </Link>
        </header>

        <div v-if="products.data.length" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ labels.name }}</th>
                        <th class="px-4 py-3">{{ labels.category }}</th>
                        <th class="px-4 py-3">{{ labels.vendor }}</th>
                        <th class="px-4 py-3">{{ labels.price }}</th>
                        <th class="px-4 py-3">{{ labels.stock }}</th>
                        <th class="px-4 py-3">{{ labels.status }}</th>
                        <th class="px-4 py-3">{{ labels.actions }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="product in products.data" :key="product.id">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img :src="product.image" :alt="product.name" class="h-12 w-12 rounded-lg bg-slate-50 object-contain p-1">
                                <span class="font-bold text-slate-900">{{ product.name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ product.category }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ product.vendor }}</td>
                        <td class="px-4 py-3 font-semibold">{{ currencyFormatter.format(Number(product.price)) }}</td>
                        <td class="px-4 py-3">{{ product.stock }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ product.status }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <button v-if="product.status.toLowerCase() !== 'approved'" type="button" class="font-bold text-emerald-700 hover:underline" @click="approveProduct(product)">
                                    {{ labels.approve }}
                                </button>
                                <Link :href="product.editUrl" class="font-bold text-teal-800 hover:underline">{{ labels.edit }}</Link>
                                <button type="button" class="font-bold text-rose-700 hover:underline" @click="deleteProduct(product)">
                                    {{ labels.delete }}
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
            {{ labels.empty }}
        </p>

        <nav v-if="products.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Pagination">
            <Link
                v-for="link in products.links"
                :key="`${link.label}-${link.url}`"
                :href="link.url ?? '#'"
                class="rounded-lg border px-3 py-2 text-sm font-semibold"
                :class="link.active ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-white text-slate-700'"
                :aria-disabled="!link.url"
                v-html="link.label"
            />
        </nav>
    </section>
</template>
