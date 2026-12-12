<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps({
    heroSlides: {
        type: Array,
        required: true,
    },
    showcaseCards: {
        type: Array,
        required: true,
    },
    featuredProducts: {
        type: Array,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const activeSlideIndex = ref(0);
const autoplayPaused = ref(false);
const addingProductId = ref(null);
const cartError = ref('');
const cartSuccess = ref('');
const activeSlide = computed(() => props.heroSlides[activeSlideIndex.value] ?? null);
const shopUrl = computed(() => page.props.storefront.links.shop);

// ባዶ ካርዶችን አጣርቶ ያላቸውን ብቻ እንዲያሳይ ያደርጋል (ባዶ ነጭ ሳጥን እንዳይፈጠር)
const visibleShowcaseCards = computed(() =>
    props.showcaseCards.filter((card) => Array.isArray(card.items) && card.items.length > 0),
);

const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

let autoplayTimer = null;

function showSlide(index) {
    if (props.heroSlides.length === 0) {
        return;
    }

    activeSlideIndex.value = (index + props.heroSlides.length) % props.heroSlides.length;
}

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price));
}

function addToCart(product) {
    if (addingProductId.value !== null) {
        return;
    }

    addingProductId.value = product.id;
    cartError.value = '';
    cartSuccess.value = '';

    router.post(product.addToCartUrl, { quantity: 1 }, {
        preserveScroll: true,
        onSuccess: () => {
            cartSuccess.value = page.props.flash?.success ?? props.labels.productAdded;
        },
        onError: (errors) => {
            if (typeof errors.quantity === 'string') {
                cartError.value = errors.quantity;
            }
        },
        onFinish: () => {
            addingProductId.value = null;
        },
    });
}

onMounted(() => {
    if (
        props.heroSlides.length > 1
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        autoplayTimer = window.setInterval(() => {
            if (!autoplayPaused.value) {
                showSlide(activeSlideIndex.value + 1);
            }
        }, 6500);
    }
});

onBeforeUnmount(() => {
    if (autoplayTimer !== null) {
        window.clearInterval(autoplayTimer);
    }
});
</script>

