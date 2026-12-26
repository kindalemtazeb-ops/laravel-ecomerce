<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { translate } from '../composables/useI18n';

defineOptions({ layout: AppLayout });

const page = usePage();
const isRtl = computed(() => (page.props.locale ?? 'en') === 'ar');

const props = defineProps({
    featuredProducts: {
        type: Array,
        default: () => [],
    },
    discoveryProducts: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    shopUrl: {
        type: String,
        default: '/shop',
    },
    labels: {
        type: Object,
        default: () => ({}),
    },
});

const heroSlideIndex = ref(0);
const viewportWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1280);

function updateViewportWidth() {
    viewportWidth.value = window.innerWidth;
}

onMounted(() => {
    updateViewportWidth();
    window.addEventListener('resize', updateViewportWidth);
});

onUnmounted(() => {
    window.removeEventListener('resize', updateViewportWidth);
});

const transparentBlank =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='180' viewBox='0 0 240 180'%3E%3C/svg%3E";

const heroThemeBySlug = {
    'mobile-accessories': {
        title: 'Mobiles & accessories',
        subtitle: 'Upgrade your smartphone',
        badge: 'Shop mobiles',
        wrapper: 'bg-gradient-to-b from-[#0F766E] via-[#0D9488] to-[#5EEAD4] text-white',
    },
    electronics: {
        title: 'Tech must-haves',
        subtitle: 'Shop electronics',
        badge: 'Shop tech',
        wrapper: 'bg-gradient-to-b from-[#5B7FA6] via-[#7A9CC0] to-[#AFC6DE] text-white',
    },
    fashion: {
        title: 'Step into style',
        subtitle: 'Shop fashion & apparel',
        badge: 'Shop fashion',
        wrapper: 'bg-gradient-to-b from-[#E024B0] via-[#EE5CC7] to-[#F7A8E3] text-white',
    },
    'home-kitchen': {
        title: 'Kitchen & home',
        subtitle: 'Shop home & kitchen',
        badge: 'Shop home',
        wrapper: 'bg-gradient-to-b from-[#5643B5] via-[#7361CC] to-[#ABA0E8] text-white',
    },
    'office-school-supplies': {
        title: 'Books & stationery',
        subtitle: 'Shop office & school',
        badge: 'Shop books',
        wrapper: 'bg-gradient-to-b from-[#B45309] via-[#D97706] to-[#FCD34D] text-white',
    },
    'beauty-personal-care': {
        title: 'Beauty & personal care',
        subtitle: 'Upgrade your routine',
        badge: 'Explore beauty',
        wrapper: 'bg-gradient-to-b from-[#0D736B] via-[#13A397] to-[#6ED4CA] text-white',
    },
    'computers-laptops': {
        title: 'Laptops & computing',
        subtitle: 'Work & study essentials',
        badge: 'Shop laptops',
        wrapper: 'bg-gradient-to-b from-[#1E3A8A] via-[#2563EB] to-[#93C5FD] text-white',
    },
    'health-household': {
        title: 'Health & household',
        subtitle: 'Everyday wellness picks',
        badge: 'Shop health',
        wrapper: 'bg-gradient-to-b from-[#047857] via-[#059669] to-[#6EE7B7] text-white',
    },
    deals: {
        title: 'Up to 35% off deals',
        subtitle: 'Shop top picks',
        badge: 'See deals',
        wrapper: 'bg-gradient-to-b from-[#7858FF] via-[#9980FF] to-[#C8B9FF] text-white',
    },
};

const flagshipHeroOrder = [
    'mobile-accessories',
    'electronics',
    'fashion',
    'home-kitchen',
    'office-school-supplies',
    'beauty-personal-care',
    'computers-laptops',
    'health-household',
    'womens-fashion',
    'mens-fashion',
];

const dynamicSlideThemes = [
    'bg-gradient-to-b from-[#0369A1] via-[#0284C7] to-[#38BDF8] text-white',
    'bg-gradient-to-b from-[#B45309] via-[#D97706] to-[#FBBF24] text-white',
    'bg-gradient-to-b from-[#4338CA] via-[#4F46E5] to-[#818CF8] text-white',
    'bg-gradient-to-b from-[#047857] via-[#059669] to-[#34D399] text-white',
];

