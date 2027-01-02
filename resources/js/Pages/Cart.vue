<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { ajaxRequest, emitCartCount } from '../utils/ajax';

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
    shopUrl: {
        type: String,
        required: true,
    },
    checkoutUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const processingItemId = ref(null);
const cartError = ref('');
const cartSuccess = ref('');
const localItems = ref(props.items.map((item) => ({ ...item })));
let successTimer = null;

watch(
    () => props.items,
    (nextItems) => {
        localItems.value = nextItems.map((item) => ({ ...item }));
    },
    { deep: true }
);

const quantityError = computed(() => page.props.errors?.quantity ?? '');

const checkoutHref = computed(() => {
    if (page.props.auth?.user) {
        return props.checkoutUrl;
    }

    const loginUrl = page.props.storefront?.links?.login || '/login';

    return `${loginUrl}?redirect=${encodeURIComponent('/checkout')}`;
});

const displaySubtotal = computed(() =>
    localItems.value.reduce(
        (sum, item) => sum + (item.isAvailable ? Number(item.unitPrice) * Number(item.quantity) : 0),
        0
    )
);

const displayTotal = computed(() => displaySubtotal.value + Number(props.shipping || 0));

const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price) || 0);
}

function showSuccessMessage(message) {
    cartSuccess.value = message;
    if (successTimer) {
        clearTimeout(successTimer);
    }
    successTimer = setTimeout(() => {
        cartSuccess.value = '';
    }, 2500);
}

async function updateQuantity(item, nextQuantity) {
    if (!item.canUpdate || processingItemId.value !== null) {
        return;
    }

    const maxStock = Number(item.stock ?? 0);
    const currentQty = Number(item.quantity ?? 1);
    const targetQty = Math.max(1, Math.min(maxStock, Number(nextQuantity)));

    if (!Number.isInteger(targetQty) || targetQty < 1 || targetQty > maxStock || targetQty === currentQty) {
        return;
    }

    const previousQty = currentQty;
    const localTarget = localItems.value.find((i) => i.id === item.id);
    if (localTarget) {
        localTarget.quantity = targetQty;
        localTarget.lineTotal = localTarget.isAvailable ? Number(localTarget.unitPrice) * targetQty : 0;
    }

    processingItemId.value = item.id;
    cartError.value = '';

    try {
        const result = await ajaxRequest(item.updateUrl, {
            method: 'PATCH',
            body: { quantity: targetQty },
        });

        if (result.redirected) {
            return;
        }

        if (!result.ok) {
            if (localTarget) {
                localTarget.quantity = previousQty;
                localTarget.lineTotal = localTarget.isAvailable ? Number(localTarget.unitPrice) * previousQty : 0;
            }
            cartError.value = result.errors?.quantity?.[0] || result.message || props.labels.unavailable;
            return;
        }

        if (typeof result.data?.cartCount === 'number') {
            emitCartCount(result.data.cartCount);
        }

        showSuccessMessage(result.message || props.labels.cartUpdated);
    } catch {
        if (localTarget) {
            localTarget.quantity = previousQty;
            localTarget.lineTotal = localTarget.isAvailable ? Number(localTarget.unitPrice) * previousQty : 0;
        }
        cartError.value = props.labels.unavailable;
    } finally {
        processingItemId.value = null;
    }
}

