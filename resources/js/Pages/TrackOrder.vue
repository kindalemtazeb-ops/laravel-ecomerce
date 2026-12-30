<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps({
    trackingNumber: {
        type: String,
        default: '',
    },
    searchUrl: {
        type: String,
        required: true,
    },
    order: {
        type: Object,
        default: null,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const form = useForm({
    tracking_number: props.trackingNumber,
});
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));
const statusClasses = {
    'Order Placed': 'bg-slate-100 text-slate-800 ring-slate-200',
    Packed: 'bg-indigo-100 text-indigo-800 ring-indigo-200',
    'In Transit': 'bg-blue-100 text-blue-800 ring-blue-200',
    'Out for Delivery': 'bg-amber-100 text-amber-900 ring-amber-200',
    Delivered: 'bg-emerald-100 text-emerald-800 ring-emerald-200',
};
const orderStatusClasses = computed(() => statusClasses[props.order?.statusKey] ?? 'bg-slate-100 text-slate-800 ring-slate-200');
const notFoundMessage = computed(() => props.labels.notFound.replace(':number', props.trackingNumber));
const user = computed(() => page.props.auth?.user ?? null);

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price));
}

function searchOrder() {
    form.get(props.searchUrl, {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <header class="mb-7">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-teal-700">{{ labels.eyebrow }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ labels.intro }}</p>
        </header>

        <form
            class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end"
            @submit.prevent="searchOrder"
        >
            <div class="flex-1">
                <label for="tracking_number" class="mb-2 block text-sm font-bold text-slate-800">
                    {{ labels.trackingNumber }}
                </label>
                <input
                    id="tracking_number"
                    v-model="form.tracking_number"
                    type="text"
                    placeholder="HC-2026-ABC123 / ET-POST-..."
                    maxlength="120"
                    autocomplete="off"
                    required
                    class="w-full rounded-xl border px-4 py-3 font-mono uppercase tracking-wide text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20 dark:bg-slate-800 dark:text-white"
                    :class="form.errors.tracking_number ? 'border-rose-300 dark:border-rose-700' : 'border-slate-300 dark:border-slate-600'"
                    :aria-invalid="Boolean(form.errors.tracking_number)"
                    aria-describedby="tracking-number-error"
                >
                <p
                    v-if="form.errors.tracking_number"
                    id="tracking-number-error"
                    class="mt-2 text-sm font-semibold text-rose-700"
                    role="alert"
                >
                    {{ form.errors.tracking_number }}
                </p>
            </div>
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-xl bg-teal-800 px-6 py-3 font-bold text-white transition hover:bg-teal-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-800 disabled:cursor-wait disabled:opacity-70"
            >
                {{ labels.trackOrder }}
            </button>
        </form>

        <div
            v-if="trackingNumber && !order"
            class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900"
            role="status"
        >
            {{ notFoundMessage }}
        </div>

        <section v-if="order" class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
            <div class="grid content-start gap-6">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-700 dark:bg-slate-900">
                    <div
                        v-if="order.isDelivered"
                        class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200"
                        role="status"
                    >
                        <p class="text-sm font-black">
                            ✓ {{ $t('Delivered — Tracking code expired / completed') }}
                        </p>
                        <p class="mt-1 text-xs">
                            {{ $t('Delivered on') }} <strong>{{ order.deliveredAt || order.updatedAt }}</strong>
                            <span v-if="order.currentLocation"> · {{ order.currentLocation }}</span>
                        </p>
                    </div>
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ labels.trackingNumber }}</p>
                            <p class="mt-1 break-all font-mono text-xl font-black text-slate-950 dark:text-white">{{ order.trackingNumber }}</p>
                        </div>
                        <span
                            class="inline-flex w-fit rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset"
                            :class="orderStatusClasses"
                        >
                            {{ order.status }}
                        </span>
                    </div>
                    <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-slate-800">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ labels.currentLocation }}</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ order.currentLocation }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ labels.lastUpdated }}</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ order.updatedAt }}</dd>
                        </div>
                        <div v-if="order.carrierName">
                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $t('Carrier') }}</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ order.carrierName }}</dd>
                        </div>
                        <div v-if="order.carrierTrackingCode">
                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $t('Carrier tracking code') }}</dt>
                            <dd class="mt-1 font-mono font-semibold text-slate-900 dark:text-slate-100">{{ order.carrierTrackingCode }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-extrabold text-slate-950">{{ labels.trackingHistory }}</h2>
                    <ol class="mt-5">
                        <li
                            v-for="(event, index) in order.events"
                            :key="event.id"
                            class="relative flex gap-4 pb-7 last:pb-0"
                        >
                            <span
                                v-if="index < order.events.length - 1"
                                class="absolute bottom-0 left-[11px] top-6 w-px bg-slate-200"
                                aria-hidden="true"
                            />
                            <span
                                class="relative z-10 mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                                :class="index === order.events.length - 1 ? 'bg-teal-700 text-white' : 'bg-teal-100 text-teal-800'"
                                aria-hidden="true"
                            >
                                <span class="h-2 w-2 rounded-full bg-current" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-start">
                                    <h3 class="font-bold text-slate-900">{{ event.status }}</h3>
                                    <time class="text-xs text-slate-500">{{ event.createdAt }}</time>
                                </div>
                                <p class="mt-1 text-sm font-medium text-slate-700">{{ event.location }}</p>
                                <p v-if="event.description" class="mt-1 text-sm leading-6 text-slate-600">
                                    {{ event.description }}
                                </p>
                            </div>
                        </li>
                        <li v-if="!order.events.length" class="text-sm text-slate-500">
                            {{ labels.trackingUpdates }}
                        </li>
                    </ol>
                </article>
            </div>

            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-extrabold text-slate-950">{{ labels.orderSummary }}</h2>
                <h3 class="mt-4 text-xs font-bold uppercase tracking-wide text-slate-500">{{ labels.itemsInOrder }}</h3>
                <ul class="mt-3 divide-y divide-slate-100">
                    <li
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-slate-800">{{ item.name }}</p>
                            <p class="mt-0.5 text-xs text-slate-600">
                                {{ $t('Sold by:') }} <strong>{{ item.soldBy }}</strong> · {{ item.sourceType }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                <span v-if="item.size" class="mr-2 font-semibold text-teal-800">{{ $t('Size') }}: {{ item.size }} ·</span>
                                {{ labels.quantity }}: {{ item.quantity }} · {{ formatPrice(item.unitPrice) }}
                            </p>
                        </div>
                        <span class="shrink-0 text-sm font-bold text-slate-900">{{ formatPrice(item.lineTotal) }}</span>
                    </li>
                </ul>
                <dl class="mt-4 flex justify-between gap-4 border-t border-slate-200 pt-4 text-base font-extrabold text-slate-900">
                    <dt>{{ labels.total }}</dt>
                    <dd class="text-teal-800">{{ formatPrice(order.total) }}</dd>
                </dl>
            </aside>
        </section>

        <p v-if="user" class="mt-8 text-center text-sm text-slate-600">
            {{ labels.allPurchases }}
            <Link :href="page.props.storefront.links.orders" class="font-bold text-teal-800 underline hover:text-teal-950">
                {{ labels.viewOrders }}
            </Link>
        </p>
    </main>
</template>
