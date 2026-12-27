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
    renewUrl: {
        type: String,
        default: '/vendor/dashboard',
    },
    canManage: {
        type: Boolean,
        required: true,
    },
    vendorStatus: {
        type: Object,
        default: () => ({
            rawStatus: 'approved',
            statusLabel: 'Approved',
            statusReason: null,
            isApproved: true,
            isActiveSubscription: true,
        }),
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

function removeProduct(product) {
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
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-black text-slate-950 dark:text-white">{{ labels.pageTitle }}</h1>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                        :class="vendorStatus.isApproved && vendorStatus.isActiveSubscription
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : vendorStatus.rawStatus === 'suspended' || vendorStatus.rawStatus === 'rejected'
                                ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300'
                                : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300'"
                    >
                        {{ vendorStatus.statusLabel }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ labels.productCount }}</p>
            </div>
            <Link v-if="canManage" :href="createUrl" class="rounded-full bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 hover:bg-amber-400">
                {{ labels.addProduct }}
            </Link>
            <Link v-else-if="vendorStatus.isApproved" :href="renewUrl" class="rounded-full bg-rose-700 px-5 py-3 text-sm font-extrabold text-white hover:bg-rose-800">
                {{ labels.renewCta }}
            </Link>
        </header>

        <div v-if="!canManage" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200">
            <div class="grid gap-1">
                <span>
                    {{ vendorStatus.rawStatus === 'suspended'
                        ? labels.suspendedNotice
                        : vendorStatus.rawStatus === 'rejected'
                            ? labels.rejectedNotice
                            : !vendorStatus.isApproved
                                ? labels.pendingNotice
                                : labels.expiredNotice }}
                </span>
                <span v-if="vendorStatus.statusReason" class="text-xs font-semibold">
                    {{ labels.adminNote }}: {{ vendorStatus.statusReason }}
                </span>
            </div>
            <Link v-if="vendorStatus.isApproved" :href="renewUrl" class="font-bold underline">{{ labels.renewCta }}</Link>
        </div>

        <div v-if="products.data.length" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ labels.name }}</th>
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
                                <template v-if="canManage">
                                    <Link :href="product.editUrl" class="font-bold text-teal-800 hover:underline">{{ labels.edit }}</Link>
                                    <button type="button" class="font-bold text-rose-700 hover:underline" @click="removeProduct(product)">
                                        {{ labels.delete }}
                                    </button>
                                </template>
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
                :preserve-scroll="true"
                class="rounded-lg border px-3 py-2 text-sm font-semibold"
                :class="link.active ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-white text-slate-700'"
                :aria-disabled="!link.url"
                v-html="$t(link.label)"
            />
        </nav>
    </section>
</template>
