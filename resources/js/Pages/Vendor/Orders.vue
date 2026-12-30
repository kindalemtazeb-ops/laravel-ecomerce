<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    orders: {
        type: Object,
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

const lightboxUrl = ref(null);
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

function saveTracking(order) {
    trackingForms[order.id].put(order.updateUrl, { preserveScroll: true });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-5">
        <header>
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ labels.intro }}</p>
        </header>

        <article v-for="order in orders.data" :key="order.id" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ labels.order }} #{{ order.id }} · {{ order.status }}</p>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                            :class="verificationBadgeClass[order.paymentVerificationState] || verificationBadgeClass.pending"
                        >
                            {{ order.paymentVerificationLabel }}
                        </span>
                    </div>
                    <p class="mt-1 font-mono text-lg font-black text-slate-950">{{ order.trackingNumber }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ labels.placed }} {{ order.createdAt }}</p>
                </div>
                <div class="text-sm">
                    <p class="font-bold text-teal-900">{{ order.deliveryStatus }}</p>
                    <p class="mt-1 text-slate-600">{{ order.currentLocation }}</p>
                </div>
            </header>

            <div class="grid gap-5 lg:grid-cols-2">
                <section class="grid content-start gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-900/60">
                        <p class="mb-2 text-[11px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.buyerDetails || $t('Buyer details') }}</p>
                        <dl class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.customer || $t('Customer') }}</dt>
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
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.tracking }}</dt>
                                <dd class="mt-0.5 font-mono font-bold text-slate-900 dark:text-slate-100">{{ order.trackingNumber || '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.paymentMethod }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-200">{{ order.paymentMethod || '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.address }}</dt>
                                <dd class="mt-0.5 text-slate-800 dark:text-slate-300">{{ order.shippingAddress || '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.items }}</h2>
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
                                <span>
                                    {{ $t('Sold by:') }} <strong>{{ item.soldBy }}</strong><template v-if="item.vendorId"> (#{{ item.vendorId }})</template> · {{ item.sourceType }}
                                </span>
                                <span class="font-semibold text-slate-700 dark:text-slate-200">
                                    {{ item.price.toFixed(2) }} × {{ item.quantity }} = <strong>{{ (item.lineSubtotal ?? (item.price * item.quantity)).toFixed(2) }} ETB</strong> · {{ item.revenueStatus }}
                                </span>
                            </div>
                        </li>
                    </ul>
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
                    <Link :href="order.trackingUrl" class="w-fit text-sm font-bold text-teal-800 underline">{{ labels.trackingLink }}</Link>
                </section>

                <form class="grid content-start gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700" @submit.prevent="saveTracking(order)">
                    <h2 class="text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ labels.updateStatus }}</h2>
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
                            <input v-model="trackingForms[order.id].carrier_name" type="text" maxlength="120" list="vendor-carrier-presets" placeholder="Ethiopian Postal Service / EMS" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                        <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ $t('Carrier tracking code') }}
                            <input v-model="trackingForms[order.id].carrier_tracking_code" type="text" maxlength="120" placeholder="ET-POST-..." class="rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                    </div>
                    <datalist id="vendor-carrier-presets">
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
                        {{ labels.save }}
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
