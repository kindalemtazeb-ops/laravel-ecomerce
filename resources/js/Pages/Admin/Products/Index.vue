<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '../../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    storeGroups: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', owner: '', low_stock: false }),
    },
    indexUrl: {
        type: String,
        default: '/admin/products',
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
const viewMode = ref('all');
const search = ref(props.filters.search ?? '');
const selectedOwner = ref(props.filters.owner ?? '');
const lowStockOnly = ref(Boolean(props.filters.low_stock));
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

function applyFilters(overrides = {}) {
    const next = {
        search: overrides.search ?? search.value,
        owner: overrides.owner ?? selectedOwner.value,
        low_stock: overrides.low_stock ?? (lowStockOnly.value ? 1 : ''),
    };
    const query = Object.fromEntries(
        Object.entries(next).filter(([, value]) => value !== '' && value !== false && value !== null),
    );
    router.get(props.indexUrl, query, { preserveState: true, preserveScroll: true });
}

function selectStoreGroup(ownerParam) {
    selectedOwner.value = ownerParam;
    viewMode.value = 'all';
    applyFilters({ owner: ownerParam });
}

function clearFilters() {
    search.value = '';
    selectedOwner.value = '';
    lowStockOnly.value = false;
    router.get(props.indexUrl, {}, { preserveState: true, preserveScroll: true });
}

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
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="rounded-full border px-4 py-2 text-xs font-extrabold transition"
                    :class="viewMode === 'all' ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                    @click="viewMode = 'all'"
                >
                    {{ labels.allProductsTab }}
                </button>
                <button
                    type="button"
                    class="rounded-full border px-4 py-2 text-xs font-extrabold transition"
                    :class="viewMode === 'grouped' ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                    @click="viewMode = 'grouped'"
                >
                    {{ labels.bySellerTab }} ({{ storeGroups.length }})
                </button>
                <Link :href="createUrl" class="rounded-full bg-amber-300 px-5 py-2.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400">
                    {{ labels.addProduct }}
                </Link>
            </div>
        </header>

        <form class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" @submit.prevent="applyFilters()">
            <input
                v-model="search"
                type="search"
                :placeholder="labels.searchPlaceholder"
                class="min-w-48 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
            <select
                v-model="selectedOwner"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                @change="applyFilters()"
            >
                <option value="">{{ labels.allOwners }}</option>
                <option v-for="group in storeGroups" :key="group.key" :value="group.ownerParam">
                    {{ group.name }} ({{ group.productCount }})
                </option>
            </select>
            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700">
                <input v-model="lowStockOnly" type="checkbox" class="rounded border-slate-300 text-teal-800" @change="applyFilters()">
                {{ labels.lowStockOnly }}
            </label>
            <button type="submit" class="rounded-lg bg-teal-800 px-4 py-2 text-xs font-bold text-white">
                Search
            </button>
            <button
                v-if="search || selectedOwner || lowStockOnly"
                type="button"
                class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700"
                @click="clearFilters"
            >
                {{ labels.clearFilters }}
            </button>
        </form>

        <div v-if="viewMode === 'grouped'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button
                v-for="group in storeGroups"
                :key="group.key"
                type="button"
                class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:border-teal-600"
                @click="selectStoreGroup(group.ownerParam)"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-black text-slate-950">{{ group.name }}</h2>
                        <span
                            class="mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-bold"
                            :class="group.isPlatform ? 'bg-indigo-50 text-indigo-800' : 'bg-teal-50 text-teal-800'"
                        >
                            {{ group.isPlatform ? labels.platformStore : labels.vendorStore }}
                        </span>
                    </div>
                    <span v-if="group.subscription" class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                        {{ group.subscription.status }} · {{ group.subscription.remainingLabel }}
                    </span>
                </div>
                <dl class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-3 text-xs">
                    <div>
                        <dt class="text-slate-500">{{ labels.totalProducts }}</dt>
                        <dd class="font-extrabold text-slate-900">{{ group.productCount }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ labels.totalStock }}</dt>
                        <dd class="font-extrabold text-slate-900">{{ group.totalStock }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ labels.totalSold }}</dt>
                        <dd class="font-extrabold text-slate-900">{{ group.soldUnits }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ labels.totalRevenue }}</dt>
                        <dd class="font-extrabold text-emerald-700">{{ currencyFormatter.format(Number(group.revenue)) }}</dd>
                    </div>
                </dl>
            </button>
        </div>

        <div v-if="viewMode === 'all' && products.data.length" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 whitespace-normal">
                    <tr>
                        <th class="px-4 py-3">{{ labels.name }}</th>
                        <th class="px-4 py-3">{{ labels.vendor }}</th>
                        <th class="px-4 py-3">{{ labels.added }}</th>
                        <th class="px-4 py-3">{{ labels.price }}</th>
                        <th class="px-4 py-3">{{ labels.stock }}</th>
                        <th class="px-4 py-3">{{ labels.sold }}</th>
                        <th class="px-4 py-3">{{ labels.revenue }}</th>
                        <th class="px-4 py-3">{{ labels.status }}</th>
                        <th class="px-4 py-3">{{ labels.actions }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="product in products.data" :key="product.id">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img :src="product.image" :alt="product.name" class="h-12 w-12 rounded-lg bg-slate-50 object-contain p-1">
                                <div>
                                    <span class="block font-bold text-slate-900">{{ product.name }}</span>
                                    <span class="text-xs text-slate-500">{{ product.category }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-semibold text-slate-800">{{ product.vendor }}</span>
                            <span
                                class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-bold"
                                :class="product.isPlatform ? 'bg-indigo-50 text-indigo-800' : 'bg-teal-50 text-teal-800'"
                            >
                                {{ product.isPlatform ? labels.platformStore : labels.vendorStore }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ product.createdAt }}</td>
                        <td class="px-4 py-3 font-semibold">{{ currencyFormatter.format(Number(product.price)) }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ product.stock }}</span>
                            <span
                                v-if="product.stock <= 5"
                                class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900"
                            >
                                {{ labels.lowStock }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-700">{{ product.soldUnits }}</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="block font-bold text-emerald-700">{{ currencyFormatter.format(Number(product.revenue)) }}</span>
                            <span v-if="product.pendingRevenue > 0" class="text-amber-700">
                                +{{ currencyFormatter.format(Number(product.pendingRevenue)) }} {{ labels.pendingApproval }}
                            </span>
                        </td>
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
        <p v-else-if="viewMode === 'all'" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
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
                v-html="$t(link.label)"
            />
        </nav>
    </section>
</template>
