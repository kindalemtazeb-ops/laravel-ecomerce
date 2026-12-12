<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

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
const filterKeys = ['category', 'subcategory', 'min_price', 'max_price', 'vendor', 'sort'];
const filterValues = ref({ ...props.filters });
const pageQuery = ref(queryFromUrl(page.url));
const mobileFiltersOpen = ref(false);
const addingProductId = ref(null);
const cartError = ref('');
const cartSuccess = ref('');
const errors = computed(() => page.props.errors ?? {});
const selectedCategory = computed(() => {
    const categorySlug = filterValues.value.category;

    return props.categories.find((category) => category.slug === categorySlug)
        ?? props.categories.flatMap((category) => category.children).find((category) => category.slug === categorySlug);
});
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

watch(() => props.filters, (filters) => {
    filterValues.value = { ...filters };
}, { deep: true });

watch(() => page.url, (url) => {
    pageQuery.value = queryFromUrl(url);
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

function visitFilters(changes = {}, clear = false) {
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

    router.get(props.shopUrl, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function changeCategory() {
    filterValues.value.subcategory = '';
    visitFilters({
        category: filterValues.value.category,
        subcategory: '',
    });
}

function changePriceRange() {
    visitFilters({
        min_price: filterValues.value.min_price,
        max_price: filterValues.value.max_price,
    });
}

function clearFilters() {
    visitFilters({}, true);
}

function formatPrice(price) {
    return currencyFormatter.value.format(Number(price));
}

function isPreviousPage(label) {
    return label.toLowerCase().includes('previous') || label.includes('&laquo;');
}

function isNextPage(label) {
    return label.toLowerCase().includes('next') || label.includes('&raquo;');
}

function displayPageLabel(label) {
    if (isPreviousPage(label)) {
        return '‹';
    }

    if (isNextPage(label)) {
        return '›';
    }

    return label;
}

function pageLabel(label) {
    if (isPreviousPage(label)) {
        return props.labels.previousPage;
    }

    if (isNextPage(label)) {
        return props.labels.nextPage;
    }

    return `${props.labels.pageTitle} ${label}`;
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
        onError: (requestErrors) => {
            if (typeof requestErrors.quantity === 'string') {
                cartError.value = requestErrors.quantity;
            }
        },
        onFinish: () => {
            addingProductId.value = null;
        },
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-800">
                    {{ labels.marketplace }}
                </p>
                <h1 class="mt-1 text-2xl font-black text-slate-900 sm:text-3xl">
                    {{ labels.pageTitle }}
                </h1>
                <p v-if="searchSummary" class="mt-1 text-sm text-slate-600">
                    {{ searchSummary }}
                </p>
            </div>
            <p class="text-sm text-slate-600">{{ resultsCount }}</p>
        </div>

        <div class="mb-4 lg:hidden">
            <button
                type="button"
                aria-controls="shop-filter-panel"
                :aria-expanded="mobileFiltersOpen"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 shadow-sm"
                @click="mobileFiltersOpen = !mobileFiltersOpen"
            >
                <span aria-hidden="true">☷</span>
                {{ labels.filters }}
            </button>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <aside :aria-label="labels.filters" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div
                    id="shop-filter-panel"
                    class="space-y-5"
                    :class="mobileFiltersOpen ? 'block' : 'hidden lg:block'"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3">
                        <h2 class="text-base font-extrabold">{{ labels.filters }}</h2>
                        <button
                            type="button"
                            class="text-xs font-semibold text-teal-800 underline"
                            @click="clearFilters"
                        >
                            {{ labels.clearFilters }}
                        </button>
                    </div>

                    <div class="space-y-3">
                        <label for="shop-category" class="block text-sm font-bold">
                            {{ labels.category }}
                        </label>
                        <select
                            id="shop-category"
                            v-model="filterValues.category"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                            @change="changeCategory"
                        >
                            <option value="">{{ labels.allCategories }}</option>
                            <template v-for="category in categories" :key="category.slug">
                                <option :value="category.slug">{{ category.name }}</option>
                                <option
                                    v-for="subcategory in category.children"
                                    :key="subcategory.slug"
                                    :value="subcategory.slug"
                                >
                                    — {{ subcategory.name }}
                                </option>
                            </template>
                        </select>

                        <template v-if="selectedCategory?.children?.length">
                            <label for="shop-subcategory" class="block text-sm font-bold">
                                {{ labels.subcategory }}
                            </label>
                            <select
                                id="shop-subcategory"
                                v-model="filterValues.subcategory"
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                                @change="visitFilters({ subcategory: filterValues.subcategory })"
                            >
                                <option value="">{{ labels.allSubcategories }}</option>
                                <option
                                    v-for="subcategory in selectedCategory.children"
                                    :key="subcategory.slug"
                                    :value="subcategory.slug"
                                >
                                    {{ subcategory.name }}
                                </option>
                            </select>
                        </template>
                    </div>

                    <fieldset class="space-y-3">
                        <legend class="text-sm font-bold">{{ labels.priceRange }} (ETB)</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="sr-only" for="shop-min-price">{{ labels.minPrice }}</label>
                            <input
                                id="shop-min-price"
                                v-model="filterValues.min_price"
                                type="number"
                                min="0"
                                step="0.01"
                                :placeholder="labels.minPrice"
                                class="min-w-0 rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                                @change="changePriceRange"
                            >
                            <label class="sr-only" for="shop-max-price">{{ labels.maxPrice }}</label>
                            <input
                                id="shop-max-price"
                                v-model="filterValues.max_price"
                                type="number"
                                min="0"
                                step="0.01"
                                :placeholder="labels.maxPrice"
                                class="min-w-0 rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                                @change="changePriceRange"
                            >
                        </div>
                        <p v-if="errors.min_price" class="text-xs font-medium text-red-700" role="alert">
                            {{ errors.min_price }}
                        </p>
                        <p v-if="errors.max_price" class="text-xs font-medium text-red-700" role="alert">
                            {{ errors.max_price }}
                        </p>
                    </fieldset>

                    <div v-if="vendors.length" class="space-y-3">
                        <label for="shop-vendor" class="block text-sm font-bold">
                            {{ labels.seller }}
                        </label>
                        <select
                            id="shop-vendor"
                            v-model="filterValues.vendor"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                            @change="visitFilters({ vendor: filterValues.vendor })"
                        >
                            <option value="">{{ labels.allSellers }}</option>
                            <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">
                                {{ vendor.name }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-3">
                        <label for="shop-sort" class="block text-sm font-bold">
                            {{ labels.sortBy }}
                        </label>
                        <select
                            id="shop-sort"
                            v-model="filterValues.sort"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                            @change="visitFilters({ sort: filterValues.sort })"
                        >
                            <option value="featured">{{ labels.featured }}</option>
                            <option value="newest">{{ labels.newest }}</option>
                            <option value="price_asc">{{ labels.priceLowToHigh }}</option>
                            <option value="price_desc">{{ labels.priceHighToLow }}</option>
                            <option value="name_asc">{{ labels.nameAToZ }}</option>
                        </select>
                    </div>
                </div>
            </aside>

            <section :aria-label="labels.pageTitle" class="min-w-0">
                <div v-if="products.data.length" class="space-y-4">
                    <article
                        v-for="product in products.data"
                        :key="product.id"
                        class="grid min-w-0 gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[10rem_minmax(0,1fr)_10rem] sm:items-center sm:gap-6"
                    >
                        <Link
                            :href="product.href"
                            class="flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-slate-50 p-3"
                            :aria-label="labels.viewProduct.replace(':product', product.name)"
                        >
                            <img
                                :src="product.image"
                                :alt="product.name"
                                loading="lazy"
                                class="h-full w-full object-contain transition duration-300 hover:scale-105"
                            >
                        </Link>

                        <div class="flex min-w-0 flex-col gap-2">
                            <span
                                v-if="product.isSponsored"
                                class="w-fit rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-amber-900"
                            >
                                {{ labels.sponsored }}
                            </span>
                            <Link
                                :href="product.href"
                                class="line-clamp-2 text-base font-bold text-slate-900 hover:text-teal-800 sm:text-lg"
                            >
                                {{ product.name }}
                            </Link>
                            <p class="line-clamp-2 text-sm leading-5 text-slate-600">
                                {{ product.description }}
                            </p>
                            <p class="truncate text-xs text-slate-600">
                                {{ labels.seller }}:
                                <span class="font-semibold text-slate-800">{{ product.vendor }}</span>
                            </p>
                            <p class="flex flex-wrap items-center gap-x-2 text-xs text-slate-600">
                                <span class="text-amber-500" aria-hidden="true">★★★★★</span>
                                <span>{{ labels.notRatedYet }}</span>
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:border-t-0 sm:border-s sm:border-slate-200 sm:pt-0 sm:ps-4">
                            <p class="text-xl font-black text-slate-950">
                                {{ formatPrice(product.price) }}
                            </p>
                            <p
                                class="text-xs font-semibold"
                                :class="product.stock > 0 ? 'text-emerald-700' : 'text-rose-700'"
                            >
                                {{ product.stock > 0 ? labels.inStock : labels.outOfStock }}
                            </p>
                            <Link
                                :href="product.href"
                                class="rounded-full border border-slate-300 px-3 py-2 text-center text-xs font-bold text-slate-800 transition hover:bg-slate-50"
                            >
                                {{ labels.viewDetails }}
                            </Link>
                            <button
                                type="button"
                                class="w-full rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500"
                                :disabled="addingProductId !== null || product.stock < 1"
                                :aria-busy="addingProductId === product.id"
                                @click="addToCart(product)"
                            >
                                {{ product.stock > 0 ? labels.addToCart : labels.unavailable }}
                            </button>
                        </div>
                    </article>
                </div>

                <div v-else class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-2xl font-bold text-teal-800" aria-hidden="true">
                        ⌕
                    </div>
                    <h2 class="mt-4 text-lg font-extrabold">{{ labels.noProductsFound }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                        {{ labels.emptyDescription }}
                    </p>
                    <button
                        type="button"
                        class="mt-5 inline-flex rounded-lg bg-teal-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal-900"
                        @click="clearFilters"
                    >
                        {{ labels.clearFilters }}
                    </button>
                </div>

                <nav
                    v-if="products.links.length > 3"
                    class="mt-6 min-w-0 overflow-x-auto"
                    :aria-label="labels.pagination"
                >
                    <div class="flex min-w-max items-center justify-center gap-1">
                        <template v-for="(link, index) in products.links" :key="`${link.label}-${index}`">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-state
                                preserve-scroll
                                :aria-label="pageLabel(link.label)"
                                :aria-current="link.active ? 'page' : undefined"
                                class="inline-flex min-w-10 items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold transition"
                                :class="link.active
                                    ? 'border-teal-800 bg-teal-800 text-white'
                                    : 'border-slate-300 bg-white text-slate-700 hover:border-teal-700 hover:text-teal-800'"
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

                <p
                    v-if="cartSuccess"
                    class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
                    role="status"
                    aria-live="polite"
                >
                    {{ cartSuccess }}
                </p>
                <p
                    v-if="cartError"
                    class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
                    role="alert"
                >
                    {{ cartError }}
                </p>
            </section>
        </div>
    </main>
</template>
