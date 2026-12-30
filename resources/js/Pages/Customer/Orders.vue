<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

defineProps({
    orders: {
        type: Array,
        required: true,
    },
    shopUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

function formatPrice(price) {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: 'ETB',
        currencyDisplay: 'code',
    }).format(Number(price));
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-5xl gap-5">
        <header>
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ labels.intro }}</p>
        </header>

        <div v-if="orders.length" class="grid gap-4">
            <article v-for="order in orders" :key="order.id" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ labels.order }} #{{ order.id }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ labels.placed }} {{ order.createdAt }}</p>
                        <p class="mt-1 font-mono text-sm font-bold text-slate-800">{{ order.trackingNumber }}</p>
                    </div>
                    <div class="grid justify-items-start gap-2 sm:justify-items-end">
                        <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-900">{{ order.status }}</span>
                        <Link :href="order.trackingUrl" class="text-sm font-bold text-teal-800 underline">
                            {{ labels.trackOrder }}
                        </Link>
                    </div>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.deliveryStatus }}</dt>
                        <dd class="mt-1">{{ order.deliveryStatus }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.currentLocation }}</dt>
                        <dd class="mt-1">{{ order.currentLocation }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.shippingAddress }}</dt>
                        <dd class="mt-1">{{ order.shippingAddress }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.phone }}</dt>
                        <dd class="mt-1">{{ order.phone }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.paymentMethod }}</dt>
                        <dd class="mt-1">{{ order.paymentMethodLabel }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-700">{{ labels.total }}</dt>
                        <dd class="mt-1 font-extrabold text-teal-900">{{ formatPrice(order.total) }}</dd>
                    </div>
                </dl>

                <div v-if="order.paymentDetails && order.status.toLowerCase() === 'pending'" class="grid gap-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                    <p class="font-bold text-amber-950">{{ labels.paymentAwaiting }}</p>
                    <p>{{ labels.sendPayment }}</p>
                    <p v-if="order.paymentDetails.bank_name">{{ labels.bank }} {{ order.paymentDetails.bank_name }}</p>
                    <p v-if="order.paymentDetails.account_name">{{ labels.accountName }} {{ order.paymentDetails.account_name }}</p>
                    <p v-if="order.paymentDetails.account_number">{{ labels.accountNumber }} {{ order.paymentDetails.account_number }}</p>
                    <p>{{ labels.paymentReference.replace(':id', String(order.id)) }}</p>
                    <p class="text-xs text-amber-900">{{ labels.adminConfirmation }}</p>
                </div>

                <div class="grid gap-2">
                    <h2 class="text-sm font-extrabold text-slate-800">{{ labels.items }}</h2>
                    <ul class="grid gap-2">
                        <li v-for="item in order.items" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                            <div class="grid gap-0.5">
                                <span class="font-semibold">
                                    {{ item.name }} × {{ item.quantity }}
                                    <span v-if="item.size" class="ml-1.5 inline-block rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-bold text-teal-900">
                                        {{ $t('Size') }}: {{ item.size }}
                                    </span>
                                </span>
                                <span class="text-xs text-slate-600">
                                    {{ $t('Sold by:') }} <strong>{{ item.soldBy }}</strong> · {{ item.sourceType }}
                                </span>
                            </div>
                            <span class="font-bold">{{ formatPrice(item.lineTotal) }}</span>
                        </li>
                    </ul>
                </div>

                <ol v-if="order.events.length" class="grid gap-2 border-l-2 border-teal-200 pl-4">
                    <li v-for="event in order.events" :key="event.id" class="relative grid gap-1 text-xs text-slate-600">
                        <span class="absolute -left-[1.32rem] top-1 h-2 w-2 rounded-full bg-teal-700" aria-hidden="true" />
                        <span class="font-bold text-slate-800">{{ event.status }} · {{ event.location }}</span>
                        <time>{{ event.createdAt }}</time>
                    </li>
                </ol>
            </article>
        </div>
        <div v-else class="grid justify-items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="text-lg font-bold text-slate-900">{{ labels.emptyTitle }}</h2>
            <p class="text-sm text-slate-600">{{ labels.emptyDescription }}</p>
            <Link :href="shopUrl" class="rounded-full bg-teal-800 px-5 py-3 text-sm font-bold text-white hover:bg-teal-900">
                {{ labels.startShopping }}
            </Link>
        </div>
    </section>
</template>