<template>
    <Head :title="labels.pageTitle" />

    <!-- Hero Banner -->
    <section class="bg-[#e3e6e6]">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-7 lg:px-8">
            <div class="grid overflow-hidden rounded-2xl bg-[#131921] shadow-xl lg:grid-cols-2">
                <div class="flex flex-col items-start justify-center p-6 text-white sm:p-10">
                    <p class="text-xs font-black uppercase tracking-[0.2em] text-amber-300">
                        {{ activeSlide?.eyebrow }}
                    </p>
                    <Transition name="hero-copy" mode="out-in">
                        <div v-if="activeSlide" :key="activeSlide.id">
                            <h1 class="mt-3 max-w-xl text-3xl font-black leading-tight sm:text-5xl">
                                {{ activeSlide.title }}
                            </h1>
                            <p class="mt-4 max-w-lg text-sm leading-6 text-slate-200 sm:text-base">
                                {{ activeSlide.description }}
                            </p>
                            <Link
                                :href="activeSlide.href"
                                class="mt-6 inline-flex items-center gap-2 rounded-lg bg-amber-400 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                            >
                                {{ activeSlide.cta }}
                                <span aria-hidden="true">&rarr;</span>
                            </Link>
                        </div>
                    </Transition>
                    <span class="mt-5 rounded-lg border border-white/20 px-3 py-2 text-xs font-bold text-slate-100">ETB</span>
                </div>

                <div
                    class="relative flex min-h-72 min-w-0 flex-col bg-[#d8dfdf] p-4 sm:min-h-96 sm:p-6"
                    role="region"
                    aria-roledescription="carousel"
                    :aria-label="labels.slideNavigation"
                    @mouseenter="autoplayPaused = true"
                    @mouseleave="autoplayPaused = false"
                >
                    <div class="relative min-h-0 flex-1 overflow-hidden rounded-xl bg-white">
                        <Transition name="hero-image" mode="out-in">
                            <div v-if="activeSlide" :key="activeSlide.id" class="absolute inset-0 flex items-center justify-center p-5 sm:p-8">
                                <img
                                    v-if="activeSlide.image"
                                    :src="activeSlide.image"
                                    :alt="activeSlide.title"
                                    class="h-full w-full object-contain"
                                >
                                <div v-else class="text-6xl font-black tracking-tight text-teal-800" aria-hidden="true">
                                    H<span class="text-amber-500">C</span>
                                </div>
                            </div>
                        </Transition>

                        <template v-if="heroSlides.length > 1">
                            <button
                                type="button"
                                class="absolute left-2 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-3xl leading-none text-slate-800 shadow-md transition hover:bg-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                :aria-label="labels.previousSlide"
                                @click="showSlide(activeSlideIndex - 1)"
                            >
                                <span aria-hidden="true">‹</span>
                            </button>
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-3xl leading-none text-slate-800 shadow-md transition hover:bg-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                :aria-label="labels.nextSlide"
                                @click="showSlide(activeSlideIndex + 1)"
                            >
                                <span aria-hidden="true">›</span>
                            </button>
                        </template>
                    </div>

                    <div
                        v-if="heroSlides.length > 1"
                        class="mt-4 flex items-center justify-center gap-2"
                        role="group"
                        :aria-label="labels.slideNavigation"
                    >
                        <button
                            v-for="(slide, index) in heroSlides"
                            :key="slide.id"
                            type="button"
                            class="h-2.5 w-2.5 rounded-full transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                            :class="activeSlideIndex === index ? 'scale-110 bg-teal-800' : 'bg-slate-400 hover:bg-slate-600'"
                            :aria-label="labels.goToSlide.replace(':number', String(index + 1))"
                            :aria-current="activeSlideIndex === index ? 'true' : undefined"
                            @click="showSlide(index)"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Amazon-style Showcase Cards -->
    <section
        v-if="visibleShowcaseCards.length"
        class="bg-[#eaeded] pb-8 pt-2"
        :aria-label="labels.shopByCategory"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div
                class="grid grid-cols-1 gap-5 sm:grid-cols-2"
                :class="visibleShowcaseCards.length >= 3 ? 'lg:grid-cols-4' : 'lg:grid-cols-2'"
            >
                <article
                    v-for="card in visibleShowcaseCards"
                    :key="card.title"
                    class="flex h-full min-w-0 flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5"
                >
                    <div>
                        <h2 class="mb-4 text-lg font-extrabold leading-tight text-slate-900">
                            {{ card.title }}
                        </h2>

                        <div class="grid grid-cols-2 gap-3">
                            <Link
                                v-for="item in card.items"
                                :key="item.href"
                                :href="item.href"
                                class="group min-w-0 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                            >
                                <div class="flex h-32 items-center justify-center overflow-hidden rounded-lg bg-slate-50 p-2 sm:h-36">
                                    <img
                                        v-if="item.image"
                                        :src="item.image"
                                        :alt="item.title"
                                        loading="lazy"
                                        class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                                    >
                                    <span v-else class="text-3xl font-black text-teal-800" aria-hidden="true">
                                        H<span class="text-amber-500">C</span>
                                    </span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-xs font-semibold leading-4 text-slate-700 group-hover:text-teal-800">
                                    {{ item.title }}
                                </p>
                            </Link>
                        </div>
                    </div>

                    <Link
                        :href="shopUrl"
                        class="mt-4 inline-block text-xs font-bold text-teal-800 hover:text-amber-600 hover:underline"
                    >
                        {{ labels.browseAll }} &rarr;
                    </Link>
                </article>
            </div>
        </div>
    </section>

    <!-- Popular Products Grid -->
    <section id="products-section" class="mx-auto max-w-7xl px-4 pb-14 pt-6 sm:px-6 lg:px-8" aria-labelledby="featured-products-heading">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-black uppercase tracking-[0.18em] text-teal-800">
                    {{ labels.featuredProducts }}
                </p>
                <h2 id="featured-products-heading" class="mt-1 text-2xl font-extrabold text-slate-900">
                    {{ labels.featuredProducts }}
                </h2>
            </div>
            <Link :href="shopUrl" class="text-sm font-bold text-teal-800 hover:underline">
                {{ labels.browseAll }}
            </Link>
        </div>

        <div v-if="featuredProducts.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 lg:gap-5">
            <article
                v-for="product in featuredProducts"
                :key="product.id"
                class="group flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg"
            >
                <Link
                    :href="product.href"
                    class="relative flex h-48 w-full items-center justify-center overflow-hidden border-b border-slate-100 bg-slate-50 p-3 sm:h-52 sm:p-4"
                    :aria-label="labels.viewProduct.replace(':product', product.name)"
                >
                    <img
                        :src="product.image"
                        :alt="product.name"
                        loading="lazy"
                        class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                    >
                    <span
                        v-if="product.isSponsored"
                        class="absolute right-2 top-2 rounded-full bg-amber-300 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide text-slate-950 shadow-sm"
                    >
                        {{ labels.sponsored }}
                    </span>
                </Link>

                <div class="flex flex-1 flex-col p-4">
                    <Link :href="product.href" class="line-clamp-2 min-h-[2.75rem] break-words text-sm font-bold leading-snug text-slate-800 transition hover:text-teal-800 sm:text-base">
                        {{ product.name }}
                    </Link>
                    <p class="mt-1 truncate text-xs text-slate-500">{{ product.vendor }}</p>

                    <div class="mt-2.5 flex items-baseline justify-between gap-2">
                        <p class="text-base font-black text-slate-900 sm:text-lg">
                            {{ formatPrice(product.price) }}
                        </p>
                        <span
                            class="text-xs font-semibold"
                            :class="product.stock > 0 ? 'text-emerald-700' : 'text-rose-600'"
                        >
                            {{ product.stockLabel }}
                        </span>
                    </div>

                    <div class="mt-auto flex flex-col gap-2 pt-4">
                        <Link
                            :href="product.href"
                            class="text-center text-xs font-bold text-teal-800 hover:underline"
                        >
                            {{ labels.viewDetails }}
                        </Link>

                        <button
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 disabled:cursor-wait disabled:opacity-70 sm:text-sm"
                            :disabled="addingProductId !== null || product.stock < 1"
                            :aria-busy="addingProductId === product.id"
                            @click="addToCart(product)"
                        >
                            <svg
                                v-if="addingProductId === product.id"
                                class="h-4 w-4 animate-spin"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                            </svg>
                            {{ labels.addToCart }}
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <div v-else class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
            <h3 class="text-lg font-extrabold">{{ labels.noProductsFound }}</h3>
            <Link :href="shopUrl" class="mt-5 inline-flex rounded-lg bg-teal-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal-900">
                {{ labels.browseAll }}
            </Link>
        </div>

        <p v-if="cartSuccess" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status" aria-live="polite">
            {{ cartSuccess }}
        </p>
        <p v-if="cartError" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
            {{ cartError }}
        </p>
    </section>
</template>

<style scoped>
.hero-copy-enter-active,
.hero-copy-leave-active,
.hero-image-enter-active,
.hero-image-leave-active {
    transition: opacity 180ms ease;
}

.hero-copy-enter-from,
.hero-copy-leave-to,
.hero-image-enter-from,
.hero-image-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .hero-copy-enter-active,
    .hero-copy-leave-active,
    .hero-image-enter-active,
    .hero-image-leave-active {
        transition-duration: 0.01ms;
    }
}
</style>