const tileAccentBg = [
    'bg-slate-50 dark:bg-slate-800/80',
    'bg-sky-50/80 dark:bg-slate-800/80',
    'bg-amber-50/70 dark:bg-slate-800/80',
    'bg-rose-50/70 dark:bg-slate-800/80',
];

function normalizeImageSrc(src) {
    if (typeof src !== 'string') return '';
    const trimmed = src.trim();
    if (!trimmed) return '';
    if (
        trimmed.startsWith('http://') ||
        trimmed.startsWith('https://') ||
        trimmed.startsWith('/') ||
        trimmed.startsWith('data:')
    ) {
        return trimmed;
    }
    return `/storage/${trimmed.replace(/^public\//, '').replace(/^\/+/, '')}`;
}

function handleImgFallback(event) {
    const img = event?.target;
    if (!img || img.dataset.fallbackApplied === '1') return;
    img.dataset.fallbackApplied = '1';
    img.src = transparentBlank;
}

function productBelongsToCategory(product, cat) {
    const prodSlug = (product?.category_slug || '').toLowerCase().trim();
    const prodParentSlug = (product?.parent_category_slug || '').toLowerCase().trim();
    const catSlug = (cat?.slug || '').toLowerCase().trim();

    if (!catSlug || !prodSlug) return false;
    if (prodSlug === catSlug || prodParentSlug === catSlug) return true;

    return Array.isArray(cat.children) && cat.children.some((sub) => (sub?.slug || '').toLowerCase().trim() === prodSlug);
}

const allCategories = computed(() => {
    const map = new Map();

    for (const cat of props.categories) {
        const slug = (cat?.slug || '').trim();
        if (!slug) continue;
        map.set(slug, {
            id: cat.id ?? null,
            name: cat.name || slug,
            slug,
            total_count: cat.total_count ?? null,
            items: Array.isArray(cat.items) ? cat.items : (Array.isArray(cat.products_preview) ? cat.products_preview : null),
            children: Array.isArray(cat.children) ? cat.children : [],
        });
    }

    for (const prod of props.featuredProducts) {
        const slug = (prod?.parent_category_slug || prod?.category_slug || '').trim();
        const name = prod?.parent_category || prod?.category || '';
        if (!slug || map.has(slug)) continue;

        map.set(slug, {
            id: null,
            name: name || slug,
            slug,
            children: [],
        });
    }

    return Array.from(map.values());
});

function pickHeroProduct(products, usedProductIds) {
    return (
        products.find((p) => !usedProductIds.has(p.id) && normalizeImageSrc(p?.image || '').includes('/storage/')) ||
        products.find((p) => !usedProductIds.has(p.id) && normalizeImageSrc(p?.image || '')) ||
        products.find((p) => normalizeImageSrc(p?.image || '').includes('/storage/')) ||
        products.find((p) => normalizeImageSrc(p?.image || ''))
    );
}

