<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { ajaxRequest, emitCartCount } from '../utils/ajax';

defineOptions({ layout: AppLayout });

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    vendors: {
        type: Array,
        required: true,
    },
    availableSizes: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        required: true,
    },
    shopUrl: {
        type: String,
        required: true,
    },
    searchSummary: {
        type: String,
        default: null,
    },
    resultsCount: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const filterKeys = ['category', 'subcategory', 'size', 'min_price', 'max_price', 'vendor', 'sort', 'search'];
const filterValues = ref({ ...props.filters });
const pageQuery = ref(queryFromUrl(page.url));
const localProducts = ref(props.products);
const localResultsCount = ref(props.resultsCount);
const localSearchSummary = ref(props.searchSummary);
const isFiltering = ref(false);
const filterErrors = ref({});
const mobileFiltersOpen = ref(false);
const addingProductId = ref(null);
const cartError = ref('');
const cartSuccess = ref('');
const brokenUrls = ref(new Set());
let feedbackTimer = null;
let searchDebounceTimer = null;
let activeFilterController = null;

const transparentBlank =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='180' viewBox='0 0 240 180'%3E%3C/svg%3E";

function hasValidImage(src) {
    return (
        typeof src === 'string' &&
        src.trim() !== '' &&
        !brokenUrls.value.has(src)
    );
}

function ownImageSrc(src) {
    if (hasValidImage(src)) {
        return src;
    }
    return transparentBlank;
}

function handleBrokenImg(event, src) {
    if (typeof src === 'string' && src.trim() !== '') {
        brokenUrls.value.add(src);
    }
    if (event?.target && event.target.dataset.brokenHandled !== '1') {
        event.target.dataset.brokenHandled = '1';
        event.target.src = transparentBlank;
    }
}

const errors = computed(() => ({ ...(page.props.errors ?? {}), ...filterErrors.value }));

const hasActiveFilters = computed(() =>
    Boolean(
        filterValues.value.category ||
        filterValues.value.subcategory ||
        filterValues.value.size ||
        filterValues.value.min_price ||
        filterValues.value.max_price ||
        filterValues.value.vendor ||
        filterValues.value.sort === 'popular' ||
        filterValues.value.search ||
        localSearchSummary.value
    )
);

const selectedCategory = computed(() => {
    const subSlug = filterValues.value.subcategory;
    const categorySlug = filterValues.value.category;

    if (subSlug) {
        return props.categories.flatMap((category) => category.children ?? []).find((category) => category.slug === subSlug)
            ?? props.categories.find((category) => category.slug === categorySlug);
    }

    return props.categories.find((category) => category.slug === categorySlug)
        ?? props.categories.flatMap((category) => category.children ?? []).find((category) => category.slug === categorySlug);
});

const isParentCategoryFilter = computed(() =>
    Boolean(
        !filterValues.value.subcategory &&
        selectedCategory.value &&
        Array.isArray(selectedCategory.value.children) &&
        selectedCategory.value.children.length > 0
    )
);

const featuredCategoryCards = computed(() =>
    props.categories
        .map((category) => {
            const sourceProducts = Array.isArray(category.preview_products)
                ? category.preview_products
                : props.products.data.filter(
                    (p) =>
                        p.category_slug === category.slug ||
                        p.category === category.name ||
                        category.children?.some((c) => c.slug === p.category_slug || c.name === p.category)
                );

            const categoryProducts = sourceProducts.filter((p) => hasValidImage(p.image));

            if (!categoryProducts.length) {
                return null;
            }

            const tiles = [];
            const usedProductIds = new Set();

            if (category.children?.length) {
                for (const child of category.children) {
                    if (tiles.length >= 4) break;
                    const match = categoryProducts.find(
                        (p) => p.category_slug === child.slug || p.category === child.name
                    );
                    if (match) {
                        usedProductIds.add(match.id);
                        tiles.push({
                            key: `sub-${child.slug}`,
                            type: 'subcategory',
                            slug: child.slug,
                            name: child.name,
                            image: match.image,
                        });
                    }
                }
            }

            for (const product of categoryProducts) {
                if (tiles.length >= 4) break;
                if (usedProductIds.has(product.id)) continue;
                usedProductIds.add(product.id);
                tiles.push({
                    key: `prod-${product.id}`,
                    type: 'product',
                    href: product.href,
                    name: product.name,
                    price: product.price,
                    image: product.image,
                });
            }

            while (tiles.length < 4) {
                tiles.push({
                    key: `empty-${category.slug}-${tiles.length}`,
                    type: 'empty',
                });
            }

            return {
                ...category,
                tiles,
            };
        })
        .filter(Boolean)
        .slice(0, 4)
);

