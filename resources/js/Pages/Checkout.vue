<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { isValidPersonName, isValidPhoneNumber } from '../utils/validation';

defineOptions({ layout: AppLayout });

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    subtotal: {
        type: Number,
        required: true,
    },
    shipping: {
        type: Number,
        required: true,
    },
    total: {
        type: Number,
        required: true,
    },
    cartIsAvailable: {
        type: Boolean,
        required: true,
    },
    storeUrl: {
        type: String,
        required: true,
    },
    paymentMethods: {
        type: Array,
        required: true,
    },
    telebirrAccount: {
        type: Object,
        default: () => ({ account_name: 'Kindalem Tazeb Belete', account_number: '0919967772' }),
    },
    cbeAccount: {
        type: Object,
        default: () => ({ bank_name: 'Commercial Bank of Ethiopia', account_name: 'Kindalem Tazeb Belete', account_number: '1000774355654' }),
    },
    manualPaymentMethods: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const form = useForm({
    recipient_name: page.props.auth?.user?.name ?? '',
    country: 'Ethiopia',
    city: '',
    shipping_address: '',
    phone: '',
    payment_method: 'telebirr',
    payment_screenshot: null,
});
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));
const addressPreview = computed(() => {
    const parts = [form.shipping_address.trim(), form.city.trim(), form.country.trim()].filter(Boolean);
    return parts.length ? parts.join(', ') : props.labels.notEntered;
});
const phonePreview = computed(() => form.phone.trim() || props.labels.notEntered);
const selectedManualPayment = computed(() => props.manualPaymentMethods[form.payment_method] ?? null);
const requiresScreenshot = computed(() => ['telebirr', 'cbe', 'cbe_birr', 'bank_transfer'].includes(form.payment_method));
const deliveryCollapsed = ref(false);
const screenshotPreviewUrl = ref('');

function handleScreenshotChange(event) {
    const file = event.target.files?.[0] ?? null;
    if (screenshotPreviewUrl.value) {
        URL.revokeObjectURL(screenshotPreviewUrl.value);
        screenshotPreviewUrl.value = '';
    }
    form.payment_screenshot = file;
    if (file && file.type?.startsWith('image/')) {
        screenshotPreviewUrl.value = URL.createObjectURL(file);
    }
}

watch(requiresScreenshot, (needed) => {
    if (!needed) {
        if (screenshotPreviewUrl.value) {
            URL.revokeObjectURL(screenshotPreviewUrl.value);
            screenshotPreviewUrl.value = '';
        }
        form.payment_screenshot = null;
    }
});

onBeforeUnmount(() => {
    if (screenshotPreviewUrl.value) {
        URL.revokeObjectURL(screenshotPreviewUrl.value);
    }
});
const clientNameError = computed(() => {
    if (!form.recipient_name.trim()) return '';
    return isValidPersonName(form.recipient_name)
        ? ''
        : 'Full name may only contain letters, spaces, apostrophes, or hyphens.';
});
const clientPhoneError = computed(() => {
    if (!form.phone.trim()) return '';
    return isValidPhoneNumber(form.phone, form.country)
        ? ''
        : `Enter a valid phone number for ${form.country || 'Ethiopia'}.`;
});

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price));
}