const heroBanners = computed(() => {
    const prods = props.featuredProducts;
    if (!prods.length) return [];

    const usedProductIds = new Set();
    const seenSlideIds = new Set();
    let themeIdx = 0;
    const slides = [];

    for (const cat of allCategories.value) {
        const directProducts = prods.filter(
            (p) => (p?.category_slug || '').toLowerCase().trim() === cat.slug.toLowerCase(),
        );
        const categoryProducts = directProducts.length
            ? directProducts
            : prods.filter((p) => productBelongsToCategory(p, cat));

        if (categoryProducts.length && !seenSlideIds.has(cat.slug)) {
            const prod = pickHeroProduct(categoryProducts, usedProductIds);
            if (prod) {
                const rawSrc = normalizeImageSrc(prod.image || '');
                if (rawSrc) {
                    usedProductIds.add(prod.id);
                    seenSlideIds.add(cat.slug);
                    const preset = heroThemeBySlug[cat.slug];
                    const wrapper = preset?.wrapper ?? dynamicSlideThemes[themeIdx++ % dynamicSlideThemes.length];

                    slides.push({
                        id: `slide-${cat.slug}`,
                        title: preset?.title ? translate(preset.title) : cat.name,
                        subtitle: preset?.subtitle ? translate(preset.subtitle) : translate('Shop :name', { name: cat.name }),
                        badgeLabel: preset?.badge ? translate(preset.badge) : translate('Shop :name', { name: cat.name }),
                        href: `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}`,
                        rawSrc,
                        image: rawSrc,
                        style: {
                            wrapper,
                            subtext: 'text-white/90',
                            footerText: 'text-white',
                        },
                    });
                }
            }
        }

        for (const sub of cat.children || []) {
            const subSlug = (sub?.slug || '').trim();
            if (!subSlug || seenSlideIds.has(subSlug)) continue;

            const subProducts = prods.filter(
                (p) => !usedProductIds.has(p.id) && (p?.category_slug || '').toLowerCase().trim() === subSlug.toLowerCase(),
            );
            if (!subProducts.length) continue;

            const subProd = pickHeroProduct(subProducts, usedProductIds);
            if (!subProd) continue;

            const subRawSrc = normalizeImageSrc(subProd.image || '');
            if (!subRawSrc) continue;

            usedProductIds.add(subProd.id);
            seenSlideIds.add(subSlug);
            const subPreset = heroThemeBySlug[subSlug];
            const subWrapper = subPreset?.wrapper ?? dynamicSlideThemes[themeIdx++ % dynamicSlideThemes.length];

            slides.push({
                id: `slide-${subSlug}`,
                title: subPreset?.title ? translate(subPreset.title) : (sub.name || subSlug),
                subtitle: subPreset?.subtitle ? translate(subPreset.subtitle) : translate('Shop :name', { name: sub.name || subSlug }),
                badgeLabel: subPreset?.badge ? translate(subPreset.badge) : translate('Shop :name', { name: sub.name || subSlug }),
                href: `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}&subcategory=${encodeURIComponent(subSlug)}`,
                rawSrc: subRawSrc,
                image: subRawSrc,
                style: {
                    wrapper: subWrapper,
                    subtext: 'text-white/90',
                    footerText: 'text-white',
                },
            });
        }
    }

    return slides.sort((a, b) => {
        const aSlug = a.id.replace(/^slide-/, '');
        const bSlug = b.id.replace(/^slide-/, '');
        const aRank = flagshipHeroOrder.indexOf(aSlug);
        const bRank = flagshipHeroOrder.indexOf(bSlug);
        const normA = aRank === -1 ? Number.MAX_SAFE_INTEGER : aRank;
        const normB = bRank === -1 ? Number.MAX_SAFE_INTEGER : bRank;

        return normA - normB;
    });
});

function gridClassForCount(count) {
    if (count <= 1) return 'grid-cols-1';
    if (count === 2) return 'grid-cols-2';
    if (count === 3) return 'grid-cols-3';
    return 'grid-cols-4';
}

const visibleHeroCount = computed(() => {
    const count = heroBanners.value.length;
    if (viewportWidth.value >= 1024) return Math.min(4, count);
    if (viewportWidth.value >= 640) return Math.min(2, count);
    return Math.min(1, count);
});

const heroPages = computed(() => {
    const slides = heroBanners.value;
    const perPage = visibleHeroCount.value;
    if (!slides.length || perPage <= 0) return [];

    const totalPages = Math.ceil(slides.length / perPage);
    const pages = [];

    for (let pageIdx = 0; pageIdx < totalPages; pageIdx++) {
        const start = pageIdx * perPage;
        const pageSlides = slides.slice(start, start + perPage);
        const pageIds = new Set(pageSlides.map((slide) => slide.id));

        if (pageSlides.length < perPage && slides.length >= perPage) {
            for (const candidate of slides) {
                if (pageSlides.length >= perPage) break;
                if (pageIds.has(candidate.id)) continue;
                pageSlides.push(candidate);
                pageIds.add(candidate.id);
            }
        }

        pages.push({
            key: `hero-page-${pageIdx}`,
            slides: pageSlides,
            gridClass: gridClassForCount(perPage),
        });
    }

    return pages;
});

