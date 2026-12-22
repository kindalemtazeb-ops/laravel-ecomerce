<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    vendors: {
        type: Object,
        required: true,
    },
    renewals: {
        type: Array,
        default: () => [],
    },
    labels: {
        type: Object,
        required: true,
    },
});

const lightboxUrl = ref(null);
const rejectionReasons = ref({});

function approve(vendor) {
    router.patch(vendor.approveUrl, {}, { preserveScroll: true });
}

function approveRenewal(renewal) {
    router.patch(renewal.approveUrl, {}, { preserveScroll: true });
}

function rejectRenewal(renewal) {
    const reason = (rejectionReasons.value[renewal.id] || '').trim() || 'Invalid payment screenshot.';
    useForm({ rejection_reason: reason }).patch(renewal.rejectUrl, { preserveScroll: true });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-5">
        <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
        <div v-if="vendors.data.length" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">{{ labels.shop }}</th>
                        <th class="px-4 py-3">{{ labels.user }}</th>
                        <th class="px-4 py-3">{{ labels.email }}</th>
                        <th class="px-4 py-3">{{ labels.transactionId }}</th>
                        <th class="px-4 py-3">{{ labels.status }}</th>
                        <th class="px-4 py-3">{{ labels.subscription }}</th>
                        <th class="px-4 py-3">{{ labels.remainingDays }}</th>
                        <th class="px-4 py-3">{{ labels.autoPublish }}</th>
                        <th class="px-4 py-3">{{ labels.action }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="vendor in vendors.data" :key="vendor.id">
                        <td class="px-4 py-3 font-bold text-slate-500">{{ vendor.id }}</td>
                        <td class="px-4 py-3 font-bold text-slate-900">{{ vendor.shopName }}</td>
                        <td class="px-4 py-3">{{ vendor.name }}</td>
                        <td class="px-4 py-3">{{ vendor.email }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ vendor.transactionId }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold">{{ vendor.status }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="block font-bold text-slate-800">{{ vendor.subscription?.status }}</span>
                            <span class="text-slate-500">{{ vendor.subscription?.billingCycle }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs font-bold text-teal-800">
                            {{ vendor.subscription?.remainingLabel }}
                            <span v-if="vendor.subscription?.expiresAt" class="block font-normal text-slate-500">{{ vendor.subscription.expiresAt }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs font-bold" :class="vendor.subscription?.canAutoPublish ? 'text-emerald-700' : 'text-amber-700'">
                            {{ vendor.subscription?.canAutoPublish ? labels.enabled : labels.restricted }}
                        </td>
                        <td class="px-4 py-3">
                            <button v-if="vendor.status.toLowerCase() !== 'approved'" type="button" class="font-bold text-emerald-700 hover:underline" @click="approve(vendor)">
                                {{ labels.approve }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
            {{ labels.empty }}
        </p>

        <section v-if="renewals.length" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-black text-slate-950">{{ labels.renewalsTitle }}</h2>
            <div class="grid gap-3">
                <article
                    v-for="renewal in renewals"
                    :key="renewal.id"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs"
                >
                    <div class="flex items-center gap-3">
                        <button v-if="renewal.screenshotUrl" type="button" @click="lightboxUrl = renewal.screenshotUrl">
                            <img :src="renewal.screenshotUrl" alt="Renewal proof" class="h-14 w-14 rounded-lg border border-slate-200 object-cover">
                        </button>
                        <div>
                            <p class="font-bold text-slate-900">{{ renewal.shopName }} · {{ renewal.amountEtb }} ETB ({{ renewal.paymentMethod }})</p>
                            <p class="text-slate-600">{{ renewal.vendorEmail }} · Ref: {{ renewal.paymentReference || '—' }} · {{ renewal.createdAt }}</p>
                            <p class="mt-0.5 font-bold" :class="renewal.status === 'Approved' ? 'text-emerald-700' : renewal.status === 'Rejected' ? 'text-rose-700' : 'text-amber-700'">
                                {{ renewal.status }}
                                <span v-if="renewal.rejectionReason"> — {{ renewal.rejectionReason }}</span>
                            </p>
                            <button v-if="renewal.screenshotUrl" type="button" class="mt-1 font-bold text-teal-800 underline" @click="lightboxUrl = renewal.screenshotUrl">
                                {{ labels.viewScreenshot }}
                            </button>
                        </div>
                    </div>
                    <div v-if="renewal.status === 'Pending'" class="flex flex-wrap items-center gap-2">
                        <button type="button" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white" @click="approveRenewal(renewal)">
                            {{ labels.approveRenewal }}
                        </button>
                        <input
                            v-model="rejectionReasons[renewal.id]"
                            type="text"
                            maxlength="500"
                            :placeholder="labels.rejectionReason"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs"
                        >
                        <button type="button" class="rounded-lg bg-rose-700 px-3 py-1.5 font-bold text-white" @click="rejectRenewal(renewal)">
                            {{ labels.rejectRenewal }}
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <nav v-if="vendors.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Pagination">
            <Link
                v-for="link in vendors.links"
                :key="`${link.label}-${link.url}`"
                :href="link.url ?? '#'"
                class="rounded-lg border px-3 py-2 text-sm font-semibold"
                :class="link.active ? 'border-teal-800 bg-teal-800 text-white' : 'border-slate-300 bg-white text-slate-700'"
                :aria-disabled="!link.url"
                v-html="link.label"
            />
        </nav>
    </section>

    <div
        v-if="lightboxUrl"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4"
        role="dialog"
        aria-modal="true"
        @click.self="lightboxUrl = null"
    >
        <div class="relative max-h-[90vh] max-w-3xl overflow-hidden rounded-2xl bg-white p-3 shadow-2xl">
            <button type="button" class="mb-2 ml-auto block rounded-lg bg-slate-900 px-3 py-1 text-xs font-bold text-white" @click="lightboxUrl = null">
                ✕ Close
            </button>
            <img :src="lightboxUrl" alt="Renewal proof" class="max-h-[78vh] w-auto rounded-lg object-contain">
        </div>
    </div>
</template>
