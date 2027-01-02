<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { ajaxRequest, emitCartCount } from '../utils/ajax';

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
const selectedIndex = ref(0);
const selectedSize = ref('');
const quantity = ref(1);
const addingToCart = ref(false);
const cartError = ref('');
const cartSuccess = ref('');
const rotateX = ref(0);
const rotateY = ref(0);
const zoomScale = ref(1);
const isDragging = ref(false);
const isAutoRotate = ref(false);
const stageRef = ref(null);
let dragStartX = 0;
let dragStartY = 0;
let startRotateX = 0;
let startRotateY = 0;
let startImageIndex = 0;
let spinFrameId = null;
let lastSpinTime = 0;

const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));
const quantityError = computed(() => page.props.errors?.quantity ?? '');

const imageTransformStyle = computed(() => ({
    transform: `perspective(900px) rotateX(${rotateX.value.toFixed(2)}deg) rotateY(${rotateY.value.toFixed(2)}deg) scale(${zoomScale.value.toFixed(2)})`,
    transition: isDragging.value || isAutoRotate.value ? 'none' : 'transform 220ms ease-out',
}));

watch(() => props.product.images, (images) => {
    selectedIndex.value = 0;
    selectedImage.value = images[0] ?? '';
});

watch(() => props.product.id, () => {
    selectedSize.value = '';
    quantity.value = 1;
    cartError.value = '';
    cartSuccess.value = '';
    resetView();
});

function selectThumbnail(image, index) {
    selectedIndex.value = index;
    selectedImage.value = image;
}

function stopSpinLoop() {
    if (spinFrameId !== null) {
        cancelAnimationFrame(spinFrameId);
        spinFrameId = null;
    }
    lastSpinTime = 0;
}

function spinStep(timestamp) {
    if (!isAutoRotate.value) {
        stopSpinLoop();
        return;
    }
    if (!isDragging.value) {
        if (lastSpinTime > 0) {
            const dt = Math.min(timestamp - lastSpinTime, 50);
            rotateY.value = (rotateY.value + dt * 0.04) % 360;
            rotateX.value = Math.sin(timestamp * 0.0015) * 4;
        }
        lastSpinTime = timestamp;
    }
    spinFrameId = requestAnimationFrame(spinStep);
}

function toggleAutoRotate() {
    isAutoRotate.value = !isAutoRotate.value;
    if (isAutoRotate.value) {
        const prefersReduced = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced) {
            isAutoRotate.value = false;
            return;
        }
        lastSpinTime = 0;
        spinFrameId = requestAnimationFrame(spinStep);
    } else {
        stopSpinLoop();
        rotateX.value = 0;
        rotateY.value = 0;
    }
}

function resetView() {
    isAutoRotate.value = false;
    stopSpinLoop();
    rotateX.value = 0;
    rotateY.value = 0;
    zoomScale.value = 1;
    isDragging.value = false;
    if (props.product.images.length) {
        selectedIndex.value = 0;
        selectedImage.value = props.product.images[0];
    }
}

function adjustZoom(delta) {
    zoomScale.value = Math.min(2.4, Math.max(1, Number((zoomScale.value + delta).toFixed(2))));
}

function onWheelZoom(event) {
    const delta = event.deltaY < 0 ? 0.15 : -0.15;
    adjustZoom(delta);
}

function onPointerDown(event) {
    if (event.button !== undefined && event.button !== 0) return;
    isDragging.value = true;
    dragStartX = event.clientX;
    dragStartY = event.clientY;
    startRotateX = rotateX.value;
    startRotateY = rotateY.value;
    startImageIndex = selectedIndex.value;
    stageRef.value?.setPointerCapture?.(event.pointerId);
}

function onPointerMove(event) {
    if (!isDragging.value) return;
    const dx = event.clientX - dragStartX;
    const dy = event.clientY - dragStartY;

    rotateY.value = Math.max(-35, Math.min(35, startRotateY + dx * 0.25));
    rotateX.value = Math.max(-24, Math.min(24, startRotateX - dy * 0.2));

    const totalImages = props.product.images.length;
    if (totalImages > 1) {
        const step = Math.round(dx / 45);
        const nextIdx = ((startImageIndex + step) % totalImages + totalImages) % totalImages;
        if (nextIdx !== selectedIndex.value) {
            selectedIndex.value = nextIdx;
            selectedImage.value = props.product.images[nextIdx];
        }
    }
}

function onPointerUp(event) {
    if (!isDragging.value) return;
    isDragging.value = false;
    try {
        stageRef.value?.releasePointerCapture?.(event.pointerId);
    } catch {
        // Ignore if pointer capture was already released
    }
}

