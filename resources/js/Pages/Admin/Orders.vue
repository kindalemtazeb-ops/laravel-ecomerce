<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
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

const searchForm = useForm({ tracking_number: props.search });
const statusOptions = ['Pending', 'Paid', 'Completed', 'Cancelled'];
const trackingForms = Object.fromEntries(props.orders.data.map((order) => [
    order.id,
    useForm({
        delivery_status: order.deliveryStatus,
        location: order.currentLocation ?? '',
        description: '',
    }),
]));
const statusForms = Object.fromEntries(props.orders.data.map((order) => [
    order.id,
    useForm({ status: order.status }),
]));

function searchOrders() {
    searchForm.get(props.searchUrl, { preserveState: true, preserveScroll: true });
}

function saveTracking(order) {
    trackingForms[order.id].put(order.trackingUpdateUrl, { preserveScroll: true });
}

function saveStatus(order) {
    statusForms[order.id].put(order.statusUpdateUrl, { preserveScroll: true });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-7xl gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <Link href="/admin/dashboard" class="text-sm font-bold text-teal-800 hover:underline">{{ labels.adminDashboard }}</Link>
        </header>

        <form class="flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm" @submit.prevent="searchOrders">
            <label class="sr-only" for="tracking-number-search">{{ labels.search }}</label>
            <input id="tracking-number-search" v-model="searchForm.tracking_number" type="search" maxlength="14" :placeholder="labels.search" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" :disabled="searchForm.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">{{ labels.searchAction }}</button>
            <Link v-if="search" :href="searchUrl" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700">{{ labels.clear }}</Link>
        </form>

        <article v-for="order in orders.data" :key="order.id" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ labels.order }} #{{ order.id }} · {{ order.customer }}</p>
                    <p class="mt-1 font-mono text-sm font-bold text-slate-800">{{ order.trackingNumber }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ labels.placed }} {{ order.createdAt }}</p>
                </div>
                <Link :href="order.trackingUrl" class="text-sm font-bold text-teal-800 underline">{{ labels.tracking }}</Link>
            </header>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="grid content-start gap-3 text-sm">
                    <p><strong>{{ labels.status }}:</strong> {{ order.status }}</p>
                    <p><strong>{{ labels.total }}:</strong> {{ order.total }} ETB</p>
                    <p><strong>{{ labels.shippingAddress }}:</strong> {{ order.shippingAddress }}</p>
                    <p><strong>{{ labels.phone }}:</strong> {{ order.phone }}</p>
                    <div class="grid gap-2">
                        <h2 class="font-extrabold">{{ labels.items }}</h2>
                        <ul class="grid gap-2">
                            <li v-for="item in order.items" :key="item.id" class="rounded-lg bg-slate-50 px-3 py-2">
                                {{ item.name }} × {{ item.quantity }}
                            </li>
                        </ul>
                    </div>

                    <form class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3" @submit.prevent="saveStatus(order)">
                        <label :for="`payment-status-${order.id}`" class="text-xs font-bold">{{ labels.paymentStatus }}</label>
                        <select :id="`payment-status-${order.id}`" v-model="statusForms[order.id].status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                            <option v-for="status in statusOptions" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <button type="submit" :disabled="statusForms[order.id].processing" class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-bold text-white disabled:opacity-60">
                            {{ labels.saveStatus }}
                        </button>
                        <p v-if="statusForms[order.id].errors.status" class="w-full text-xs text-rose-700">{{ statusForms[order.id].errors.status }}</p>
                    </form>
                </div>

                <form class="grid content-start gap-3 rounded-xl border border-slate-200 p-4" @submit.prevent="saveTracking(order)">
                    <div>
                        <p class="text-xs font-bold text-slate-500">{{ labels.deliveryStatus }}</p>
                        <p class="font-bold text-teal-900">{{ order.deliveryStatus }} · {{ order.currentLocation }}</p>
                    </div>
                    <label class="grid gap-1 text-xs font-bold text-slate-700">
                        {{ labels.deliveryStatus }}
                        <select v-model="trackingForms[order.id].delivery_status" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option v-for="status in deliveryStatuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <span v-if="trackingForms[order.id].errors.delivery_status" class="font-medium text-rose-700">{{ trackingForms[order.id].errors.delivery_status }}</span>
                    </label>
                    <label class="grid gap-1 text-xs font-bold text-slate-700">
                        {{ labels.currentLocation }}
                        <input v-model="trackingForms[order.id].location" type="text" maxlength="255" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="trackingForms[order.id].errors.location" class="font-medium text-rose-700">{{ trackingForms[order.id].errors.location }}</span>
                    </label>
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

        <nav v-if="orders.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Pagination">
            <Link
                v-for="link in orders.links"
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
