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
const inspectingReasonVendor = ref(null);
const rejectionReasons = ref({});
const editingVendor = ref(null);
const editVendorForm = useForm({
    shop_name: '',
    user_name: '',
    email: '',
    status: 'pending',
    subscription_status: 'active',
    subscription_expires_at: '',
});

function approve(vendor) {
    router.patch(vendor.approveUrl, {}, { preserveScroll: true });
}

function rejectVendor(vendor) {
    const reason = window.prompt(`${props.labels.rejectionReason || 'Rejection reason'} (${props.labels.optional || 'optional'})`, '');
    if (reason === null) return;
    router.patch(vendor.rejectUrl, { reason: reason.trim() }, { preserveScroll: true });
}

function suspendVendor(vendor) {
    const reason = window.prompt(`${props.labels.rejectionReason || 'Reason'} (${props.labels.optional || 'optional'})`, '');
    if (reason === null) return;
    router.patch(vendor.suspendUrl, { reason: reason.trim() }, { preserveScroll: true });
}

function openEditVendor(vendor) {
    editingVendor.value = vendor;
    editVendorForm.shop_name = vendor.shopName ?? '';
    editVendorForm.user_name = vendor.name ?? '';
    editVendorForm.email = vendor.email ?? '';
    editVendorForm.status = vendor.rawStatus ?? 'pending';
    editVendorForm.subscription_status = vendor.rawSubscriptionStatus ?? 'active';
    editVendorForm.subscription_expires_at = vendor.subscriptionExpiresAt ?? '';
    editVendorForm.clearErrors();
}

function extendThirtyDays() {
    const base = editVendorForm.subscription_expires_at
        ? new Date(editVendorForm.subscription_expires_at)
        : new Date();
    const effective = Number.isNaN(base.getTime()) || base < new Date() ? new Date() : base;
    effective.setDate(effective.getDate() + 30);
    editVendorForm.subscription_expires_at = effective.toISOString().slice(0, 10);
    editVendorForm.subscription_status = 'active';
}

function submitVendorEdit() {
    if (!editingVendor.value) return;

    editVendorForm.put(editingVendor.value.updateUrl, {
        preserveScroll: true,
        onSuccess: () => {
            editingVendor.value = null;
        },
    });
}