const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

watch(() => props.filters, (filters) => {
    filterValues.value = { ...filters };
}, { deep: true });

watch(() => props.products, (nextProducts) => {
    localProducts.value = nextProducts;
}, { deep: true });

watch(() => props.resultsCount, (nextCount) => {
    localResultsCount.value = nextCount;
});

watch(() => props.searchSummary, (nextSummary) => {
    localSearchSummary.value = nextSummary;
});

watch(() => page.url, (url) => {
    pageQuery.value = queryFromUrl(url);
});

onBeforeUnmount(() => {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
    }
    if (activeFilterController) {
        activeFilterController.abort();
    }
});

function queryFromUrl(url) {
    const queryString = url.includes('?') ? url.slice(url.indexOf('?') + 1) : '';
    const params = new URLSearchParams(queryString);
    const query = {};

    params.forEach((value, key) => {
        if (Object.prototype.hasOwnProperty.call(query, key)) {
            query[key] = Array.isArray(query[key]) ? [...query[key], value] : [query[key], value];
        } else {
            query[key] = value;
        }
    });

    return query;
}

async function visitFilters(changes = {}, clear = false) {
    const query = { ...pageQuery.value };

    delete query.page;

    if (clear) {
        filterKeys.forEach((key) => {
            delete query[key];
        });
    }

    Object.entries(changes).forEach(([key, value]) => {
        if (value === null || value === undefined || value === '') {
            delete query[key];
        } else {
            query[key] = value;
        }
    });

    pageQuery.value = query;
    filterErrors.value = {};

    const params = new URLSearchParams();
    Object.entries(query).forEach(([key, value]) => {
        if (Array.isArray(value)) {
            value.forEach((v) => params.append(key, String(v)));
        } else if (value !== null && value !== undefined && value !== '') {
            params.set(key, String(value));
        }
    });

    const queryString = params.toString();
    const nextUrl = queryString ? `${props.shopUrl}?${queryString}` : props.shopUrl;

    if (typeof window !== 'undefined' && window.history?.replaceState) {
        window.history.replaceState({}, '', nextUrl);
    }

    if (activeFilterController) {
        activeFilterController.abort();
    }
    activeFilterController = new AbortController();
    isFiltering.value = true;

    try {
        const ajaxUrl = queryString ? `${props.shopUrl}?${queryString}&ajax=1` : `${props.shopUrl}?ajax=1`;
        const result = await ajaxRequest(ajaxUrl, {
            method: 'GET',
            signal: activeFilterController.signal,
        });

        if (result.redirected) {
            return;
        }

        if (!result.ok) {
            if (result.status === 422 && result.errors) {
                const flatErrors = {};
                Object.entries(result.errors).forEach(([k, v]) => {
                    flatErrors[k] = Array.isArray(v) ? v[0] : v;
                });
                filterErrors.value = flatErrors;
                return;
            }
            router.get(props.shopUrl, query, { preserveState: true, preserveScroll: true, replace: true });
            return;
        }

        if (result.data?.products) {
            localProducts.value = result.data.products;
        }
        if (result.data?.resultsCount !== undefined) {
            localResultsCount.value = result.data.resultsCount;
        }
        if (result.data?.searchSummary !== undefined) {
            localSearchSummary.value = result.data.searchSummary;
        }
        if (result.data?.filters) {
            filterValues.value = { ...result.data.filters };
        }
    } catch (error) {
        if (error?.name !== 'AbortError') {
            router.get(props.shopUrl, query, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }
    } finally {
        isFiltering.value = false;
    }
}

function selectSizeFilter(size) {
    const nextSize = filterValues.value.size === size ? '' : size;
    filterValues.value.size = nextSize;
    visitFilters({ size: nextSize });
}

function onSearchInput() {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
    }
    searchDebounceTimer = setTimeout(() => {
        visitFilters({ search: filterValues.value.search });
    }, 300);
}

