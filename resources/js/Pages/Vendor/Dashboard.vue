<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    vendor: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    links: {
        type: Object,
        required: true,
    },
    paymentUrl: {
        type: String,
        required: true,
    },
    renewUrl: {
        type: String,
        required: true,
    },
    plans: {
        type: Array,
        default: () => [],
    },
    appealUrl: {
        type: String,
        default: '/vendor/appeal',
    },
    profilePhotoUrl: {
        type: String,
        required: true,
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
const photoForm = useForm({ profile_photo: null });
const renewForm = useForm({
    subscription_plan: props.vendor?.subscription?.planKey ?? 'monthly',
    payment_method: 'telebirr',
    payment_reference: '',
    screenshot: null,
});
const appealForm = useForm({
    subscription_plan: props.vendor?.subscription?.planKey ?? 'monthly',
    appeal_note: props.vendor?.appeal?.note ?? '',
    appeal_reference: props.vendor?.appeal?.reference ?? '',
    appeal_proof: null,
});

const selectedRenewPlan = computed(() => {
    const found = props.plans.find((plan) => plan.key === renewForm.subscription_plan);
    if (found) {
        return found;
    }

    return {
        key: props.vendor?.subscription?.planKey ?? 'monthly',
        label: props.vendor?.subscription?.planLabel ?? 'Monthly',
        formattedAmount: props.vendor?.subscription?.formattedAmount ?? '1,000 ETB',
        durationLabel: props.vendor?.subscription?.billingCycle ?? '30 days',
    };
});

const renewTitleText = computed(() => {
    const amount = selectedRenewPlan.value?.formattedAmount;
    return amount ? `${props.labels.renewTitle} (${amount})` : props.labels.renewTitle;
});

const renewHintText = computed(() => {
    const template = props.labels.renewHintTemplate || '';
    return template
        .replace(':amount', selectedRenewPlan.value?.formattedAmount ?? '')
        .replace(':duration', selectedRenewPlan.value?.durationLabel ?? '');
});

function uploadPhoto() {
    photoForm.post(props.profilePhotoUrl, { forceFormData: true, preserveScroll: true });
}

function submitRenewal() {
    renewForm.post(props.renewUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => renewForm.reset('payment_reference', 'screenshot'),
    });
}

