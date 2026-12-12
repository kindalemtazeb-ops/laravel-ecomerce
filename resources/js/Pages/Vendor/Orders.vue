<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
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

const trackingForms = Object.fromEntries(props.orders.data.map((order) => [
    order.id,
    useForm({
        delivery_status: order.deliveryStatus,
        location: order.currentLocation ?? '',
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
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ labels.order }} #{{ order.id }} · {{ order.status }}</p>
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
                    <h2 class="text-sm font-extrabold text-slate-800">{{ labels.items }}</h2>
                    <ul class="grid gap-2">
                        <li v-for="item in order.items" :key="item.id" class="flex justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                            <span>{{ item.name }} × {{ item.quantity }}</span>
                        </li>
                    </ul>
                    <p class="text-sm"><strong>{{ labels.address }}:</strong> {{ order.shippingAddress }}</p>
                    <p class="text-sm"><strong>{{ labels.phone }}:</strong> {{ order.phone }}</p>
                    <Link :href="order.trackingUrl" class="w-fit text-sm font-bold text-teal-800 underline">{{ labels.trackingLink }}</Link>
                </section>

                <form class="grid content-start gap-3 rounded-xl border border-slate-200 p-4" @submit.prevent="saveTracking(order)">
                    <h2 class="text-sm font-extrabold text-slate-800">{{ labels.updateStatus }}</h2>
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