async function removeItem(item) {
    if (processingItemId.value !== null) {
        return;
    }

    processingItemId.value = item.id;
    cartError.value = '';

    try {
        const result = await ajaxRequest(item.removeUrl, {
            method: 'DELETE',
        });

        if (result.redirected) {
            return;
        }

        if (!result.ok) {
            cartError.value = result.message || props.labels.unavailable;
            return;
        }

        localItems.value = localItems.value.filter((entry) => entry.id !== item.id);
        if (typeof result.data?.cartCount === 'number') {
            emitCartCount(result.data.cartCount);
        }
        showSuccessMessage(result.message || props.labels.productRemoved);
    } catch {
        cartError.value = props.labels.unavailable;
    } finally {
        processingItemId.value = null;
    }
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <h1 class="text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">
                {{ labels.pageTitle }}
            </h1>
            <Link :href="shopUrl" class="shrink-0 text-sm font-bold text-teal-800 transition hover:text-teal-950">
                &larr; {{ labels.continueShopping }}
            </Link>
        </div>

        <p v-if="cartSuccess" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800" role="status" aria-live="polite">
            {{ cartSuccess }}
        </p>
        <p v-if="cartError || quantityError" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
            {{ cartError || quantityError }}
        </p>

        <div v-if="localItems.length" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" :aria-label="labels.pageTitle">
                <ul class="divide-y divide-slate-200">
                    <li
                        v-for="item in localItems"
                        :key="item.id"
                        class="grid gap-4 p-4 sm:grid-cols-[6rem_minmax(0,1fr)_auto] sm:items-center sm:p-6"
                    >
                        <img
                            :src="item.image"
                            :alt="item.name"
                            loading="lazy"
                            class="h-24 w-24 rounded-xl border border-slate-100 bg-slate-50 object-contain p-2"
                        >

                        <div class="min-w-0">
                            <h2 class="break-words text-base font-extrabold text-slate-900 dark:text-white">
                                {{ item.name }}
                            </h2>
                            <p v-if="item.size" class="mt-0.5 text-xs font-semibold text-teal-800 dark:text-teal-300">
                                {{ labels.size || 'Size' }}: {{ item.size }}
                            </p>
                            <p class="mt-1 text-sm font-bold text-slate-700">{{ formatPrice(item.unitPrice) }}</p>
                            <p
                                class="mt-1 text-xs font-semibold"
                                :class="item.isAvailable ? 'text-emerald-700' : 'text-rose-700'"
                            >
                                {{ item.isAvailable ? `${labels.stock}: ${item.stock}` : labels.unavailable }}
                            </p>
                            <button
                                type="button"
                                class="mt-2 text-xs font-semibold text-rose-700 underline hover:text-rose-900 disabled:opacity-60"
                                :disabled="processingItemId !== null"
                                :aria-label="`${labels.remove}: ${item.name}`"
                                @click="removeItem(item)"
                            >
                                {{ labels.remove }}
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                            <div
                                v-if="item.canUpdate"
                                class="inline-flex items-center rounded-full border border-slate-300"
                                :aria-label="labels.quantity"
                            >
                                <button
                                    type="button"
                                    class="flex h-9 w-9 items-center justify-center rounded-s-full text-lg font-bold text-slate-700 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="Number(item.quantity) <= 1"
                                    :aria-label="`${labels.quantity} −`"
                                    @click="updateQuantity(item, Number(item.quantity) - 1)"
                                >
                                    &minus;
                                </button>
                                <span class="min-w-9 text-center text-sm font-bold" aria-live="polite">
                                    {{ item.quantity }}
                                </span>
                                <button
                                    type="button"
                                    class="flex h-9 w-9 items-center justify-center rounded-e-full text-lg font-bold text-slate-700 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="Number(item.quantity) >= Number(item.stock)"
                                    :aria-label="`${labels.quantity} +`"
                                    @click="updateQuantity(item, Number(item.quantity) + 1)"
                                >
                                    +
                                </button>
                            </div>
                            <span v-else class="text-sm text-slate-500">&mdash;</span>
                            <p class="text-base font-black text-slate-950">{{ formatPrice(item.lineTotal) }}</p>
                        </div>
                    </li>
                </ul>
            </section>

            <aside class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-label="Order summary">
                <h2 class="text-lg font-extrabold text-slate-950">{{ labels.total }}</h2>
                <dl class="grid gap-3 border-t border-slate-200 pt-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">{{ labels.subtotal }}</dt>
                        <dd class="font-semibold text-slate-900">{{ formatPrice(displaySubtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">{{ labels.shipping }}</dt>
                        <dd class="font-semibold text-emerald-700">
                            {{ shipping === 0 ? labels.free : formatPrice(shipping) }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-3 text-base font-black">
                        <dt>{{ labels.total }}</dt>
                        <dd>{{ formatPrice(displayTotal) }}</dd>
                    </div>
                </dl>

                <p v-if="!cartIsAvailable" class="text-sm font-semibold text-rose-700" role="status">
                    {{ labels.unavailableItems }}
                </p>
                <Link
                    v-else
                    :href="checkoutHref"
                    class="inline-flex w-full items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-5 py-3.5 text-center text-sm font-black text-slate-950 shadow-sm transition hover:bg-amber-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-800"
                >
                    {{ labels.proceedToCheckout }}
                </Link>
                <p class="text-center text-xs text-slate-500">{{ labels.secureCheckout }}</p>
            </aside>
        </div>

        <section v-else class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm sm:p-16">
            <div class="mb-4 text-6xl" aria-hidden="true">🛒</div>
            <h2 class="text-2xl font-black text-slate-900">{{ labels.emptyCart }}</h2>
            <p class="mt-2 text-sm font-medium text-slate-500">{{ labels.emptyDescription }}</p>
            <Link
                :href="shopUrl"
                class="mt-6 inline-flex rounded-full bg-amber-300 px-8 py-3.5 font-black text-slate-900 shadow-sm transition hover:bg-amber-400"
            >
                {{ labels.startShopping }}
            </Link>
        </section>
    </main>
</template>