function submitAppeal() {
    appealForm.post(props.appealUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => appealForm.reset('appeal_proof'),
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-6">
        <div>
            <p class="mb-3 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">
                {{ labels.sellerSetup }} <span class="px-1 text-slate-300">/</span> {{ labels.step }}
            </p>
            <ol class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <li
                    v-for="(step, index) in [labels.createAccount, labels.verifySecurity, labels.paySubscription, labels.adminApproval]"
                    :key="step"
                    :aria-current="!vendor.isApproved && index === 3 ? 'step' : undefined"
                    class="rounded-xl border px-3 py-2.5 text-xs font-semibold"
                    :class="vendor.isApproved || index < 3 ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-950'"
                >
                    {{ step }}
                </li>
            </ol>
            <p class="mt-2 text-right text-xs font-semibold text-slate-600">{{ labels.progress }}</p>
        </div>

        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p
                    class="text-xs font-bold uppercase tracking-[0.18em]"
                    :class="vendor.rawStatus === 'approved'
                        ? 'text-teal-800 dark:text-teal-400'
                        : vendor.rawStatus === 'suspended' || vendor.rawStatus === 'rejected'
                            ? 'text-rose-700 dark:text-rose-400'
                            : 'text-amber-700 dark:text-amber-400'"
                >
                    {{ vendor.rawStatus === 'approved' ? labels.approved : vendor.rawStatus === 'suspended' ? (labels.suspended || vendor.status) : vendor.rawStatus === 'rejected' ? (labels.rejected || vendor.status) : labels.pending }}
                </p>
                <h1 class="mt-1 text-2xl font-black text-slate-950 dark:text-white">{{ vendor.shopName }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ labels.welcome }}</p>
            </div>
            <Link v-if="vendor.isApproved && vendor.subscription?.canAutoPublish" :href="links.createProduct" class="rounded-full bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">
                {{ labels.addProduct }}
            </Link>
        </header>

        <div
            v-if="vendor.rawStatus === 'suspended' || vendor.rawStatus === 'rejected'"
            class="grid gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200"
            role="alert"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-bold">
                    {{ vendor.rawStatus === 'suspended' ? labels.suspendedNotice : labels.rejectedNotice }}
                </p>
                <div class="flex items-center gap-2">
                    <span
                        v-if="vendor.appeal?.submittedAt"
                        class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200"
                    >
                        {{ labels.appealSubmittedBadge || $t('Appeal submitted') }}
                    </span>
                    <span v-if="vendor.statusUpdatedAt" class="text-[11px] font-semibold opacity-80">
                        {{ labels.updatedOn || $t('Updated on') }}: {{ vendor.statusUpdatedAt }}
                    </span>
                </div>
            </div>
            <p class="text-xs">
                <strong>{{ labels.adminNote }}:</strong> {{ vendor.statusReason || labels.noReasonProvided || $t('No specific reason was provided. Contact support for details.') }}
            </p>

            <div class="rounded-lg border border-rose-200/80 bg-white/90 p-3 text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-100">
                <h2 class="text-xs font-extrabold uppercase tracking-wide text-slate-800 dark:text-slate-200">
                    {{ labels.appealTitle }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                    {{ vendor.resolutionType === 'payment' ? labels.appealPaymentHint : labels.appealHint }}
                </p>
                <div
                    v-if="vendor.appeal?.submittedAt"
                    class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200"
                    role="status"
                >
                    <p class="font-bold">
                        {{ labels.submittedConfirmation || 'Successfully submitted — awaiting admin approval' }}
                    </p>
                    <p class="mt-0.5 text-[11px] opacity-90">
                        {{ vendor.appeal.submittedAt }}
                        <span v-if="vendor.appeal.reference"> · {{ labels.referenceLabel || 'Reference' }}: <span class="font-mono font-semibold">{{ vendor.appeal.reference }}</span></span>
                    </p>
                </div>
                <form class="mt-3 grid gap-3 sm:grid-cols-2" enctype="multipart/form-data" @submit.prevent="submitAppeal">
                    <template v-if="vendor.resolutionType === 'payment'">
                        <label v-if="plans.length" class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ labels.appealPlanLabel || 'Subscription plan' }}
                            <select
                                v-model="appealForm.subscription_plan"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                            >
                                <option v-for="plan in plans" :key="plan.key" :value="plan.key">
                                    {{ plan.label }} — {{ plan.formattedAmount }} ({{ plan.durationLabel }})
                                </option>
                            </select>
                            <span v-if="appealForm.errors.subscription_plan" class="text-xs font-semibold text-rose-700 dark:text-rose-400">
                                {{ appealForm.errors.subscription_plan }}
                            </span>
                        </label>
                        <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ labels.appealProofLabel }}
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp,application/pdf"
                                required
                                class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-600 dark:bg-slate-800"
                                @change="appealForm.appeal_proof = $event.target.files?.[0] ?? null"
                            >
                            <span v-if="appealForm.errors.appeal_proof" class="text-rose-700 dark:text-rose-400">{{ appealForm.errors.appeal_proof }}</span>
                        </label>
                        <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ labels.appealReferenceLabel }}
                            <input
                                v-model="appealForm.appeal_reference"
                                type="text"
                                maxlength="120"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                            >
                            <span v-if="appealForm.errors.appeal_reference" class="text-rose-700 dark:text-rose-400">{{ appealForm.errors.appeal_reference }}</span>
                        </label>
                        <label class="grid gap-1 text-xs font-bold text-slate-700 sm:col-span-2 dark:text-slate-200">
                            {{ labels.appealNoteLabel }}
                            <textarea
                                v-model="appealForm.appeal_note"
                                rows="2"
                                maxlength="1000"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <span v-if="appealForm.errors.appeal_note" class="text-rose-700 dark:text-rose-400">{{ appealForm.errors.appeal_note }}</span>
                        </label>
                    </template>
                    <label v-else class="grid gap-1 text-xs font-bold text-slate-700 sm:col-span-2 dark:text-slate-200">
                        {{ labels.appealNoteLabel }}
                        <textarea
                            v-model="appealForm.appeal_note"
                            rows="2"
                            maxlength="1000"
                            required
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <span v-if="appealForm.errors.appeal_note" class="text-rose-700 dark:text-rose-400">{{ appealForm.errors.appeal_note }}</span>
                    </label>
                    <div class="flex items-end sm:col-span-2">
                        <button
                            type="submit"
                            :disabled="appealForm.processing"
                            class="rounded-full bg-teal-800 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-teal-900 disabled:opacity-60"
                        >
                            {{ labels.appealSubmit }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-800">
            <div class="flex items-center gap-4">
                <img v-if="vendor.profilePhoto" :src="vendor.profilePhoto" :alt="vendor.shopName" class="h-16 w-16 rounded-full border border-slate-200 object-cover dark:border-slate-600">
                <div v-else class="flex h-16 w-16 items-center justify-center rounded-full bg-teal-50 text-2xl font-black text-teal-900 dark:bg-teal-950 dark:text-teal-300">
                    {{ vendor.shopName.slice(0, 1).toUpperCase() }}
                </div>
                <div>
                    <h2 class="font-extrabold text-slate-900 dark:text-white">{{ labels.profilePhoto }}</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ labels.photoHint }}</p>
                </div>
            </div>
            <form class="grid gap-2 sm:flex sm:items-center" enctype="multipart/form-data" @submit.prevent="uploadPhoto">
                <input type="file" accept="image/jpeg,image/png,image/webp" required class="max-w-full text-xs text-slate-600 dark:text-slate-300" @input="photoForm.profile_photo = $event.target.files[0] ?? null">
                <button type="submit" :disabled="photoForm.processing" class="rounded-lg bg-indigo-700 px-4 py-2 text-xs font-extrabold text-white hover:bg-indigo-800 disabled:opacity-60">
                    {{ vendor.profilePhoto ? labels.changePhoto : labels.uploadPhoto }}
                </button>
                <span v-if="photoForm.errors.profile_photo" class="text-xs text-rose-700 dark:text-rose-400">{{ photoForm.errors.profile_photo || labels.photoError }}</span>
            </form>
        </section>

        <div v-if="vendor.rawStatus === 'pending'" class="grid gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
            <p>{{ labels.pendingNotice }}</p>
            <p v-if="vendor.transactionId">{{ labels.transactionId }}: <strong class="font-mono">{{ vendor.transactionId }}</strong></p>
            <div v-else class="grid gap-2">
                <p>{{ labels.paymentNotice }}</p>
                <Link :href="paymentUrl" class="w-fit font-bold underline">{{ labels.paymentNotice }}</Link>
            </div>
        </div>

        <div v-if="vendor.subscription" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.subscriptionStatus }}</p>
                <p class="mt-1 text-base font-black text-slate-900 dark:text-white">{{ vendor.subscription.status }}</p>
                <p v-if="vendor.subscription.planLabel" class="mt-0.5 text-xs font-semibold text-teal-800 dark:text-teal-300">
                    {{ vendor.subscription.planLabel }} · {{ vendor.subscription.formattedAmount }}
                </p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.billingCycle }}</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ vendor.subscription.billingCycle }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.remainingDays }}</p>
                <p class="mt-1 text-sm font-extrabold text-teal-800 dark:text-teal-300">
                    {{ vendor.subscription.remainingLabel }}
                    <span v-if="vendor.subscription.expiresAt" class="block text-xs font-normal text-slate-500 dark:text-slate-400">
                        {{ vendor.subscription.expiresAt }}
                    </span>
                </p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ labels.directPublish }}</p>
                <p class="mt-1 text-xs font-bold" :class="vendor.subscription.canAutoPublish ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'">
                    {{ vendor.subscription.canAutoPublish ? labels.directPublishEnabled : labels.directPublishRestricted }}
                </p>
            </div>
        </div>

        <section
            v-if="vendor.isApproved && (vendor.subscription?.isExpired || vendor.subscription?.isPendingRenewal || (vendor.subscription?.remainingDays ?? 30) <= 7)"
            class="grid gap-4 rounded-2xl border border-amber-300 bg-amber-50 p-5 shadow-sm dark:border-amber-700 dark:bg-amber-950/30"
        >
            <div>
                <h2 class="text-base font-black text-amber-950 dark:text-amber-200">{{ renewTitleText }}</h2>
                <p class="mt-1 text-xs text-amber-900 dark:text-amber-300">{{ renewHintText }}</p>
            </div>
            <div
                v-if="vendor.latestRenewal"
                class="rounded-xl border px-3 py-2.5 text-xs"
                :class="vendor.latestRenewal.rawStatus === 'pending'
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200'
                    : 'border-amber-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200'"
            >
                <p v-if="vendor.latestRenewal.rawStatus === 'pending'" class="font-bold">
                    {{ labels.submittedConfirmation || 'Successfully submitted — awaiting admin approval' }}
                </p>
                <p class="mt-0.5">
                    <strong>{{ labels.latestRenewal }}:</strong>
                    {{ vendor.latestRenewal.status }}
                    <span v-if="vendor.latestRenewal.planLabel"> · {{ vendor.latestRenewal.planLabel }}</span>
                    <span v-if="vendor.latestRenewal.amountEtb"> ({{ Number(vendor.latestRenewal.amountEtb).toLocaleString() }} ETB)</span>
                    <span v-if="vendor.latestRenewal.createdAt"> · {{ vendor.latestRenewal.createdAt }}</span>
                    <span v-if="vendor.latestRenewal.paymentReference"> · {{ labels.referenceLabel || 'Reference' }}: <span class="font-mono font-semibold">{{ vendor.latestRenewal.paymentReference }}</span></span>
                </p>
                <span v-if="vendor.latestRenewal.rejectionReason" class="mt-1 block font-semibold text-rose-700 dark:text-rose-400">
                    {{ vendor.latestRenewal.rejectionReason }}
                </span>
            </div>
            <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" enctype="multipart/form-data" @submit.prevent="submitRenewal">
                <label v-if="plans.length" class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                    {{ labels.renewPlanLabel || 'Subscription plan' }}
                    <select v-model="renewForm.subscription_plan" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                        <option v-for="plan in plans" :key="plan.key" :value="plan.key">
                            {{ plan.label }} — {{ plan.formattedAmount }} ({{ plan.durationLabel }})
                        </option>
                    </select>
                </label>
                <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                    {{ labels.renewPaymentMethod }}
                    <select v-model="renewForm.payment_method" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                        <option value="telebirr">Telebirr</option>
                        <option value="cbe_birr">CBE Birr</option>
                        <option value="bank_transfer">Bank transfer</option>
                    </select>
                </label>
                <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                    {{ labels.renewReference }}
                    <input v-model="renewForm.payment_reference" type="text" maxlength="120" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                </label>
                <label class="grid gap-1 text-xs font-bold text-slate-700 dark:text-slate-200">
                    {{ labels.renewScreenshot }}
                    <input type="file" accept="image/jpeg,image/png,image/webp" required class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100" @change="renewForm.screenshot = $event.target.files?.[0] ?? null">
                </label>
                <div class="sm:col-span-2 lg:col-span-4">
                    <button type="submit" :disabled="renewForm.processing" class="rounded-full bg-teal-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-teal-900 disabled:opacity-60">
                        {{ labels.renewSubmit }}
                    </button>
                    <p v-if="renewForm.errors.subscription_plan" class="mt-1 text-xs text-rose-700 dark:text-rose-400">{{ renewForm.errors.subscription_plan }}</p>
                    <p v-if="renewForm.errors.payment_reference" class="mt-1 text-xs text-rose-700 dark:text-rose-400">{{ renewForm.errors.payment_reference }}</p>
                    <p v-if="renewForm.errors.screenshot" class="mt-1 text-xs text-rose-700 dark:text-rose-400">{{ renewForm.errors.screenshot }}</p>
                </div>
            </form>
        </section>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ labels.products }}</p>
                <p class="mt-2 text-3xl font-black text-slate-950">{{ stats.productCount }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ labels.orders }}</p>
                <p class="mt-2 text-3xl font-black text-slate-950">{{ stats.orderCount }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ labels.sales }}</p>
                <p class="mt-2 text-2xl font-black text-teal-900">{{ currencyFormatter.format(Number(stats.salesTotal)) }}</p>
            </article>
        </div>

        <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            {{ labels.salesNote }}
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
            <Link :href="links.products" class="rounded-2xl border border-slate-200 bg-white p-5 font-extrabold text-teal-900 shadow-sm hover:border-teal-300">
                {{ labels.manageProducts }} →
            </Link>
            <Link v-if="vendor.isApproved" :href="links.orders" class="rounded-2xl border border-slate-200 bg-white p-5 font-extrabold text-teal-900 shadow-sm hover:border-teal-300">
                {{ labels.manageOrders }} →
            </Link>
        </div>
    </section>
</template>
