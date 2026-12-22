<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    relatedProducts: {
        type: Array,
        required: true,
    },
    checkoutUrl: {
        type: String,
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

const page = usePage();
const selectedImage = ref(props.product.images[0] ?? '');
const quantity = ref(1);
const addingToCart = ref(false);
const cartError = ref('');
const cartSuccess = ref('');
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));
const quantityError = computed(() => page.props.errors?.quantity ?? '');

watch(() => props.product.images, (images) => {
    selectedImage.value = images[0] ?? '';
});

watch(() => props.product.id, () => {
    quantity.value = 1;
    cartError.value = '';
    cartSuccess.value = '';
});

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price));
}

function selectQuantity(value) {
    const parsedQuantity = Number(value);
    quantity.value = Number.isInteger(parsedQuantity)
        ? Math.min(Math.max(parsedQuantity, 1), props.product.stock)
        : 1;
}

function submitCart(shouldCheckout = false) {
    if (addingToCart.value || props.product.stock < 1) {
        return;
    }

    addingToCart.value = true;
    cartError.value = '';
    cartSuccess.value = '';

    router.post(props.product.addToCartUrl, { quantity: quantity.value }, {
        preserveScroll: true,
        onSuccess: () => {
            cartSuccess.value = page.props.flash?.success ?? props.labels.productAdded;

            if (shouldCheckout) {
                if (page.props.auth?.user) {
                    router.visit(props.checkoutUrl);
                } else {
                    const loginUrl = page.props.storefront?.links?.login || '/login';
                    router.visit(`${loginUrl}?redirect=${encodeURIComponent(props.checkoutUrl)}`);
                }
            }
        },
        onError: (errors) => {
            cartError.value = typeof errors.quantity === 'string'
                ? errors.quantity
                : '';
        },
        onFinish: () => {
            addingToCart.value = false;
        },
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
            <Link :href="shopUrl" class="hover:text-teal-800">{{ labels.home }}</Link>
            <template v-if="product.category">
                <span aria-hidden="true">/</span>
                <Link :href="product.category.url" class="hover:text-teal-800">{{ product.category.name }}</Link>
            </template>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-slate-700">{{ product.name }}</span>
        </nav>

        <article class="grid gap-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)]">
            <div class="min-w-0">
                <div class="flex min-h-72 items-center justify-center rounded-xl bg-slate-50 p-5 sm:min-h-[34rem]">
                    <img
                        v-if="selectedImage"
                        :src="selectedImage"
                        :alt="product.name"
                        class="max-h-[32rem] w-full object-contain"
                    >
                </div>
                <div
                    v-if="product.images.length > 1"
                    class="mt-3 flex flex-wrap gap-2"
                    :aria-label="labels.productImages"
                >
                    <button
                        v-for="(image, index) in product.images"
                        :key="image"
                        type="button"
                        class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border bg-white p-1 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                        :class="selectedImage === image ? 'border-teal-700' : 'border-slate-200 hover:border-teal-500'"
                        :aria-label="`${labels.viewImage} ${index + 1}`"
                        :aria-pressed="selectedImage === image"
                        @click="selectedImage = image"
                    >
                        <img :src="image" alt="" loading="lazy" class="h-full w-full object-contain">
                    </button>
                </div>
            </div>

            <div class="flex min-w-0 flex-col">
                <Link
                    v-if="product.category"
                    :href="product.category.url"
                    class="text-xs font-bold uppercase tracking-widest text-teal-800 hover:underline"
                >
                    {{ product.category.name }}
                </Link>
                <h1 class="mt-2 break-words text-2xl font-extrabold leading-tight text-slate-950 sm:text-3xl">
                    {{ product.name }}
                </h1>
                <p class="mt-3 w-fit rounded-full border border-teal-200 bg-teal-50 px-3 py-1 text-sm font-semibold text-teal-900">
                    {{ labels.seller }}: {{ product.vendor }}
                </p>

                <div class="my-6 border-y border-slate-200 py-5">
                    <p class="text-3xl font-black text-slate-950">{{ formatPrice(product.price) }}</p>
                    <p
                        class="mt-2 text-sm font-semibold"
                        :class="product.stock > 0 ? 'text-emerald-700' : 'text-rose-700'"
                    >
                        {{ product.stock > 0 ? labels.inStock.replace(':count', String(product.stock)) : labels.outOfStock }}
                    </p>
                </div>

                <section v-if="product.description" aria-labelledby="product-description-heading">
                    <h2 id="product-description-heading" class="text-sm font-extrabold text-slate-900">
                        {{ labels.description }}
                    </h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ product.description }}
                    </p>
                </section>

                <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="product-specifications-heading">
                    <h2 id="product-specifications-heading" class="text-sm font-extrabold text-slate-900">
                        {{ labels.specifications }}
                    </h2>
                    <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                        <div v-if="product.category" class="flex flex-col gap-1">
                            <dt class="text-xs font-semibold text-slate-500">{{ labels.category }}</dt>
                            <dd class="font-medium text-slate-800">{{ product.category.name }}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-semibold text-slate-500">{{ labels.seller }}</dt>
                            <dd class="font-medium text-slate-800">{{ product.vendor }}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-semibold text-slate-500">{{ labels.stock }}</dt>
                            <dd class="font-medium text-slate-800">
                                {{ product.stock > 0 ? labels.inStock.replace(':count', String(product.stock)) : labels.outOfStock }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <div v-if="product.stock > 0" class="mt-auto flex flex-col gap-3 pt-6 sm:flex-row">
                    <label class="sr-only" for="product-quantity">{{ labels.quantity }}</label>
                    <input
                        id="product-quantity"
                        :value="quantity"
                        type="number"
                        min="1"
                        :max="product.stock"
                        step="1"
                        class="w-24 rounded-full border border-slate-300 px-3 py-3 text-center text-sm font-bold focus:border-teal-700 focus:ring-teal-700"
                        @input="selectQuantity($event.target.value)"
                    >
                    <button
                        type="button"
                        class="flex-1 rounded-full border border-amber-400 bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400 disabled:cursor-wait disabled:opacity-70"
                        :disabled="addingToCart"
                        :aria-busy="addingToCart"
                        @click="submitCart()"
                    >
                        {{ labels.addToCart }}
                    </button>
                    <button
                        type="button"
                        class="flex-1 rounded-full bg-teal-800 px-5 py-3 text-sm font-extrabold text-white transition hover:bg-teal-900 disabled:cursor-wait disabled:opacity-70"
                        :disabled="addingToCart"
                        :aria-busy="addingToCart"
                        @click="submitCart(true)"
                    >
                        {{ labels.buyNow }}
                    </button>
                </div>
                <p v-else class="mt-6 rounded-lg bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                    {{ labels.outOfStock }}
                </p>

                <p v-if="quantityError" class="mt-3 text-sm font-medium text-rose-700" role="alert">
                    {{ quantityError }}
                </p>
                <p v-if="cartError" class="mt-3 text-sm font-medium text-rose-700" role="alert">
                    {{ cartError }}
                </p>
                <p v-if="cartSuccess" class="mt-3 text-sm font-medium text-emerald-700" role="status" aria-live="polite">
                    {{ cartSuccess }}
                </p>
            </div>
        </article>

        <section v-if="relatedProducts.length" class="mt-10" aria-labelledby="related-products-heading">
            <h2 id="related-products-heading" class="mb-4 text-xl font-black text-slate-950">
                {{ labels.relatedProducts }}
            </h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
                <article
                    v-for="relatedProduct in relatedProducts"
                    :key="relatedProduct.id"
                    class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
                >
                    <Link
                        :href="relatedProduct.url"
                        class="flex aspect-square items-center justify-center bg-slate-50 p-3"
                        :aria-label="`${labels.viewDetails}: ${relatedProduct.name}`"
                    >
                        <img
                            :src="relatedProduct.image"
                            :alt="relatedProduct.name"
                            loading="lazy"
                            class="h-full w-full object-contain"
                        >
                    </Link>
                    <div class="flex flex-1 flex-col gap-2 p-3">
                        <Link
                            :href="relatedProduct.url"
                            class="line-clamp-2 text-sm font-bold text-slate-800 hover:text-teal-800"
                        >
                            {{ relatedProduct.name }}
                        </Link>
                        <p class="truncate text-xs text-slate-500">{{ relatedProduct.vendor }}</p>
                        <p class="text-sm font-black text-slate-900">{{ formatPrice(relatedProduct.price) }}</p>
                        <Link :href="relatedProduct.url" class="mt-auto text-sm font-bold text-teal-800 hover:underline">
                            {{ labels.viewDetails }}
                        </Link>
                    </div>
                </article>
            </div>
        </section>
    </main>
</template>