onBeforeUnmount(() => {
    stopSpinLoop();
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

async function submitCart(shouldCheckout = false) {
    if (addingToCart.value || props.product.stock < 1) {
        return;
    }

    if (props.product.sizes?.length && !selectedSize.value) {
        cartError.value = props.labels.sizeRequired || 'Please select a size before adding to cart.';
        return;
    }

    addingToCart.value = true;
    cartError.value = '';
    cartSuccess.value = '';

    try {
        const result = await ajaxRequest(props.product.addToCartUrl, {
            method: 'POST',
            body: {
                quantity: quantity.value,
                size: selectedSize.value || null,
            },
        });

        if (result.redirected) {
            return;
        }

        if (!result.ok) {
            cartError.value =
                result.errors?.size?.[0] ||
                result.errors?.quantity?.[0] ||
                result.message ||
                props.labels.outOfStock;
            return;
        }

        if (typeof result.data?.cartCount === 'number') {
            emitCartCount(result.data.cartCount);
        }

        cartSuccess.value = result.message || props.labels.productAdded;

        if (shouldCheckout) {
            if (page.props.auth?.user) {
                router.visit(props.checkoutUrl);
            } else {
                const loginUrl = page.props.storefront?.links?.login || '/login';
                router.visit(`${loginUrl}?redirect=${encodeURIComponent(props.checkoutUrl)}`);
            }
        }
    } catch {
        cartError.value = props.labels.outOfStock;
    } finally {
        addingToCart.value = false;
    }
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

        <article class="grid gap-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)] dark:border-slate-700 dark:bg-slate-900">
            <div class="min-w-0 lg:sticky lg:top-24 lg:self-start">
                <div
                    ref="stageRef"
                    class="relative flex min-h-72 cursor-grab select-none items-center justify-center overflow-hidden rounded-xl bg-slate-50 p-5 active:cursor-grabbing sm:min-h-[34rem] dark:bg-slate-800/70"
                    :style="{ touchAction: isDragging ? 'none' : 'pan-y' }"
                    @pointerdown="onPointerDown"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp"
                    @pointercancel="onPointerUp"
                    @wheel.prevent="onWheelZoom"
                >
                    <img
                        v-if="selectedImage"
                        :src="selectedImage"
                        :alt="product.name"
                        draggable="false"
                        :style="imageTransformStyle"
                        class="max-h-[32rem] w-full object-contain will-change-transform"
                    >

                    <!-- Floating Interactive Controls -->
                    <div
                        class="pointer-events-auto absolute inset-x-3 bottom-3 flex flex-wrap items-center justify-between gap-2"
                        @pointerdown.stop
                    >
                        <div class="flex flex-wrap items-center gap-1.5 rounded-full border border-slate-200/90 bg-white/90 px-2 py-1 shadow-sm backdrop-blur-xs dark:border-slate-700 dark:bg-slate-900/90">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold transition"
                                :class="isAutoRotate
                                    ? 'bg-emerald-600 text-white shadow-2xs'
                                    : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800'"
                                :aria-pressed="isAutoRotate"
                                @click="toggleAutoRotate"
                            >
                                <span>360°</span>
                            </button>
                            <button
                                type="button"
                                class="rounded-full px-2 py-1 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                                :disabled="zoomScale <= 1"
                                :aria-label="$t('Zoom out')"
                                @click="adjustZoom(-0.25)"
                            >
                                −
                            </button>
                            <span class="min-w-[2.6rem] text-center text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                {{ Math.round(zoomScale * 100) }}%
                            </span>
                            <button
                                type="button"
                                class="rounded-full px-2 py-1 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                                :disabled="zoomScale >= 2.4"
                                :aria-label="$t('Zoom in')"
                                @click="adjustZoom(0.25)"
                            >
                                +
                            </button>
                            <button
                                type="button"
                                class="rounded-full px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="resetView"
                            >
                                {{ $t('Reset') }}
                            </button>
                        </div>

                        <span class="hidden items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/85 px-3 py-1 text-[11px] font-medium text-slate-600 shadow-2xs backdrop-blur-xs sm:inline-flex dark:border-slate-700 dark:bg-slate-900/85 dark:text-slate-300">
                            {{ $t('Drag to rotate') }} · {{ $t('Scroll or pinch to zoom') }}
                        </span>
                    </div>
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
                        class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border bg-white p-1 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 dark:bg-slate-800"
                        :class="selectedImage === image ? 'border-teal-700 dark:border-teal-400' : 'border-slate-200 hover:border-teal-500 dark:border-slate-700'"
                        :aria-label="`${labels.viewImage} ${index + 1}`"
                        :aria-pressed="selectedImage === image"
                        @click="selectThumbnail(image, index)"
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

                <div v-if="product.sizes?.length" class="mt-6 grid gap-2">
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-extrabold text-slate-900 dark:text-slate-100">
                            {{ labels.size || 'Size' }}
                            <span v-if="selectedSize" class="ml-1.5 font-bold text-teal-800 dark:text-teal-300">: {{ selectedSize }}</span>
                        </span>
                        <span v-if="!selectedSize" class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ labels.selectSize || 'Select size' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="size in product.sizes"
                            :key="size"
                            type="button"
                            class="min-w-[2.75rem] rounded-lg border px-3 py-1.5 text-sm font-bold transition"
                            :class="selectedSize === size
                                ? 'border-teal-700 bg-teal-700 text-white shadow-2xs dark:border-teal-500 dark:bg-teal-600'
                                : 'border-slate-300 bg-white text-slate-800 hover:border-teal-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100'"
                            :aria-pressed="selectedSize === size"
                            @click="selectedSize = size; cartError = ''"
                        >
                            {{ size }}
                        </button>
                    </div>
                </div>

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
