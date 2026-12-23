<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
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
const requiresScreenshot = computed(() => ['telebirr', 'cbe_birr', 'bank_transfer'].includes(form.payment_method));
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

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
        <div class="mb-6 text-center">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-teal-800">HabeshaCart</p>
            <h1 class="mt-1 text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ labels.intro }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <form class="contents" @submit.prevent="submitOrder">
                <div class="grid content-start gap-4 lg:col-span-7">
                    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-3">
                            <div>
                                <h2 class="text-sm font-bold text-slate-800">{{ labels.deliveryDetails }}</h2>
                                <p class="mt-1 text-xs text-slate-500">{{ labels.deliveryNotice }}</p>
                            </div>
                            <a
                                href="#shipping_address"
                                class="shrink-0 rounded-lg px-2 py-1 text-sm font-bold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                            >
                                {{ labels.change }}
                            </a>
                        </div>

                        <dl class="grid gap-3 rounded-xl bg-slate-50 p-3 text-sm sm:grid-cols-2" aria-live="polite">
                            <div class="min-w-0">
                                <dt class="text-xs font-semibold text-slate-500">{{ labels.shippingAddress }}</dt>
                                <dd class="mt-1 break-words font-semibold text-slate-800">{{ addressPreview }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs font-semibold text-slate-500">{{ labels.phone }}</dt>
                                <dd class="mt-1 break-words font-semibold text-slate-800">{{ phonePreview }}</dd>
                            </div>
                        </dl>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="recipient_name" class="mb-1 block text-xs font-semibold text-slate-600">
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
                                        class="w-full rounded-xl border px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                        :class="form.errors.recipient_name || clientNameError ? 'border-red-300' : 'border-slate-200'"
                                        :aria-invalid="Boolean(form.errors.recipient_name || clientNameError)"
                                    >
                                    <p v-if="form.errors.recipient_name || clientNameError" class="mt-1 text-xs text-red-700">
                                        {{ form.errors.recipient_name || clientNameError }}
                                    </p>
                                </div>
                            <div>
                                <label for="phone" class="mb-1 block text-xs font-semibold text-slate-600">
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
                                    class="w-full rounded-xl border px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                    :class="form.errors.phone || clientPhoneError ? 'border-red-300' : 'border-slate-200'"
                                    :aria-invalid="Boolean(form.errors.phone || clientPhoneError)"
                                >
                                <p v-if="form.errors.phone || clientPhoneError" class="mt-1 text-xs text-red-700">
                                    {{ form.errors.phone || clientPhoneError }}
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="country" class="mb-1 block text-xs font-semibold text-slate-600">
                                    {{ labels.country }}
                                </label>
                                <input
                                    id="country"
                                    v-model="form.country"
                                    type="text"
                                    maxlength="80"
                                    autocomplete="country-name"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                >
                            </div>
                            <div>
                                <label for="city" class="mb-1 block text-xs font-semibold text-slate-600">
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
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="shipping_address" class="mb-1 block text-xs font-semibold text-slate-600">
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
                                class="w-full rounded-xl border px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                :class="form.errors.shipping_address ? 'border-red-300' : 'border-slate-200'"
                                :aria-invalid="Boolean(form.errors.shipping_address)"
                            >
                            <p v-if="form.errors.shipping_address" class="mt-1 text-xs text-red-700">
                                {{ form.errors.shipping_address }}
                            </p>
                        </div>
                    </section>

                    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="border-b border-slate-200 pb-2 text-sm font-bold text-slate-800">
                            {{ labels.paymentMethod }}
                        </h2>
                        <div>
                            <label for="payment_method" class="mb-1 block text-xs font-semibold text-slate-600">
                                {{ labels.choosePaymentMethod }}
                            </label>
                            <select
                                id="payment_method"
                                v-model="form.payment_method"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:ring-teal-700"
                                :aria-invalid="Boolean(form.errors.payment_method)"
                            >
                                <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                                    {{ method.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.payment_method" class="mt-1 text-xs text-red-700">
                                {{ form.errors.payment_method }}
                            </p>
                        </div>

                        <div v-if="form.payment_method === 'telebirr'" class="grid gap-2 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                            <h3 class="text-xs font-bold text-yellow-900">{{ labels.telebirrInstructions }}</h3>
                            <p class="text-xs text-yellow-800">{{ labels.sendPayment }}</p>
                            <div class="grid gap-1 rounded-lg border border-yellow-200 bg-white p-3 text-xs">
                                <p>{{ labels.name }} <strong class="text-teal-800">Kindalem Tazeb Belete</strong></p>
                                <p>{{ labels.number }} <strong class="text-teal-800">0919967772</strong></p>
                            </div>
                        </div>
                        <div v-else-if="form.payment_method === 'cash_on_delivery'" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <p class="text-sm font-semibold text-emerald-900">{{ labels.cashOnDeliveryInstructions }}</p>
                        </div>

                        <div v-else-if="selectedManualPayment" class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h3 class="text-xs font-bold text-slate-900">{{ labels.paymentInstructions }}</h3>
                            <p class="text-xs text-slate-600">{{ labels.sendPayment }}</p>
                            <div class="grid gap-1 rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                <p v-if="selectedManualPayment.bank_name">
                                    {{ labels.bank }} <strong>{{ selectedManualPayment.bank_name }}</strong>
                                </p>
                                <p v-if="selectedManualPayment.account_name">
                                    {{ labels.accountName }} <strong>{{ selectedManualPayment.account_name }}</strong>
                                </p>
                                <p v-if="selectedManualPayment.account_number">
                                    {{ labels.accountNumber }} <strong>{{ selectedManualPayment.account_number }}</strong>
                                </p>
                                <p class="font-semibold text-teal-800">{{ labels.paymentReference }}</p>
                            </div>
                        </div>
                        <div v-if="requiresScreenshot" class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <label for="payment_screenshot" class="text-xs font-bold text-slate-800">
                                {{ labels.paymentScreenshot }} <span class="text-rose-600">*</span>
                            </label>
                            <p class="text-xs text-slate-600">{{ labels.paymentScreenshotHint }}</p>
                            <input
                                id="payment_screenshot"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                :required="requiresScreenshot"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-amber-300 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-slate-950 hover:file:bg-amber-400"
                                @change="form.payment_screenshot = $event.target.files?.[0] ?? null"
                            >
                            <p v-if="form.errors.payment_screenshot" class="text-xs font-medium text-red-700">
                                {{ form.errors.payment_screenshot }}
                            </p>
                        </div>
                    </section>
                </div>

                <aside class="grid content-start gap-4 lg:col-span-5">
                    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-36">
                        <h2 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">
                            {{ labels.orderSummary }}
                        </h2>
                        <p v-if="form.errors.cart" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-800" role="alert">
                            {{ form.errors.cart }}
                        </p>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            {{ labels.itemsInOrder }}
                        </h3>
                        <ul class="grid max-h-64 gap-2 divide-y divide-slate-100 overflow-y-auto pr-1">
                            <li v-for="item in items" :key="item.id" class="flex items-center justify-between gap-3 py-2 text-xs text-slate-700">
                                <div class="flex min-w-0 items-center gap-3">
                                    <img :src="item.image" :alt="item.name" loading="lazy" class="h-12 w-12 rounded-lg bg-slate-50 object-contain p-1">
                                    <div class="min-w-0">
                                        <span class="block break-words font-bold text-slate-900">{{ item.name }}</span>
                                        <span class="text-slate-500">
                                            {{ labels.quantity }}: {{ item.quantity }} · {{ formatPrice(item.unitPrice) }} {{ labels.each }}
                                        </span>
                                    </div>
                                </div>
                                <span class="shrink-0 font-bold text-slate-800">{{ formatPrice(item.lineTotal) }}</span>
                            </li>
                        </ul>

                        <div v-if="!cartIsAvailable" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                            {{ labels.unavailableItems }}
                            <Link :href="page.props.storefront.links.cart" class="ml-1 font-bold underline">
                                {{ labels.returnToCart }}
                            </Link>
                        </div>

                        <dl class="grid gap-2 border-t border-slate-200 pt-3 text-xs">
                            <div class="flex justify-between text-slate-500">
                                <dt>{{ labels.subtotal }}</dt>
                                <dd>{{ formatPrice(subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <dt>{{ labels.shipping }}</dt>
                                <dd class="font-bold text-emerald-700">
                                    {{ shipping === 0 ? labels.free : formatPrice(shipping) }}
                                </dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-extrabold text-slate-900">
                                <dt>{{ labels.total }}</dt>
                                <dd class="text-teal-800">{{ formatPrice(total) }}</dd>
                            </div>
                        </dl>

                        <button
                            type="submit"
                            :disabled="form.processing || !cartIsAvailable"
                            class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 text-center text-sm font-extrabold text-slate-950 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500"
                        >
                            {{ labels.placeOrder }}
                        </button>
                    </section>
                </aside>
            </form>
        </div>
    </main>
</template>