const maxHeroPage = computed(() => Math.max(0, heroPages.value.length - 1));

watch(maxHeroPage, (max) => {
    if (heroSlideIndex.value > max) {
        heroSlideIndex.value = max;
    }
});

function nextHero() {
    if (maxHeroPage.value <= 0) return;
    heroSlideIndex.value = heroSlideIndex.value >= maxHeroPage.value ? 0 : heroSlideIndex.value + 1;
}

function prevHero() {
    if (maxHeroPage.value <= 0) return;
    heroSlideIndex.value = heroSlideIndex.value <= 0 ? maxHeroPage.value : heroSlideIndex.value - 1;
}

function buildCardTiles(catSlug, matched) {
    return matched.slice(0, 4).map((prod) => {
        const rawSrc = normalizeImageSrc(prod?.image || '');

        return {
            key: `${catSlug}-${prod.id}`,
            label: prod.name,
            rawSrc,
            image: rawSrc,
            href: prod.href || `${props.shopUrl}?category=${encodeURIComponent(catSlug)}`,
        };
    });
}

function imageDedupeKey(src) {
    const normalized = normalizeImageSrc(src || '')
        .split('?')[0]
        .replace(/^https?:\/\/[^/]+/i, '')
        .replace(/^\/?(?:storage|public)\//i, '')
        .replace(/^\/+/, '')
        .toLowerCase();
    const parts = normalized.split('/');
    return parts[parts.length - 1] || normalized;
}

function pickUniqueCardProducts(candidates, limit = 4) {
    const picked = [];
    const seenIds = new Set();
    const seenImages = new Set();

    for (const prod of candidates) {
        if (!prod || seenIds.has(prod.id)) continue;
        const normalizedImg = normalizeImageSrc(prod?.image || '');
        if (!normalizedImg) continue;

        const imgBasename = imageDedupeKey(normalizedImg);
        if (imgBasename && seenImages.has(imgBasename)) continue;

        seenIds.add(prod.id);
        if (imgBasename) seenImages.add(imgBasename);
        picked.push(prod);

        if (picked.length === limit) break;
    }

    return picked;
}

const quadCards = computed(() => {
    const prods = props.discoveryProducts.length ? props.discoveryProducts : props.featuredProducts;
    const seenCardSlugs = new Set();
    const cards = [];

    for (const cat of allCategories.value) {
        if (!seenCardSlugs.has(cat.slug)) {
            const previewCandidates = Array.isArray(cat.items) && cat.items.length
                ? cat.items
                : null;

            const directMatches = previewCandidates ?? prods.filter(
                (p) => (p?.category_slug || '').toLowerCase().trim() === cat.slug.toLowerCase(),
            );
            const childMatches = !previewCandidates && directMatches.length < 4
                ? prods.filter(
                      (p) =>
                          (p?.category_slug || '').toLowerCase().trim() !== cat.slug.toLowerCase()
                          && productBelongsToCategory(p, cat),
                  )
                : [];

            const matched = pickUniqueCardProducts([...directMatches, ...childMatches], 4);
            if (matched.length) {
                seenCardSlugs.add(cat.slug);

                cards.push({
                    slug: cat.slug,
                    title: cat.name,
                    totalCount: cat.total_count ?? matched.length,
                    href: `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}`,
                    tiles: buildCardTiles(cat.slug, matched),
                });
            }
        }

        for (const sub of cat.children || []) {
            const subSlug = (sub?.slug || '').trim();
            if (!subSlug || seenCardSlugs.has(subSlug)) continue;

            const subPreviewCandidates = Array.isArray(sub.items) && sub.items.length
                ? sub.items
                : (Array.isArray(sub.products_preview) && sub.products_preview.length ? sub.products_preview : null);

            const subMatches = subPreviewCandidates ?? prods.filter(
                (p) => (p?.category_slug || '').toLowerCase().trim() === subSlug.toLowerCase(),
            );
            const matchedSub = pickUniqueCardProducts(subMatches, 4);
            if (!matchedSub.length) continue;

            seenCardSlugs.add(subSlug);

            const subName = sub.name || subSlug;
            cards.push({
                slug: subSlug,
                title: subName,
                totalCount: sub.total_count ?? matchedSub.length,
                href: `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}&subcategory=${encodeURIComponent(subSlug)}`,
                tiles: buildCardTiles(subSlug, matchedSub),
            });
        }
    }

    return cards;
});
</script>

<template>
    <Head :title="labels.pageTitle || 'HabeshaCart'" />

    <div class="min-h-screen bg-[#E3E6E6] pb-14 dark:bg-slate-900">
        <!-- 1. Amazon-style Full-Bleed Tall Promo Banners -->
        <section v-if="heroPages.length" class="relative mx-auto max-w-[1500px] overflow-hidden" aria-label="Featured highlights">
            <div
                class="flex transition-transform duration-500 ease-in-out will-change-transform"
                :style="{ transform: `translate3d(${isRtl ? '' : '-'}${heroSlideIndex * 100}%, 0, 0)` }"
            >
                <div
                    v-for="page in heroPages"
                    :key="page.key"
                    class="grid w-full shrink-0"
                    :class="page.gridClass"
                >
                    <Link
                        v-for="banner in page.slides"
                        :key="`${page.key}-${banner.id}`"
                        :href="banner.href"
                        class="group relative flex min-w-0 flex-col justify-between overflow-hidden p-5 pb-12 transition sm:p-6 sm:pb-14"
                        :class="banner.style.wrapper"
                    >
                        <div class="relative z-10 min-w-0">
                            <h1 class="text-2xl font-black leading-[1.08] tracking-tight drop-shadow-sm sm:text-[2rem] lg:text-[2.15rem]">
                                {{ banner.title }}
                            </h1>
                            <p class="mt-1.5 text-sm font-medium drop-shadow-xs" :class="banner.style.subtext">
                                {{ banner.subtitle }}
                            </p>
                        </div>

                        <div class="relative z-10 my-4 flex h-44 w-full items-center justify-center overflow-hidden sm:h-52">
                            <img
                                :src="banner.image"
                                :alt="banner.title"
                                decoding="async"
                                class="h-full w-full object-contain p-2 drop-shadow-[0_18px_28px_rgba(0,0,0,0.28)] transition duration-300 group-hover:scale-105"
                                @error="handleImgFallback"
                            >
                        </div>

                        <div
                            class="relative z-10 flex min-w-0 items-center justify-between gap-2 border-t border-white/25 pt-3 text-xs font-extrabold transition-colors group-hover:text-amber-300"
                            :class="banner.style.footerText"
                        >
                            <span class="truncate">{{ banner.badgeLabel }}</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                            </svg>
                        </div>
                    </Link>
                </div>
            </div>

            <button
                v-if="maxHeroPage > 0"
                type="button"
                :aria-label="$t('Previous slide')"
                class="absolute start-1.5 top-1/2 z-30 flex h-16 w-10 -translate-y-1/2 items-center justify-center rounded-xs border border-slate-300/90 bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus:outline-2 focus:outline-[#007185]"
                @click.stop.prevent="prevHero"
            >
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                </svg>
            </button>

            <button
                v-if="maxHeroPage > 0"
                type="button"
                :aria-label="$t('Next slide')"
                class="absolute end-1.5 top-1/2 z-30 flex h-16 w-10 -translate-y-1/2 items-center justify-center rounded-xs border border-slate-300/90 bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus:outline-2 focus:outline-[#007185]"
                @click.stop.prevent="nextHero"
            >
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                </svg>
            </button>
        </section>

        <!-- 2. Overlapping 2x2 Category Cards (Amazon style) -->
        <main class="relative z-10 mx-auto max-w-[1500px] px-4 sm:px-6" :class="heroBanners.length ? '-mt-6' : 'pt-8'">
            <div v-if="quadCards.length" class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <section
                    v-for="card in quadCards"
                    :key="card.slug"
                    class="flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div class="flex flex-1 flex-col">
                        <Link
                            :href="card.href"
                            :aria-label="card.title"
                            class="group mb-3 flex items-start justify-between gap-2 rounded-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        >
                            <h2 class="text-lg font-extrabold leading-snug text-slate-950 transition-colors group-hover:text-teal-800 sm:text-xl dark:text-white dark:group-hover:text-teal-300">
                                {{ card.title }}
                            </h2>
                            <span class="mt-1 shrink-0 text-slate-600 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-teal-800 dark:text-slate-400 dark:group-hover:text-teal-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                                </svg>
                            </span>
                        </Link>

                        <div class="flex flex-1 items-center">
                            <div
                                v-if="card.tiles.length === 1"
                                class="flex w-full items-center justify-center py-2"
                            >
                                <Link
                                    :href="card.tiles[0].href"
                                    class="group block w-full max-w-[200px] min-w-0"
                                >
                                    <div class="flex max-h-44 w-full items-center justify-center overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50 p-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-slate-700 dark:bg-slate-800/80">
                                        <img
                                            :src="card.tiles[0].image"
                                            :alt="card.tiles[0].label || card.title"
                                            loading="lazy"
                                            decoding="async"
                                            class="max-h-40 w-full rounded-lg object-contain mix-blend-multiply transition duration-200 group-hover:scale-105 dark:mix-blend-normal"
                                            @error="handleImgFallback"
                                        >
                                    </div>
                                    <p
                                        v-if="card.tiles[0].label"
                                        class="mt-1.5 truncate text-left text-xs font-medium text-slate-800 group-hover:text-[#C45500] dark:text-slate-200"
                                    >
                                        {{ card.tiles[0].label }}
                                    </p>
                                </Link>
                            </div>

                            <div
                                v-else
                                class="grid w-full grid-cols-2 gap-2.5"
                            >
                                <Link
                                    v-for="(tile, tIdx) in card.tiles"
                                    :key="tile.key"
                                    :href="tile.href"
                                    class="group block min-w-0"
                                >
                                    <div
                                        class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl border border-slate-200/80 p-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-slate-700"
                                        :class="tileAccentBg[tIdx % tileAccentBg.length]"
                                    >
                                        <img
                                            v-if="tile.rawSrc"
                                            :src="tile.image"
                                            :alt="tile.label || card.title"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full rounded-lg object-contain mix-blend-multiply transition duration-200 group-hover:scale-105 dark:mix-blend-normal"
                                            @error="handleImgFallback"
                                        >
                                        <div
                                            v-else
                                            class="flex h-full w-full items-center justify-center px-2 text-center text-[11px] font-semibold text-slate-500 dark:text-slate-300"
                                        >
                                            {{ tile.label || $t('Browse') }}
                                        </div>
                                    </div>
                                    <p
                                        v-if="tile.label"
                                        class="mt-1.5 truncate text-left text-xs font-medium text-slate-800 group-hover:text-[#C45500] dark:text-slate-200"
                                    >
                                        {{ tile.label }}
                                    </p>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <Link
                        :href="card.href"
                        class="mt-4 inline-block w-fit text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline dark:text-teal-400"
                    >
                        {{ labels.shopNow || $t('Shop now') }}
                    </Link>
                </section>
            </div>

            <!-- Empty Search Results State -->
            <section
                v-else
                class="mx-auto mt-6 max-w-2xl rounded-md border border-slate-200 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $t('No products found') }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    {{ $t('Try another keyword or clear your search filter.') }}
                </p>
                <Link
                    :href="shopUrl"
                    class="mt-4 inline-flex rounded-full bg-[#FFD814] px-5 py-2 text-xs font-bold text-slate-950 hover:bg-[#F7CA00]"
                >
                    {{ $t('View all products') }}
                </Link>
            </section>
        </main>
    </div>
</template>