function submitOrder() {
    if (clientNameError.value || clientPhoneError.value) {
        return;
    }
    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <main class="mx-auto max-w-6xl px-4 py-4 sm:px-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-700">
            <div class="flex items-center gap-3">
                <Link
                    :href="page.props.storefront.links.cart"
                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                >
                    <span aria-hidden="true">&larr;</span>
                    <span>{{ labels.backToCart || $t('Back to cart') }}</span>
                </Link>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-teal-800 dark:text-amber-400">HabeshaCart</span>
                    <h1 class="text-xl font-black text-slate-950 dark:text-white sm:text-2xl">{{ labels.pageTitle }}</h1>
                </div>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 sm:text-sm">{{ labels.intro }}</p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-6">
            <form class="contents" @submit.prevent="submitOrder">
                <div class="space-y-4 lg:col-span-7">
                    <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-2.5 dark:border-slate-700">
                            <div>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ labels.deliveryDetails }}</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ labels.deliveryNotice }}</p>
                            </div>
                            <button
                                type="button"
                                class="shrink-0 rounded-lg px-2 py-1 text-xs font-bold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 dark:text-amber-300 dark:hover:bg-slate-700"
                                @click="deliveryCollapsed = !deliveryCollapsed"
                            >
                                {{ labels.change }}
                            </button>
                        </div>

                        <dl v-if="deliveryCollapsed" class="grid gap-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-900/60 sm:grid-cols-2" aria-live="polite">
                            <div class="min-w-0">
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.shippingAddress }}</dt>
                                <dd class="mt-0.5 break-words font-semibold text-slate-800 dark:text-slate-200">{{ addressPreview }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="font-semibold text-slate-500 dark:text-slate-400">{{ labels.phone }}</dt>
                                <dd class="mt-0.5 break-words font-semibold text-slate-800 dark:text-slate-200">{{ phonePreview }}</dd>
                            </div>
                        </dl>

                        <div v-show="!deliveryCollapsed" class="grid gap-3">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="recipient_name" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ labels.recipientName }}
                                    </label>
                                    <input
                                        id="recipient_name"
                                        v-model="form.recipient_name"
                                        type="text"
                                        maxlength="120"
                                        autocomplete="name"
                                        :placeholder="labels.recipientNamePlaceholder"
                                        required
                                        class="w-full rounded-xl border bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:bg-slate-900 dark:text-slate-100"
                                        :class="form.errors.recipient_name || clientNameError ? 'border-red-300' : 'border-slate-200 dark:border-slate-700'"
                                        :aria-invalid="Boolean(form.errors.recipient_name || clientNameError)"
                                    >
                                    <p v-if="form.errors.recipient_name || clientNameError" class="mt-1 text-xs text-red-700 dark:text-rose-400">
                                        {{ form.errors.recipient_name || clientNameError }}
                                    </p>
                                </div>
                                <div>
                                    <label for="phone" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ labels.phone }}
                                    </label>
                                    <input
                                        id="phone"
                                        v-model="form.phone"
                                        type="tel"
                                        maxlength="20"
                                        autocomplete="tel"
                                        :placeholder="labels.phonePlaceholder"
                                        required
                                        class="w-full rounded-xl border bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:bg-slate-900 dark:text-slate-100"
                                        :class="form.errors.phone || clientPhoneError ? 'border-red-300' : 'border-slate-200 dark:border-slate-700'"
                                        :aria-invalid="Boolean(form.errors.phone || clientPhoneError)"
                                    >
                                    <p v-if="form.errors.phone || clientPhoneError" class="mt-1 text-xs text-red-700 dark:text-rose-400">
                                        {{ form.errors.phone || clientPhoneError }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="country" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ labels.country }}
                                    </label>
                                    <input
                                        id="country"
                                        v-model="form.country"
                                        type="text"
                                        maxlength="80"
                                        autocomplete="country-name"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                    >
                                </div>
                                <div>
                                    <label for="city" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ labels.city }}
                                    </label>
                                    <input
                                        id="city"
                                        v-model="form.city"
                                        type="text"
                                        maxlength="100"
                                        autocomplete="address-level2"
                                        :placeholder="labels.cityPlaceholder"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="shipping_address" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ labels.shippingAddress }}
                                </label>
                                <input
                                    id="shipping_address"
                                    v-model="form.shipping_address"
                                    type="text"
                                    maxlength="255"
                                    autocomplete="street-address"
                                    :placeholder="labels.addressPlaceholder"
                                    required
                                    class="w-full rounded-xl border bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:bg-slate-900 dark:text-slate-100"
                                    :class="form.errors.shipping_address ? 'border-red-300' : 'border-slate-200 dark:border-slate-700'"
                                    :aria-invalid="Boolean(form.errors.shipping_address)"
                                >
                                <p v-if="form.errors.shipping_address" class="mt-1 text-xs text-red-700 dark:text-rose-400">
                                    {{ form.errors.shipping_address }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                        <h2 class="border-b border-slate-200 pb-2 text-sm font-bold text-slate-800 dark:border-slate-700 dark:text-slate-100">
                            {{ labels.paymentMethod }}
                        </h2>
                        <div>
                            <label for="payment_method" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                {{ labels.choosePaymentMethod }}
                            </label>
                            <select
                                id="payment_method"
                                v-model="form.payment_method"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                :aria-invalid="Boolean(form.errors.payment_method)"
                            >
                                <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                                    {{ method.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.payment_method" class="mt-1 text-xs text-red-700 dark:text-rose-400">
                                {{ form.errors.payment_method }}
                            </p>
                        </div>

                        <div v-if="form.payment_method === 'telebirr'" class="space-y-2 rounded-xl border border-yellow-200 bg-yellow-50 p-3 dark:border-yellow-700/50 dark:bg-yellow-950/30">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="text-xs font-bold text-yellow-900 dark:text-yellow-200">{{ labels.telebirrInstructions }}</h3>
                                <p class="text-[11px] text-yellow-800 dark:text-yellow-300">{{ labels.sendPayment }}</p>
                            </div>
                            <div class="flex flex-wrap gap-x-6 gap-y-1 rounded-lg border border-yellow-200 bg-white px-3 py-2 text-xs dark:border-yellow-700/40 dark:bg-slate-900">
                                <p>{{ labels.name }} <strong class="text-teal-800 dark:text-amber-300">{{ telebirrAccount?.account_name || 'Kindalem Tazeb Belete' }}</strong></p>
                                <p>{{ labels.number }} <strong class="text-teal-800 dark:text-amber-300">{{ telebirrAccount?.account_number || '0919967772' }}</strong></p>
                            </div>
                        </div>
                        <div v-else-if="form.payment_method === 'cbe'" class="space-y-2 rounded-xl border border-teal-200 bg-teal-50/70 p-3 dark:border-teal-700/50 dark:bg-teal-950/30">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="text-xs font-bold text-teal-900 dark:text-teal-200">{{ labels.cbeInstructions || $t('CBE payment instructions') }}</h3>
                                <p class="text-[11px] text-teal-800 dark:text-teal-300">{{ labels.sendPayment }}</p>
                            </div>
                            <div class="grid gap-1 rounded-lg border border-teal-200 bg-white px-3 py-2 text-xs dark:border-teal-700/40 dark:bg-slate-900 sm:grid-cols-2">
                                <p>{{ labels.bank }} <strong class="text-teal-800 dark:text-amber-300">{{ $t(cbeAccount?.bank_name || 'Commercial Bank of Ethiopia') }}</strong></p>
                                <p>{{ labels.accountName }} <strong class="text-teal-800 dark:text-amber-300">{{ cbeAccount?.account_name || 'Kindalem Tazeb Belete' }}</strong></p>
                                <p class="sm:col-span-2">{{ labels.accountNumber }} <strong class="font-mono text-teal-800 dark:text-amber-300">{{ cbeAccount?.account_number || '1000774355654' }}</strong></p>
                            </div>
                        </div>
                        <div v-else-if="form.payment_method === 'cash_on_delivery'" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-700/50 dark:bg-emerald-950/30">
                            <p class="text-xs font-semibold text-emerald-900 dark:text-emerald-200">{{ labels.cashOnDeliveryInstructions }}</p>
                        </div>

                        <div v-else-if="selectedManualPayment" class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/60">
                            <h3 class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ labels.paymentInstructions }}</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ labels.sendPayment }}</p>
                            <div class="grid gap-1 rounded-lg border border-slate-200 bg-white p-2.5 text-xs dark:border-slate-700 dark:bg-slate-900">
                                <p v-if="selectedManualPayment.bank_name">
                                    {{ labels.bank }} <strong>{{ selectedManualPayment.bank_name }}</strong>
                                </p>
                                <p v-if="selectedManualPayment.account_name">
                                    {{ labels.accountName }} <strong>{{ selectedManualPayment.account_name }}</strong>
                                </p>
                                <p v-if="selectedManualPayment.account_number">
                                    {{ labels.accountNumber }} <strong>{{ selectedManualPayment.account_number }}</strong>
                                </p>
                                <p class="font-semibold text-teal-800 dark:text-amber-300">{{ labels.paymentReference }}</p>
                            </div>
                        </div>

                        <div v-if="requiresScreenshot" class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/60">
                            <label for="payment_screenshot" class="block text-xs font-bold text-slate-800 dark:text-slate-100">
                                {{ labels.paymentScreenshot }} <span class="text-rose-600">*</span>
                            </label>
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ labels.paymentScreenshotHint }}</p>
                            <input
                                id="payment_screenshot"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                :required="requiresScreenshot"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-amber-300 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-slate-950 hover:file:bg-amber-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200"
                                @change="handleScreenshotChange"
                            >
                            <div v-if="screenshotPreviewUrl" class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-700 dark:bg-slate-800">
                                <img :src="screenshotPreviewUrl" :alt="labels.paymentScreenshotPreview || labels.paymentScreenshot" class="h-16 w-16 shrink-0 rounded-md border border-slate-200 object-cover dark:border-slate-600">
                                <div class="min-w-0 text-xs">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ labels.paymentScreenshotPreview || $t('Selected payment screenshot preview') }}</p>
                                    <p class="truncate text-slate-500 dark:text-slate-400">{{ form.payment_screenshot?.name }}</p>
                                </div>
                            </div>
                            <p v-if="form.errors.payment_screenshot" class="text-xs font-medium text-red-700 dark:text-rose-400">
                                {{ form.errors.payment_screenshot }}
                            </p>
                        </div>
                    </section>
                </div>

                <aside class="lg:col-span-5 lg:sticky lg:top-28 lg:self-start">
                    <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <h2 class="border-b border-slate-200 pb-2 text-sm font-bold text-slate-900 dark:border-slate-700 dark:text-white">
                            {{ labels.orderSummary }}
                        </h2>
                        <p v-if="form.errors.cart" class="rounded-lg border border-red-200 bg-red-50 p-2.5 text-xs font-semibold text-red-800" role="alert">
                            {{ form.errors.cart }}
                        </p>
                        <h3 class="text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            {{ labels.itemsInOrder }}
                        </h3>
                        <ul class="grid max-h-56 divide-y divide-slate-100 overflow-y-auto pr-1 dark:divide-slate-700">
                            <li v-for="item in items" :key="item.id" class="flex items-center justify-between gap-2.5 py-2 text-xs text-slate-700 dark:text-slate-200">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <img :src="item.image" :alt="item.name" loading="lazy" class="h-10 w-10 rounded-lg bg-slate-50 object-contain p-1 dark:bg-slate-900">
                                    <div class="min-w-0">
                                        <span class="block break-words font-bold text-slate-900 dark:text-slate-100">{{ item.name }}</span>
                                        <span v-if="item.size" class="block text-[11px] font-semibold text-teal-800 dark:text-teal-300">
                                            {{ labels.size || $t('Size') }}: {{ item.size }}
                                        </span>
                                        <span class="text-slate-500 dark:text-slate-400">
                                            {{ labels.quantity }}: {{ item.quantity }} · {{ formatPrice(item.unitPrice) }} {{ labels.each }}
                                        </span>
                                    </div>
                                </div>
                                <span class="shrink-0 font-bold text-slate-800 dark:text-slate-100">{{ formatPrice(item.lineTotal) }}</span>
                            </li>
                        </ul>

                        <div v-if="!cartIsAvailable" class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-900" role="alert">
                            {{ labels.unavailableItems }}
                            <Link :href="page.props.storefront.links.cart" class="ml-1 font-bold underline">
                                {{ labels.returnToCart }}
                            </Link>
                        </div>

                        <dl class="divide-y divide-slate-100 border-t border-slate-200 text-xs dark:divide-slate-700 dark:border-slate-700">
                            <div class="flex justify-between py-2 text-slate-500 dark:text-slate-400">
                                <dt>{{ labels.subtotal }}</dt>
                                <dd>{{ formatPrice(subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between py-2 text-slate-500 dark:text-slate-400">
                                <dt>{{ labels.shipping }}</dt>
                                <dd class="font-bold text-emerald-700 dark:text-emerald-400">
                                    {{ shipping === 0 ? labels.free : formatPrice(shipping) }}
                                </dd>
                            </div>
                            <div class="flex justify-between py-2 text-base font-extrabold text-slate-900 dark:text-white">
                                <dt>{{ labels.total }}</dt>
                                <dd class="text-teal-800 dark:text-amber-300">{{ formatPrice(total) }}</dd>
                            </div>
                        </dl>

                        <button
                            type="submit"
                            :disabled="form.processing || !cartIsAvailable"
                            class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-2.5 text-center text-sm font-extrabold text-slate-950 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500"
                        >
                            {{ labels.placeOrder }}
                        </button>
                    </section>
                </aside>
            </form>
        </div>
    </main>
</template>