function selectCategoryCard(categorySlug, subcategorySlug = '') {
    filterValues.value.category = categorySlug;
    filterValues.value.subcategory = subcategorySlug;
    visitFilters({
        category: categorySlug,
        subcategory: subcategorySlug,
    });
}

const hasPriceFilter = computed(() =>
    Boolean(props.filters?.min_price !== '' && props.filters?.min_price !== null && props.filters?.min_price !== undefined) ||
    Boolean(props.filters?.max_price !== '' && props.filters?.max_price !== null && props.filters?.max_price !== undefined)
);

function changePriceRange() {
    visitFilters({
        min_price: filterValues.value.min_price,
        max_price: filterValues.value.max_price,
    });
}

function clearPriceFilter() {
    filterValues.value.min_price = '';
    filterValues.value.max_price = '';
    visitFilters({
        min_price: '',
        max_price: '',
    });
}

function clearFilters() {
    visitFilters({}, true);
}

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price) || 0);
}

function formatEtbPrice(price) {
    const num = Number(price) || 0;
    const hasDecimals = Math.round((num % 1) * 100) !== 0;

    return num.toLocaleString('en-US', {
        minimumFractionDigits: hasDecimals ? 2 : 0,
        maximumFractionDigits: 2,
    });
}

function popularRank(index) {
    const currentPage = Number(localProducts.value?.current_page ?? 1);
    const perPage = Number(localProducts.value?.per_page ?? 12);

    return (currentPage - 1) * perPage + index + 1;
}

function isPreviousPage(label) {
    return label.toLowerCase().includes('previous') || label.includes('&laquo;');
}

function isNextPage(label) {
    return label.toLowerCase().includes('next') || label.includes('&raquo;');
}

function displayPageLabel(label) {
    if (isPreviousPage(label)) return '‹';
    if (isNextPage(label)) return '›';
    return label;
}

function pageLabel(label) {
    if (isPreviousPage(label)) return props.labels.previousPage;
    if (isNextPage(label)) return props.labels.nextPage;
    return `${props.labels.pageTitle} ${label}`;
}

function showCartMessage(message, isError = false) {
    if (isError) {
        cartError.value = message;
        cartSuccess.value = '';
    } else {
        cartSuccess.value = message;
        cartError.value = '';
    }
    if (feedbackTimer) clearTimeout(feedbackTimer);
    feedbackTimer = setTimeout(() => {
        cartError.value = '';
        cartSuccess.value = '';
    }, 2500);
}

async function addToCart(product) {
    if (addingProductId.value !== null) {
        return;
    }

    if (Array.isArray(product.sizes) && product.sizes.length > 0) {
        router.visit(product.href);
        return;
    }

    addingProductId.value = product.id;

    try {
        const result = await ajaxRequest(product.addToCartUrl, {
            method: 'POST',
            body: { quantity: 1 },
        });

        if (result.redirected) {
            return;
        }

        if (!result.ok) {
            const msg = result.errors?.size?.[0] || result.errors?.quantity?.[0] || result.message || props.labels.unavailable;
            showCartMessage(msg, true);
            return;
        }

        if (typeof result.data?.cartCount === 'number') {
            emitCartCount(result.data.cartCount);
        }

        showCartMessage(result.message || props.labels.productAdded, false);
    } catch {
        showCartMessage(props.labels.unavailable, true);
    } finally {
        addingProductId.value = null;
    }
}

const TILE_PASTEL_TINTS = [
    'bg-rose-100/90 dark:bg-rose-950/40',
    'bg-sky-100/90 dark:bg-sky-950/40',
    'bg-amber-100/90 dark:bg-amber-950/40',
    'bg-indigo-100/90 dark:bg-indigo-950/40',
];

