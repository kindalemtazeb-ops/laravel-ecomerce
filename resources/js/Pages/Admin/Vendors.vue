<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    vendors: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

function approve(vendor) {
    router.patch(vendor.approveUrl, {}, { preserveScroll: true });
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
</template>
