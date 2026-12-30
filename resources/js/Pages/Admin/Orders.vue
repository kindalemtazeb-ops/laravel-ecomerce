<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
    search: {
        type: String,
        default: '',
    },
    owner: {
        type: String,
        default: '',
    },
    owners: {
        type: Array,
        default: () => [],
    },
    searchUrl: {
        type: String,
        required: true,
    },
    deliveryStatuses: {
        type: Array,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const searchForm = useForm({
    tracking_number: props.search,
    owner: props.owner,
});
const lightboxUrl = ref(null);
const editingOrder = ref(null);
const editOrderForm = useForm({
    shipping_address: '',
    phone: '',
    transaction_id: '',
    status: 'Pending',
    delivery_status: 'Order Placed',
    current_location: '',
});
const statusOptions = ['Pending', 'Paid', 'Completed', 'Cancelled'];
const verificationBadgeClass = {
    approved: 'bg-emerald-100 text-emerald-800',
    rejected: 'bg-rose-100 text-rose-800',
    pending: 'bg-amber-100 text-amber-900',
};
const trackingForms = Object.fromEntries(props.orders.data.map((order) => [
    order.id,
    useForm({
        delivery_status: order.deliveryStatus,
        location: order.currentLocation ?? '',
        carrier_name: order.carrierName ?? '',
        carrier_tracking_code: order.carrierTrackingCode ?? '',
        description: '',
    }),
]));
const statusForms = Object.fromEntries(props.orders.data.map((order) => [
    order.id,
    useForm({
        status: order.status,
        rejection_reason: order.paymentRejectionReason ?? '',
    }),
]));

function searchOrders(nextOwner = null) {
    if (nextOwner !== null) {
        searchForm.owner = nextOwner;
    }
    searchForm.get(props.searchUrl, { preserveState: true, preserveScroll: true });
}

function saveTracking(order) {
    trackingForms[order.id].put(order.trackingUpdateUrl, { preserveScroll: true });
}

function saveStatus(order) {
    statusForms[order.id].put(order.statusUpdateUrl, { preserveScroll: true });
}

function approvePayment(order) {
    statusForms[order.id].status = 'Paid';
    statusForms[order.id].rejection_reason = '';
    saveStatus(order);
}

function rejectPayment(order) {
    statusForms[order.id].status = 'Cancelled';
    saveStatus(order);
}

function openEditOrder(order) {
    editingOrder.value = order;
    editOrderForm.shipping_address = order.shippingAddress ?? '';
    editOrderForm.phone = order.phone ?? '';
    editOrderForm.transaction_id = order.transactionId ?? '';
    editOrderForm.status = order.status ?? 'Pending';
    editOrderForm.delivery_status = order.deliveryStatus ?? 'Order Placed';
    editOrderForm.current_location = order.currentLocation ?? '';
    editOrderForm.clearErrors();
}

function submitOrderEdit() {
    if (!editingOrder.value) return;

    editOrderForm.put(editingOrder.value.updateUrl, {
        preserveScroll: true,
        onSuccess: () => {
            editingOrder.value = null;
        },
    });
}

function deleteOrder(order) {
    if (window.confirm(props.labels.deleteConfirm || 'Are you sure you want to delete this order?')) {
        router.delete(order.deleteUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-7xl gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <Link href="/admin/dashboard" class="text-sm font-bold text-teal-800 hover:underline">{{ labels.adminDashboard }}</Link>
        </header>

        <form class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm" @submit.prevent="searchOrders()">
            <div class="flex flex-wrap gap-3">
                <label class="sr-only" for="tracking-number-search">{{ labels.search }}</label>
                <input id="tracking-number-search" v-model="searchForm.tracking_number" type="search" maxlength="14" :placeholder="labels.search" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select v-model="searchForm.owner" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="searchOrders()">
                    <option value="">{{ labels.allOrders }}</option>
                    <option value="platform">{{ labels.platformStore }}</option>
                    <option v-for="opt in owners" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
                <button type="submit" :disabled="searchForm.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">{{ labels.searchAction }}</button>
                <Link v-if="search || owner" :href="searchUrl" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700">{{ labels.clear }}</Link>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-bold"
                    :class="!searchForm.owner ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-slate-50 text-slate-700'"
                    @click="searchOrders('')"
                >
                    {{ labels.allOrders }}
                </button>
                <button
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-bold"
                    :class="searchForm.owner === 'platform' ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-slate-50 text-slate-700'"
                    @click="searchOrders('platform')"
                >
                    {{ labels.platformStore }}
                </button>
            </div>
        </form>

        <article v-for="order in orders.data" :key="order.id" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4 dark:border-slate-700">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.order }} #{{ order.id }} · {{ order.customer }}</p>
                    <p class="mt-1 font-mono text-sm font-bold text-slate-800 dark:text-slate-100">{{ order.trackingNumber }}</p>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">{{ labels.placed }} {{ order.createdAt }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="order.trackingUrl" class="text-sm font-bold text-teal-800 underline">{{ labels.tracking }}</Link>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 hover:bg-slate-50"
                        @click="openEditOrder(order)"
                    >
                        {{ labels.editOrder || 'Edit order' }}
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100"
                        @click="deleteOrder(order)"
                    >
                        {{ labels.deleteOrder || 'Delete order' }}
                    </button>
                </div>
            </header>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="grid content-start gap-3 text-sm">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-900/60">
                        <p class="mb-2 text-[11px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.buyerDetails || $t('Buyer details') }}</p>
                        <dl class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.customer }}</dt>
                                <dd class="mt-0.5 font-bold text-slate-900 dark:text-slate-100">{{ order.customer || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.email || $t('Email') }}</dt>
                                <dd class="mt-0.5 break-all font-semibold text-slate-800 dark:text-slate-200">{{ order.email || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.phone }}</dt>
                                <dd class="mt-0.5 font-mono font-semibold text-slate-800 dark:text-slate-200">{{ order.phone || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ $t('Tracking number') }}</dt>
                                <dd class="mt-0.5 font-mono font-bold text-slate-900 dark:text-slate-100">{{ order.trackingNumber || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.paymentMethod }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-200">{{ order.paymentMethod || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.total }}</dt>
                                <dd class="mt-0.5 font-extrabold text-teal-800 dark:text-amber-300">{{ order.total }} ETB</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.status }}</dt>
                                <dd class="mt-0.5 flex flex-wrap items-center gap-1.5 font-bold text-slate-900 dark:text-slate-100">
                                    <span>{{ $t(order.status) }}</span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                                        :class="verificationBadgeClass[order.paymentVerificationState] || verificationBadgeClass.pending"
                                    >
                                        {{ order.paymentVerificationLabel }}
                                    </span>
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.shippingAddress }}</dt>
                                <dd class="mt-0.5 text-slate-700 dark:text-slate-300">{{ order.shippingAddress || '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div v-if="order.paymentScreenshotUrl" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                        <button type="button" class="shrink-0" @click="lightboxUrl = order.paymentScreenshotUrl">
                            <img :src="order.paymentScreenshotUrl" :alt="labels.paymentScreenshot" class="h-16 w-16 rounded-lg border border-slate-200 object-cover">
                        </button>
                        <div class="grid gap-1 text-xs">
                            <p class="font-bold text-slate-700">{{ labels.paymentScreenshot }}</p>
                            <button type="button" class="w-fit font-bold text-teal-800 underline" @click="lightboxUrl = order.paymentScreenshotUrl">
                                {{ labels.viewScreenshot }}
                            </button>
                        </div>
                    </div>
                    <p v-if="order.paymentRejectionReason" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800">
                        {{ labels.rejectionReason }}: {{ order.paymentRejectionReason }}
                    </p>
                    <div class="grid gap-1.5">
                        <h2 class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ labels.items }}</h2>
                        <ul class="grid gap-2">
                            <li v-for="item in order.items" :key="item.id" class="grid gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs dark:border-slate-700 dark:bg-slate-900/60">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ item.name }}</span>
                                        <span class="rounded bg-slate-200/80 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            #{{ item.productId || '—' }} · {{ item.sku }}
                                        </span>
                                        <span v-if="item.size" class="rounded-full bg-teal-100 px-2 py-0.5 text-[10px] font-bold text-teal-900 dark:bg-teal-900/50 dark:text-teal-200">
                                            {{ $t('Size') }}: {{ item.size }}
                                        </span>
                                    </div>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="item.stockState === 'out'
                                            ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200'
                                            : (item.stockState === 'low'
                                                ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200'
                                                : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200')"
                                    >
                                        {{ item.stockLabel }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="item.isPlatform ? 'bg-indigo-50 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200' : 'bg-teal-50 text-teal-800 dark:bg-teal-900/40 dark:text-teal-200'"
                                    >
                                        {{ item.soldBy }}<template v-if="item.vendorId"> (#{{ item.vendorId }})</template> · {{ item.sourceType }}
                                    </span>
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">
                                        {{ item.price.toFixed(2) }} × {{ item.quantity }} = <strong>{{ (item.lineSubtotal ?? (item.price * item.quantity)).toFixed(2) }} ETB</strong> · {{ item.revenueStatus }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <form class="grid gap-2 border-t border-slate-100 pt-3" @submit.prevent="saveStatus(order)">
                        <div class="flex flex-wrap items-center gap-2">
                            <label :for="`payment-status-${order.id}`" class="text-xs font-bold">{{ labels.paymentStatus }}</label>
                            <select :id="`payment-status-${order.id}`" v-model="statusForms[order.id].status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                <option v-for="status in statusOptions" :key="status" :value="status">{{ status }}</option>
                            </select>
                            <button type="submit" :disabled="statusForms[order.id].processing" class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-bold text-white disabled:opacity-60">
                                {{ labels.saveStatus }}
                            </button>
                            <button
                                v-if="order.status !== 'Paid'"
                                type="button"
                                :disabled="statusForms[order.id].processing"
                                class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white disabled:opacity-60"
                                @click="approvePayment(order)"
                            >
                                {{ labels.approvePayment }}
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                v-model="statusForms[order.id].rejection_reason"
                                type="text"
                                maxlength="500"
                                :placeholder="labels.rejectionReason"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"
                            >
                            <button
                                type="button"
                                :disabled="statusForms[order.id].processing"
                                class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-bold text-white disabled:opacity-60"
                                @click="rejectPayment(order)"
                            >
                                {{ labels.rejectPayment }}
                            </button>
                        </div>
                        <p v-if="statusForms[order.id].errors.status" class="w-full text-xs text-rose-700">{{ statusForms[order.id].errors.status }}</p>
                    </form>
                </div>

                <form class="grid content-start gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700" @submit.prevent="saveTracking(order)">
                    <div>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ labels.deliveryStatus }}</p>
                        <p class="font-bold text-teal-900 dark:text-teal-300">{{ order.deliveryStatus }} · {{ order.currentLocation }}</p>
                        <p v-if="order.carrierName || order.carrierTrackingCode" class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                            {{ order.carrierName || $t('Carrier') }}<span v-if="order.carrierTrackingCode" class="font-mono"> · {{ order.carrierTrackingCode }}</span>
                        </p>
                    </div>
                    <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                        {{ labels.deliveryStatus }}
                        <select v-model="trackingForms[order.id].delivery_status" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            <option v-for="status in deliveryStatuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <span v-if="trackingForms[order.id].errors.delivery_status" class="font-medium text-rose-700">{{ trackingForms[order.id].errors.delivery_status }}</span>
                    </label>
                    <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                        {{ labels.currentLocation }}
                        <input v-model="trackingForms[order.id].location" type="text" maxlength="255" placeholder="Addis Ababa Hub / Gondar Post Office" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        <span v-if="trackingForms[order.id].errors.location" class="font-medium text-rose-700">{{ trackingForms[order.id].errors.location }}</span>
                    </label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ $t('Carrier') }}
                            <input v-model="trackingForms[order.id].carrier_name" type="text" maxlength="120" list="carrier-presets" placeholder="Ethiopian Postal Service / EMS" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                        <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ $t('Carrier tracking code') }}
                            <input v-model="trackingForms[order.id].carrier_tracking_code" type="text" maxlength="120" placeholder="ET-POST-..." class="rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                    </div>
                    <datalist id="carrier-presets">
                        <option value="Ethiopian Postal Service" />
                        <option value="EMS" />
                        <option value="Courier" />
                    </datalist>
                    <label class="grid gap-1 text-xs font-bold text-slate-700">
                        {{ labels.note }}
                        <textarea v-model="trackingForms[order.id].description" rows="2" maxlength="1000" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <span v-if="trackingForms[order.id].errors.description" class="font-medium text-rose-700">{{ trackingForms[order.id].errors.description }}</span>
                    </label>
                    <button type="submit" :disabled="trackingForms[order.id].processing" class="w-fit rounded-full bg-teal-800 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">
                        {{ labels.saveTracking }}
                    </button>
                </form>
            </div>

            <ol v-if="order.events.length" class="grid gap-3 border-l-2 border-teal-200 pl-4">
                <li v-for="event in order.events" :key="event.id" class="relative grid gap-1 text-xs text-slate-600">
                    <span class="absolute -left-[1.32rem] top-1 h-2 w-2 rounded-full bg-teal-700" aria-hidden="true" />
                    <span class="font-bold text-slate-800">{{ event.status }} · {{ event.location }}</span>
                    <p v-if="event.description">{{ event.description }}</p>
                    <time>{{ event.createdAt }}</time>
                </li>
            </ol>
        </article>

        <p v-if="!orders.data.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
            {{ labels.empty }}
        </p>

        <div
            v-if="lightboxUrl"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="lightboxUrl = null"
        >
            <div class="relative max-h-[90vh] max-w-3xl overflow-hidden rounded-2xl bg-white p-3 shadow-2xl">
                <button
                    type="button"
                    class="mb-2 ml-auto block rounded-lg bg-slate-900 px-3 py-1 text-xs font-bold text-white"
                    @click="lightboxUrl = null"
                >
                    ✕ {{ $t('Close') }}
                </button>
                <img :src="lightboxUrl" alt="Payment proof" class="max-h-[78vh] w-auto rounded-lg object-contain">
            </div>
        </div>

        <div
            v-if="editingOrder"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="editingOrder = null"
        >
            <article class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                <header class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 class="text-lg font-black text-slate-950">{{ labels.editOrder || 'Edit order' }} #{{ editingOrder.id }}</h2>
                    <button type="button" class="text-xs font-bold text-slate-600 hover:text-slate-900" @click="editingOrder = null">
                        {{ labels.cancel || 'Cancel' }}
                    </button>
                </header>
                <form class="grid gap-3 text-xs" @submit.prevent="submitOrderEdit">
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.shippingAddress }}
                        <input v-model="editOrderForm.shipping_address" type="text" maxlength="255" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editOrderForm.errors.shipping_address" class="text-rose-700">{{ editOrderForm.errors.shipping_address }}</span>
                    </label>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.phone }}
                        <input v-model="editOrderForm.phone" type="tel" maxlength="20" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editOrderForm.errors.phone" class="text-rose-700">{{ editOrderForm.errors.phone }}</span>
                    </label>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.paymentReference || 'Payment reference / transaction ID' }}
                        <input v-model="editOrderForm.transaction_id" type="text" maxlength="120" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editOrderForm.errors.transaction_id" class="text-rose-700">{{ editOrderForm.errors.transaction_id }}</span>
                    </label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1 font-bold text-slate-700">
                            {{ labels.status }}
                            <select v-model="editOrderForm.status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option v-for="st in statusOptions" :key="st" :value="st">{{ st }}</option>
                            </select>
                        </label>
                        <label class="grid gap-1 font-bold text-slate-700">
                            {{ labels.deliveryStatus }}
                            <select v-model="editOrderForm.delivery_status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option v-for="ds in deliveryStatuses" :key="ds" :value="ds">{{ ds }}</option>
                            </select>
                        </label>
                    </div>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.currentLocation }}
                        <input v-model="editOrderForm.current_location" type="text" maxlength="255" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editOrderForm.errors.current_location" class="text-rose-700">{{ editOrderForm.errors.current_location }}</span>
                    </label>
                    <div class="mt-2 flex justify-end gap-2">
                        <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 font-bold text-slate-700" @click="editingOrder = null">
                            {{ labels.cancel || 'Cancel' }}
                        </button>
                        <button type="submit" :disabled="editOrderForm.processing" class="rounded-full bg-teal-800 px-5 py-2 font-extrabold text-white disabled:opacity-60">
                            {{ labels.saveChanges || 'Save changes' }}
                        </button>
                    </div>
                </form>
            </article>
        </div>

        <nav v-if="orders.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Pagination">
            <Link
                v-for="link in orders.links"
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