function tilePastelClass(index) {
    return TILE_PASTEL_TINTS[index % TILE_PASTEL_TINTS.length];
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <div class="min-h-screen overflow-x-clip bg-[#E3E6E6] dark:bg-slate-950">
        <!-- Top Amazon-style Result Bar -->
        <div class="border-b border-slate-300 bg-white shadow-2xs">
            <div class="mx-auto flex max-w-[1500px] flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-700">
                    <span
                        v-if="filterValues.sort === 'popular'"
                        class="rounded-full bg-[#FFD814] px-3 py-0.5 text-xs font-extrabold text-slate-950"
                    >
                        {{ labels.popular || 'Popular products' }}
                    </span>
                    <span class="font-semibold">{{ localResultsCount }}</span>
                    <template v-if="selectedCategory">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                            <span>{{ selectedCategory.name }}</span>
                            <span v-if="isParentCategoryFilter" class="font-medium text-emerald-700/80 dark:text-emerald-300/80">
                                ({{ $t('All subcategories') }})
                            </span>
                            <button
                                type="button"
                                class="ms-0.5 rounded-full px-1 text-emerald-700 hover:bg-emerald-200/70 hover:text-emerald-950 dark:text-emerald-300 dark:hover:bg-emerald-900"
                                :aria-label="labels.clearFilters"
                                @click="clearFilters"
                            >
                                ×
                            </button>
                        </span>
                    </template>
                    <template v-else-if="localSearchSummary">
                        <span class="font-extrabold text-[#C45500]">{{ localSearchSummary }}</span>
                    </template>
                </div>

                <div class="flex items-center gap-2">
                    <label for="top-shop-sort" class="text-xs font-semibold text-slate-600">
                        {{ labels.sortBy }}:
                    </label>
                    <select
                        id="top-shop-sort"
                        v-model="filterValues.sort"
                        class="rounded-lg border border-slate-300 bg-[#F0F2F2] py-1.5 pe-8 ps-3 text-xs font-semibold text-slate-800 shadow-2xs hover:bg-[#E3E6E6] focus:border-teal-700 focus:ring-teal-700"
                        @change="visitFilters({ sort: filterValues.sort })"
                    >
                        <option value="featured">{{ labels.featured }}</option>
                        <option value="popular">{{ labels.popular || 'Popular products' }}</option>
                        <option value="newest">{{ labels.newest }}</option>
                        <option value="price_asc">{{ labels.priceLowToHigh }}</option>
                        <option value="price_desc">{{ labels.priceHighToLow }}</option>
                        <option value="name_asc">{{ labels.nameAToZ }}</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Popular & Trending Header Bar -->
        <section
            v-if="filterValues.sort === 'popular'"
            class="border-b border-amber-200/80 bg-gradient-to-r from-amber-50 via-white to-emerald-50/70 dark:border-slate-700 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/50"
        >
            <div class="mx-auto flex max-w-[1500px] flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#FFD814] text-sm font-black text-slate-950 shadow-2xs" aria-hidden="true">★</span>
                    <div>
                        <h1 class="text-base font-black tracking-tight text-slate-950 sm:text-lg dark:text-white">
                            {{ $t('Popular & Trending') }}
                        </h1>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            {{ $t('Top-performing and most-ordered items across HabeshaCart.') }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-full border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-800 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    @click="clearFilters"
                >
                    {{ $t('Browse all departments') }}
                </button>
            </div>
        </section>

        <main class="mx-auto max-w-[1500px] px-4 py-5 sm:px-6">
            <!-- Toast Feedback -->
            <p
                v-if="cartSuccess"
                class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-900 shadow-xs"
                role="status"
                aria-live="polite"
            >
                ✓ {{ cartSuccess }}
            </p>
            <p
                v-if="cartError"
                class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-900 shadow-xs"
                role="alert"
            >
                {{ cartError }}
            </p>

            <!-- Amazon-style 2x2 Category Showcase Cards (shown on main Shop view, page 1 only) -->
            <section
                v-if="!hasActiveFilters && Number(products.current_page ?? 1) === 1 && featuredCategoryCards.length"
                class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                aria-label="Shop by category"
            >
                <div
                    v-for="cat in featuredCategoryCards"
                    :key="cat.slug"
                    class="flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md dark:border-slate-700 dark:bg-slate-900"
                >
                    <div class="flex flex-1 flex-col">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h2 class="line-clamp-1 text-lg font-extrabold tracking-tight text-slate-950 dark:text-white">
                                {{ cat.name }}
                            </h2>
                            <button
                                type="button"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                :aria-label="`Open ${cat.name}`"
                                :title="`Browse ${cat.name}`"
                                @click="selectCategoryCard(cat.slug)"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    class="h-5 w-5 rtl:rotate-180"
                                    aria-hidden="true"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>
                        </div>

                        <!-- 2x2 Pastel-Tinted Grid -->
                        <div class="grid flex-1 grid-cols-2 grid-rows-2 gap-3">
                            <template v-for="(tile, tIdx) in cat.tiles" :key="tile.key">
                                <button
                                    v-if="tile.type === 'subcategory'"
                                    type="button"
                                    :class="tilePastelClass(tIdx)"
                                    class="group flex h-full flex-col items-center justify-between rounded-xl border border-black/5 p-2.5 text-center transition hover:shadow-sm dark:border-white/5"
                                    @click="selectCategoryCard(cat.slug, tile.slug)"
                                >
                                    <div class="flex h-24 w-full items-center justify-center overflow-hidden sm:h-28">
                                        <img
                                            :src="ownImageSrc(tile.image)"
                                            :alt="tile.name"
                                            class="h-full w-full object-contain mix-blend-multiply transition duration-200 group-hover:scale-105 dark:mix-blend-normal"
                                            @error="handleBrokenImg($event, tile.image)"
                                        >
                                    </div>
                                    <span class="mt-2 line-clamp-1 w-full text-xs font-semibold text-slate-800 group-hover:text-[#C45500] dark:text-slate-100">
                                        {{ tile.name }}
                                    </span>
                                </button>

                                <Link
                                    v-else-if="tile.type === 'product'"
                                    :href="tile.href"
                                    :class="tilePastelClass(tIdx)"
                                    class="group flex h-full flex-col items-center justify-between rounded-xl border border-black/5 p-2.5 text-center transition hover:shadow-sm dark:border-white/5"
                                >
                                    <div class="flex h-24 w-full items-center justify-center overflow-hidden sm:h-28">
                                        <img
                                            :src="ownImageSrc(tile.image)"
                                            :alt="tile.name"
                                            class="h-full w-full object-contain mix-blend-multiply transition duration-200 group-hover:scale-105 dark:mix-blend-normal"
                                            @error="handleBrokenImg($event, tile.image)"
                                        >
                                    </div>
                                    <div class="mt-2 w-full">
                                        <span class="line-clamp-1 block w-full text-xs font-semibold text-slate-800 group-hover:text-[#C45500] dark:text-slate-100">
                                            {{ tile.name }}
                                        </span>
                                        <span class="mt-0.5 line-clamp-1 block text-[11px] font-bold text-slate-950 dark:text-amber-300">
                                            {{ formatPrice(tile.price) }}
                                        </span>
                                    </div>
                                </Link>

                                <div
                                    v-else
                                    :class="tilePastelClass(tIdx)"
                                    class="flex h-full flex-col items-center justify-center rounded-xl border border-black/5 p-2.5 dark:border-white/5"
                                    aria-hidden="true"
                                >
                                    <div class="h-24 w-full sm:h-28" />
                                </div>
                            </template>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-4 w-fit text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline dark:text-teal-400 dark:hover:text-amber-300"
                        @click="selectCategoryCard(cat.slug)"
                    >
                        {{ $t('See more in') }} {{ cat.name }}
                    </button>
                </div>
            </section>

            <!-- Mobile Filter Button -->
            <div class="mb-4 lg:hidden">
                <button
                    type="button"
                    aria-controls="shop-filter-panel"
                    :aria-expanded="mobileFiltersOpen"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 shadow-2xs"
                    @click="mobileFiltersOpen = !mobileFiltersOpen"
                >
                    <span aria-hidden="true">☷</span>
                    {{ labels.filters }}
                </button>
            </div>

            <!-- Main Amazon Sidebar + 4-Column Product Grid -->
            <div class="grid items-start gap-5 lg:grid-cols-[15.5rem_minmax(0,1fr)]">
                <!-- Left Department & Price Sidebar -->
                <aside :aria-label="labels.filters" class="rounded-lg bg-white p-4 shadow-2xs">
                    <div
                        id="shop-filter-panel"
                        class="space-y-5"
                        :class="mobileFiltersOpen ? 'block' : 'hidden lg:block'"
                    >
                        <div class="flex items-center justify-between border-b border-slate-200 pb-2.5 dark:border-slate-700">
                            <h2 class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ labels.filters }}</h2>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline dark:text-teal-400"
                                @click="clearFilters"
                            >
                                {{ labels.clearFilters }}
                            </button>
                        </div>

                        <!-- Live Search Filter -->
                        <div class="space-y-1.5">
                            <label for="shop-live-search" class="block text-xs font-extrabold uppercase tracking-wider text-slate-900 dark:text-slate-100">
                                {{ $t('Search') }}
                            </label>
                            <input
                                id="shop-live-search"
                                v-model="filterValues.search"
                                type="search"
                                :placeholder="$t('Search products...')"
                                class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-400"
                                @input="onSearchInput"
                            >
                        </div>

                        <!-- Amazon-style clickable Department list -->
                        <div class="space-y-1.5">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">
                                {{ labels.category }}
                            </h3>
                            <ul class="space-y-1 text-sm">
                                <li>
                                    <button
                                        type="button"
                                        class="w-full text-left transition hover:text-[#C45500]"
                                        :class="!filterValues.category ? 'font-extrabold text-slate-950' : 'text-slate-700'"
                                        @click="selectCategoryCard('')"
                                    >
                                        {{ labels.allCategories }}
                                    </button>
                                </li>
                                <li v-for="category in categories" :key="category.slug" class="space-y-1">
                                    <button
                                        type="button"
                                        class="w-full text-left transition hover:text-[#C45500]"
                                        :class="filterValues.category === category.slug ? 'font-extrabold text-[#C45500]' : 'text-slate-700'"
                                        @click="selectCategoryCard(category.slug)"
                                    >
                                        {{ category.name }}
                                    </button>
                                    <ul v-if="category.children?.length" class="space-y-1 ps-3">
                                        <li v-for="sub in category.children" :key="sub.slug">
                                            <button
                                                type="button"
                                                class="w-full text-left text-xs transition hover:text-[#C45500]"
                                                :class="filterValues.subcategory === sub.slug ? 'font-extrabold text-[#C45500]' : 'text-slate-600'"
                                                @click="selectCategoryCard(category.slug, sub.slug)"
                                            >
                                                {{ sub.name }}
                                            </button>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </div>

                        <!-- Price Range -->
                        <fieldset class="space-y-2.5 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <div class="flex items-center justify-between gap-2">
                                <legend class="text-xs font-extrabold uppercase tracking-wider text-slate-900 dark:text-slate-100">
                                    {{ labels.priceRange }} (ETB)
                                </legend>
                                <button
                                    v-if="hasPriceFilter"
                                    type="button"
                                    class="text-[11px] font-semibold text-[#007185] hover:text-[#C7511F] hover:underline dark:text-teal-400"
                                    @click="clearPriceFilter"
                                >
                                    {{ $t('Clear price filter') }}
                                </button>
                            </div>
                            <form class="space-y-2" @submit.prevent="changePriceRange">
                                <div class="grid grid-cols-2 gap-2">
                                    <input
                                        id="shop-min-price"
                                        v-model="filterValues.min_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :placeholder="labels.minPrice"
                                        :aria-label="labels.minPrice"
                                        class="min-w-0 rounded-md border-slate-300 bg-white text-xs text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-400"
                                    >
                                    <input
                                        id="shop-max-price"
                                        v-model="filterValues.max_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :placeholder="labels.maxPrice"
                                        :aria-label="labels.maxPrice"
                                        class="min-w-0 rounded-md border-slate-300 bg-white text-xs text-slate-900 focus:border-teal-700 focus:ring-teal-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-400"
                                    >
                                </div>
                                <button
                                    type="submit"
                                    class="w-full rounded-md border border-slate-300 bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-900 transition hover:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                >
                                    {{ $t('Apply') }}
                                </button>
                            </form>
                            <p v-if="errors.min_price" class="text-xs font-medium text-red-700 dark:text-rose-400" role="alert">
                                {{ errors.min_price }}
                            </p>
                            <p v-if="errors.max_price" class="text-xs font-medium text-red-700 dark:text-rose-400" role="alert">
                                {{ errors.max_price }}
                            </p>
                        </fieldset>

                        <!-- Size Filter -->
                        <div v-if="availableSizes.length" class="space-y-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900 dark:text-slate-100">
                                {{ $t('Size') }}
                            </h3>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="size in availableSizes"
                                    :key="size"
                                    type="button"
                                    class="rounded-md border px-2 py-1 text-xs font-bold transition"
                                    :class="filterValues.size === size
                                        ? 'border-teal-700 bg-teal-700 text-white dark:border-teal-500 dark:bg-teal-600'
                                        : 'border-slate-300 bg-white text-slate-700 hover:border-teal-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200'"
                                    :aria-pressed="filterValues.size === size"
                                    @click="selectSizeFilter(size)"
                                >
                                    {{ size }}
                                </button>
                            </div>
                        </div>

                        <!-- Sellers -->
                        <div v-if="vendors.length" class="space-y-2 border-t border-slate-200 pt-4">
                            <label for="shop-vendor" class="block text-xs font-extrabold uppercase tracking-wider text-slate-900">
                                {{ labels.seller }}
                            </label>
                            <select
                                id="shop-vendor"
                                v-model="filterValues.vendor"
                                class="w-full rounded-md border-slate-300 text-xs focus:border-teal-700 focus:ring-teal-700"
                                @change="visitFilters({ vendor: filterValues.vendor })"
                            >
                                <option value="">{{ labels.allSellers }}</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">
                                    {{ vendor.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </aside>

                <!-- Right Product Grid (Amazon 4-Column Cards) -->
                <section :aria-label="labels.pageTitle" class="min-w-0 transition-opacity" :class="isFiltering ? 'opacity-60' : 'opacity-100'">
                    <div
                        v-if="localProducts.data.length"
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"
                    >
                        <article
                            v-for="(product, idx) in localProducts.data"
                            :key="product.id"
                            class="flex min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-3 transition hover:shadow-md dark:border-slate-700 dark:bg-slate-900"
                        >
                            <div>
                                <!-- Image Box -->
                                <Link
                                    :href="product.href"
                                    class="relative flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl bg-slate-50 p-3 dark:bg-slate-800/70"
                                    :aria-label="labels.viewProduct.replace(':product', product.name)"
                                >
                                    <span
                                        v-if="filterValues.sort === 'popular' && popularRank(idx) <= 12"
                                        class="absolute start-2.5 top-2.5 z-10 rounded-full px-2.5 py-0.5 text-[11px] font-black shadow-xs"
                                        :class="popularRank(idx) <= 3 ? 'bg-[#FFD814] text-slate-950' : 'bg-slate-900 text-white dark:bg-teal-600'"
                                    >
                                        #{{ popularRank(idx) }}
                                    </span>
                                    <span
                                        v-else-if="product.isSponsored"
                                        class="absolute start-2.5 top-2.5 z-10 rounded-xs bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-900"
                                    >
                                        {{ labels.sponsored }}
                                    </span>
                                    <img
                                        :src="ownImageSrc(product.image)"
                                        :alt="product.name"
                                        loading="lazy"
                                        class="max-h-full w-full object-contain mix-blend-multiply transition duration-300 hover:scale-105 dark:mix-blend-normal"
                                        @error="handleBrokenImg($event, product.image)"
                                    >
                                </Link>

                                <!-- Product Info -->
                                <div class="pt-3 pb-2">
                                    <Link
                                        :href="product.href"
                                        class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 hover:text-[#C45500] dark:text-white"
                                    >
                                        {{ product.name }}
                                    </Link>

                                    <p class="mt-1 line-clamp-1 text-xs text-slate-500 dark:text-slate-400">
                                        {{ product.description }}
                                    </p>

                                    <!-- Rating -->
                                    <div class="mt-1.5 flex items-center gap-1 text-xs">
                                        <span class="tracking-tighter text-[#FFA41C]" aria-hidden="true">★★★★★</span>
                                        <span class="text-[11px] text-[#007185] dark:text-teal-400">({{ labels.notRatedYet }})</span>
                                    </div>

                                    <!-- Clean ETB Price -->
                                    <div class="mt-2 flex items-baseline gap-1 text-slate-950 dark:text-white">
                                        <span class="text-xs font-bold text-slate-600 dark:text-slate-400">ETB</span>
                                        <span class="text-xl font-black leading-none tracking-tight">
                                            {{ formatEtbPrice(product.price) }}
                                        </span>
                                    </div>

                                    <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">
                                        {{ labels.seller }}: <span class="font-semibold">{{ product.vendor }}</span>
                                    </p>

                                    <p
                                        class="mt-1 text-xs font-semibold"
                                        :class="product.stock > 0 ? 'text-[#007600] dark:text-emerald-400' : 'text-[#B12704] dark:text-rose-400'"
                                    >
                                        {{ product.stock > 0 ? labels.inStock : labels.outOfStock }}
                                    </p>
                                </div>
                            </div>

                            <!-- Bottom Action Buttons -->
                            <div class="space-y-1.5 pt-1">
                                <button
                                    type="button"
                                    class="w-full rounded-full bg-[#FFD814] px-3 py-2 text-xs font-bold text-slate-950 shadow-2xs transition hover:bg-[#F7CA00] disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500"
                                    :disabled="addingProductId !== null || product.stock < 1"
                                    :aria-busy="addingProductId === product.id"
                                    @click="addToCart(product)"
                                >
                                    {{ product.stock > 0 ? labels.addToCart : labels.unavailable }}
                                </button>
                                <Link
                                    :href="product.href"
                                    class="block w-full rounded-full border border-slate-300 bg-white px-3 py-1.5 text-center text-xs font-semibold text-slate-800 transition hover:bg-slate-50"
                                >
                                    {{ labels.viewDetails }}
                                </Link>
                            </div>
                        </article>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="rounded-lg bg-white px-6 py-14 text-center shadow-2xs dark:bg-slate-900">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-2xl font-bold text-teal-800 dark:bg-teal-950/60 dark:text-teal-300" aria-hidden="true">
                            ⌕
                        </div>
                        <h2 class="mt-4 text-lg font-extrabold text-slate-900 dark:text-white">{{ labels.noProductsFound }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600 dark:text-slate-300">
                            {{ hasPriceFilter ? $t('No products match the selected price range.') : labels.emptyDescription }}
                        </p>
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                            <button
                                v-if="hasPriceFilter"
                                type="button"
                                class="inline-flex rounded-full bg-[#FFD814] px-5 py-2 text-sm font-bold text-slate-950 transition hover:bg-[#F7CA00]"
                                @click="clearPriceFilter"
                            >
                                {{ $t('Clear price filter') }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex rounded-full px-5 py-2 text-sm font-bold transition"
                                :class="hasPriceFilter
                                    ? 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700'
                                    : 'bg-[#FFD814] text-slate-950 hover:bg-[#F7CA00]'"
                                @click="clearFilters"
                            >
                                {{ labels.clearFilters }}
                            </button>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <nav
                        v-if="localProducts.links.length > 3"
                        class="mt-6 min-w-0 overflow-x-auto"
                        :aria-label="labels.pagination"
                    >
                        <div class="flex min-w-max items-center justify-center gap-1">
                            <template v-for="(link, index) in localProducts.links" :key="`${link.label}-${index}`">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-state
                                    preserve-scroll
                                    :aria-label="pageLabel(link.label)"
                                    :aria-current="link.active ? 'page' : undefined"
                                    class="inline-flex min-w-10 items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold transition"
                                    :class="link.active
                                        ? 'border-slate-900 bg-slate-900 text-white'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                >
                                    {{ displayPageLabel(link.label) }}
                                </Link>
                                <span
                                    v-else
                                    aria-disabled="true"
                                    class="inline-flex min-w-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-400"
                                >
                                    {{ displayPageLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </nav>
                </section>
            </div>
        </main>
    </div>
</template>