function deleteVendor(vendor) {
    if (window.confirm(props.labels.deleteConfirm || 'Are you sure you want to delete this vendor?')) {
        router.delete(vendor.deleteUrl, { preserveScroll: true });
    }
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

    <section class="mx-auto grid min-w-0 max-w-7xl gap-5">
        <h1 class="text-2xl font-black text-slate-950 dark:text-white">{{ labels.pageTitle }}</h1>
        <div v-if="vendors.data.length" class="w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <table class="w-full min-w-[920px] border-collapse text-left text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 whitespace-normal dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        <th class="sticky top-0 z-10 w-8 bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">#</th>
                        <th class="sticky top-0 z-10 min-w-[130px] bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.shop }} / {{ labels.user }}</th>
                        <th class="sticky top-0 z-10 min-w-[140px] bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.email }}</th>
                        <th class="sticky top-0 z-10 min-w-[110px] bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.phone || $t('Phone') }}</th>
                        <th class="sticky top-0 z-10 min-w-[130px] bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.verification || $t('Verification') }}</th>
                        <th class="sticky top-0 z-10 min-w-[140px] whitespace-nowrap bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.paymentProof || labels.transactionId }}</th>
                        <th class="sticky top-0 z-10 min-w-[100px] whitespace-nowrap bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ labels.status }}</th>
                        <th class="sticky top-0 z-10 min-w-[150px] whitespace-nowrap bg-slate-50 px-2.5 py-2.5 dark:bg-slate-800">{{ $t('Plan / Access') }}</th>
                        <th class="sticky top-0 z-10 min-w-[155px] whitespace-nowrap border-l border-slate-200 bg-slate-50 px-2.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">{{ labels.action }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr v-for="vendor in vendors.data" :key="vendor.id">
                        <td class="w-8 px-2.5 py-2.5 font-bold text-slate-500 dark:text-slate-400">{{ vendor.id }}</td>
                        <td class="min-w-[130px] max-w-[165px] px-2.5 py-2.5">
                            <span class="block truncate font-bold text-slate-900 dark:text-white" :title="vendor.shopName">{{ vendor.shopName }}</span>
                            <span class="mt-0.5 block truncate text-[11px] text-slate-500 dark:text-slate-400" :title="vendor.name">{{ vendor.name }}</span>
                        </td>
                        <td class="min-w-[140px] max-w-[180px] px-2.5 py-2.5 text-xs text-slate-700 dark:text-slate-300">
                            <span class="block truncate" :title="vendor.email">{{ vendor.email }}</span>
                        </td>
                        <td class="min-w-[110px] px-2.5 py-2.5 font-mono text-xs">
                            <span class="block whitespace-nowrap font-semibold text-slate-800 dark:text-slate-200">{{ vendor.phoneE164 || '—' }}</span>
                            <span v-if="vendor.countryCode" class="text-[11px] text-slate-500 dark:text-slate-400">{{ vendor.countryCode }}</span>
                        </td>
                        <td class="min-w-[130px] px-2.5 py-2.5 text-xs">
                            <span class="inline-block rounded-full bg-teal-50 px-2 py-0.5 text-[11px] font-bold text-teal-800 dark:bg-teal-950/60 dark:text-teal-300">{{ vendor.verificationMethodLabel }}</span>
                            <span class="mt-1 block text-[11px] text-slate-600 dark:text-slate-400">
                                {{ labels.emailVerified || $t('Email verified') }}: {{ vendor.emailVerifiedAt || (labels.notVerified || $t('Not verified')) }}
                            </span>
                            <span class="block text-[11px] text-slate-600 dark:text-slate-400">
                                {{ labels.phoneVerified || $t('Phone verified') }}: {{ vendor.phoneVerifiedAt || (labels.notVerified || $t('Not verified')) }}
                            </span>
                        </td>
                        <td class="min-w-[140px] max-w-[165px] px-2.5 py-2.5 text-xs">
                            <div class="flex flex-col items-start gap-1">
                                <span class="inline-block rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-900 dark:bg-amber-950/60 dark:text-amber-300">
                                    {{ vendor.paymentMethodLabel || '—' }}
                                </span>
                                <span class="w-full max-w-[145px] truncate font-mono text-[11px] text-slate-800 dark:text-slate-200" :title="vendor.transactionId || ''">
                                    {{ vendor.transactionId || '—' }}
                                </span>
                                <button v-if="vendor.paymentScreenshotUrl" type="button" class="shrink-0" @click="lightboxUrl = vendor.paymentScreenshotUrl">
                                    <img :src="vendor.paymentScreenshotUrl" :alt="labels.paymentProof || 'Payment proof'" class="h-9 w-9 rounded-md border border-slate-200 object-cover dark:border-slate-700">
                                </button>
                                <button v-if="vendor.paymentScreenshotUrl" type="button" class="text-left text-[11px] font-bold text-teal-800 underline hover:text-teal-950 dark:text-teal-300" @click="lightboxUrl = vendor.paymentScreenshotUrl">
                                    {{ labels.viewScreenshot }}
                                </button>
                            </div>
                        </td>
                        <td class="min-w-[100px] overflow-visible whitespace-nowrap px-2.5 py-2.5">
                            <span
                                class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="vendor.rawStatus === 'approved'
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : vendor.rawStatus === 'rejected' || vendor.rawStatus === 'suspended'
                                        ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300'
                                        : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300'"
                            >
                                {{ vendor.status }}
                            </span>
                            <div v-if="vendor.statusReason || vendor.appealSubmittedAt || vendor.moderationHistory?.length" class="mt-1 grid gap-0.5">
                                <span
                                    v-if="vendor.appealSubmittedAt"
                                    class="inline-flex w-fit items-center rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300"
                                >
                                    {{ $t('Appeal / Proof submitted') }}
                                </span>
                                <button
                                    type="button"
                                    class="w-fit text-[11px] font-bold text-teal-800 underline hover:text-teal-950 dark:text-teal-300"
                                    @click="inspectingReasonVendor = vendor"
                                >
                                    {{ $t('View reason') }}
                                </button>
                            </div>
                            <p v-if="vendor.statusUpdatedAt" class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                {{ vendor.statusUpdatedAt }}
                            </p>
                        </td>
                        <td class="min-w-[150px] px-2.5 py-2.5 text-xs leading-snug">
                            <p v-if="vendor.subscription?.planLabel" class="font-semibold text-slate-700 dark:text-slate-200">
                                {{ vendor.subscription.planLabel }} · {{ vendor.subscription.formattedAmount }}
                            </p>
                            <p class="font-bold text-slate-800 dark:text-slate-100">
                                {{ vendor.subscription?.status }}
                                <span v-if="vendor.subscription?.remainingLabel" class="block font-semibold text-teal-800 dark:text-teal-300">
                                    {{ vendor.subscription.remainingLabel }}
                                </span>
                            </p>
                            <p
                                class="mt-0.5 text-[11px] font-semibold"
                                :class="vendor.subscription?.canAutoPublish ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'"
                            >
                                {{ vendor.subscription?.canAutoPublish ? labels.enabled : labels.restricted }}
                            </p>
                            <p v-if="vendor.subscription?.expiresAt" class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ vendor.subscription.expiresAt }}
                            </p>
                        </td>
                        <td class="min-w-[155px] border-l border-slate-200 bg-white px-2.5 py-2.5 dark:border-slate-700 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    v-if="vendor.rawStatus !== 'approved'"
                                    type="button"
                                    class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-emerald-700"
                                    @click="approve(vendor)"
                                >
                                    {{ vendor.rawStatus === 'rejected' || vendor.rawStatus === 'suspended' ? (labels.restore || $t('Restore / Re-approve')) : labels.approve }}
                                </button>
                                <button
                                    v-if="vendor.rawStatus === 'pending'"
                                    type="button"
                                    class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
                                    @click="rejectVendor(vendor)"
                                >
                                    {{ labels.reject || $t('Reject') }}
                                </button>
                                <button
                                    v-if="vendor.rawStatus === 'approved'"
                                    type="button"
                                    class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
                                    @click="suspendVendor(vendor)"
                                >
                                    {{ labels.suspend || $t('Suspend') }}
                                </button>
                                <button type="button" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-teal-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-teal-300 dark:hover:bg-slate-700" @click="openEditVendor(vendor)">
                                    {{ labels.edit || 'Edit' }}
                                </button>
                                <button type="button" class="rounded-md border border-rose-300 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300" @click="deleteVendor(vendor)">
                                    {{ labels.delete || 'Delete' }}
                                </button>
                            </div>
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
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ renewal.shopName }} · <span v-if="renewal.planLabel">{{ renewal.planLabel }} · </span>{{ Number(renewal.amountEtb).toLocaleString() }} ETB ({{ renewal.paymentMethod }})
                            </p>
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
                            {{ labels.approveRenewal }} (+{{ renewal.planDays }}d)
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
                v-html="$t(link.label)"
            />
        </nav>
    </section>

    <div
        v-if="editingVendor"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        role="dialog"
        aria-modal="true"
        @click.self="editingVendor = null"
    >
        <article class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <header class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3">
                <h2 class="text-lg font-black text-slate-950">{{ labels.editVendorTitle || 'Edit vendor' }}</h2>
                <button type="button" class="text-xs font-bold text-slate-600 hover:text-slate-900" @click="editingVendor = null">
                    {{ labels.cancel || 'Cancel' }}
                </button>
            </header>
            <form class="grid gap-3 text-xs" @submit.prevent="submitVendorEdit">
                <label class="grid gap-1 font-bold text-slate-700">
                    {{ labels.shop }}
                    <input v-model="editVendorForm.shop_name" type="text" maxlength="255" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <span v-if="editVendorForm.errors.shop_name" class="text-rose-700">{{ editVendorForm.errors.shop_name }}</span>
                </label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.user }}
                        <input v-model="editVendorForm.user_name" type="text" maxlength="255" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editVendorForm.errors.user_name" class="text-rose-700">{{ editVendorForm.errors.user_name }}</span>
                    </label>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.email }}
                        <input v-model="editVendorForm.email" type="email" maxlength="255" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editVendorForm.errors.email" class="text-rose-700">{{ editVendorForm.errors.email }}</span>
                    </label>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.status }}
                        <select v-model="editVendorForm.status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            <option value="pending">{{ $t('Pending') }}</option>
                            <option value="approved">{{ $t('Approved') }}</option>
                            <option value="rejected">{{ $t('Rejected') }}</option>
                            <option value="suspended">{{ $t('Suspended') }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.subscription }}
                        <select v-model="editVendorForm.subscription_status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="active">{{ $t('Active') }}</option>
                            <option value="pending_renewal">{{ $t('Pending renewal') }}</option>
                            <option value="expired">Expired</option>
                            <option value="rejected">{{ $t('Rejected') }}</option>
                        </select>
                    </label>
                </div>
                <label class="grid gap-1 font-bold text-slate-700">
                    {{ labels.expiresAt || 'Subscription expiry date' }}
                    <div class="flex items-center gap-2">
                        <input v-model="editVendorForm.subscription_expires_at" type="date" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="button" class="rounded-lg border border-teal-700 bg-teal-50 px-3 py-2 text-xs font-bold text-teal-800 hover:bg-teal-100" @click="extendThirtyDays">
                            +30 days
                        </button>
                    </div>
                    <span v-if="editVendorForm.errors.subscription_expires_at" class="text-rose-700">{{ editVendorForm.errors.subscription_expires_at }}</span>
                </label>
                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 font-bold text-slate-700" @click="editingVendor = null">
                        {{ labels.cancel || 'Cancel' }}
                    </button>
                    <button type="submit" :disabled="editVendorForm.processing" class="rounded-full bg-teal-800 px-5 py-2 font-extrabold text-white disabled:opacity-60">
                        {{ labels.saveChanges || 'Save changes' }}
                    </button>
                </div>
            </form>
        </article>
    </div>

    <div
        v-if="inspectingReasonVendor"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        role="dialog"
        aria-modal="true"
        @click.self="inspectingReasonVendor = null"
    >
        <article class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <header class="mb-3 flex items-center justify-between border-b border-slate-200 pb-2.5 dark:border-slate-700">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-black text-slate-950 dark:text-white">
                        {{ inspectingReasonVendor.shopName }}
                    </h2>
                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">
                        {{ inspectingReasonVendor.status }}
                    </span>
                </div>
                <button type="button" class="text-xs font-bold text-slate-600 hover:text-slate-900 dark:text-slate-300" @click="inspectingReasonVendor = null">
                    {{ labels.cancel || $t('Close') }}
                </button>
            </header>
            <div class="grid gap-3 text-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        {{ $t('Admin note') }}
                    </p>
                    <p class="mt-1 whitespace-pre-line text-slate-800 dark:text-slate-200">
                        {{ inspectingReasonVendor.statusReason || $t('No specific reason was provided. Contact support for details.') }}
                    </p>
                    <p v-if="inspectingReasonVendor.statusUpdatedAt" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ $t('Updated on') }}: {{ inspectingReasonVendor.statusUpdatedAt }}
                    </p>
                </div>
                <div v-if="inspectingReasonVendor.appealSubmittedAt" class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 dark:border-indigo-800 dark:bg-indigo-950/40">
                    <p class="text-xs font-bold uppercase tracking-wide text-indigo-800 dark:text-indigo-300">
                        {{ $t('Appeal / Proof submitted') }} · {{ inspectingReasonVendor.appealSubmittedAt }}
                    </p>
                    <p v-if="inspectingReasonVendor.appealReference" class="mt-1 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                        {{ $t('Payment reference (optional)') }}: {{ inspectingReasonVendor.appealReference }}
                    </p>
                    <p v-if="inspectingReasonVendor.appealNote" class="mt-1 whitespace-pre-line text-xs text-slate-800 dark:text-slate-200">
                        {{ inspectingReasonVendor.appealNote }}
                    </p>
                    <template v-if="inspectingReasonVendor.appealProofUrl">
                        <a
                            v-if="inspectingReasonVendor.appealProofUrl.toLowerCase().endsWith('.pdf')"
                            :href="inspectingReasonVendor.appealProofUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-block text-xs font-bold text-teal-800 underline dark:text-teal-300"
                        >
                            {{ $t('Open proof file') }}
                        </a>
                        <button
                            v-else
                            type="button"
                            class="mt-2 inline-block text-xs font-bold text-teal-800 underline dark:text-teal-300"
                            @click="lightboxUrl = inspectingReasonVendor.appealProofUrl"
                        >
                            {{ labels.viewScreenshot }}
                        </button>
                    </template>
                </div>
                <div v-if="inspectingReasonVendor.moderationHistory?.length" class="border-t border-slate-200 pt-3 dark:border-slate-700">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        {{ $t('Audit history') }}
                    </p>
                    <ul class="mt-2 grid max-h-40 gap-1.5 overflow-y-auto text-xs">
                        <li
                            v-for="(entry, idx) in inspectingReasonVendor.moderationHistory"
                            :key="idx"
                            class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                        >
                            <span class="font-bold text-slate-900 dark:text-white">{{ entry.action }}</span>
                            <span class="text-slate-500 dark:text-slate-400"> · {{ entry.timestamp }}</span>
                            <span v-if="entry.note" class="mt-0.5 block">{{ entry.note }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </article>
    </div>

    <div
        v-if="lightboxUrl"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4"
        role="dialog"
        aria-modal="true"
        @click.self="lightboxUrl = null"
    >
        <div class="relative max-h-[90vh] max-w-3xl overflow-hidden rounded-2xl bg-white p-3 shadow-2xl">
            <button type="button" class="mb-2 ml-auto block rounded-lg bg-slate-900 px-3 py-1 text-xs font-bold text-white" @click="lightboxUrl = null">
                ✕ {{ $t('Close') }}
            </button>
            <img :src="lightboxUrl" alt="Renewal proof" class="max-h-[78vh] w-auto rounded-lg object-contain">
        </div>
    </div>
</template>
