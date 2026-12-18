<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps({
    featuredProducts: {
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

const transparentBlank =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='180' viewBox='0 0 240 180'%3E%3C/svg%3E";

const baseHeroSlides = [
    {
        id: 'slide-electronics',
        title: 'Tech must-haves',
        subtitle: 'Shop electronics',
        badge: 'Shop tech',
        categorySlug: 'electronics',
        wrapper: 'bg-gradient-to-b from-[#5B7FA6] via-[#7A9CC0] to-[#AFC6DE] text-white',
        subtext: 'text-white/90',
        footer: 'text-white',
    },
    {
        id: 'slide-fashion',
        title: 'Step into style',
        subtitle: 'Shop fashion & shoes',
        badge: 'Shop fashion',
        categorySlug: 'fashion',
        wrapper: 'bg-gradient-to-b from-[#E024B0] via-[#EE5CC7] to-[#F7A8E3] text-white',
        subtext: 'text-white/95',
        footer: 'text-white',
    },
    {
        id: 'slide-kitchen',
        title: 'Kitchen needs',
        subtitle: 'Shop home & kitchen',
        badge: 'Shop kitchen',
        categorySlug: 'home-kitchen',
        wrapper: 'bg-gradient-to-b from-[#5643B5] via-[#7361CC] to-[#ABA0E8] text-white',
        subtext: 'text-white/90',
        footer: 'text-white',
    },
    {
        id: 'slide-deals',
        title: 'Up to 35% off deals',
        subtitle: 'Shop top picks',
        badge: 'See deals',
        categorySlug: 'deals',
        wrapper: 'bg-gradient-to-b from-[#7858FF] via-[#9980FF] to-[#C8B9FF] text-white',
        subtext: 'text-white/90',
        footer: 'text-white',
    },
    {
        id: 'slide-beauty',
        title: 'Shop all beauty & care',
        subtitle: 'Upgrade your routine',
        badge: 'Explore beauty',
        categorySlug: 'beauty-personal-care',
        wrapper: 'bg-gradient-to-b from-[#0D736B] via-[#13A397] to-[#6ED4CA] text-white',
        subtext: 'text-white/95',
        footer: 'text-white',
    },
    {
        id: 'slide-all',
        title: 'All marketplace picks',
        subtitle: 'Browse every item',
        badge: 'See all',
        categorySlug: '',
        wrapper: 'bg-gradient-to-b from-[#1E293B] via-[#334155] to-[#64748B] text-white',
        subtext: 'text-white/90',
        footer: 'text-white',
    },
];

const dynamicSlideThemes = [
    'bg-gradient-to-b from-[#0369A1] via-[#0284C7] to-[#38BDF8] text-white',
    'bg-gradient-to-b from-[#B45309] via-[#D97706] to-[#FBBF24] text-white',
    'bg-gradient-to-b from-[#4338CA] via-[#4F46E5] to-[#818CF8] text-white',
    'bg-gradient-to-b from-[#047857] via-[#059669] to-[#34D399] text-white',
];

const tileAccentBg = [
    'bg-[#F3F4F6]',
    'bg-[#FEF3C7]',
    'bg-[#E0F2FE]',
    'bg-[#FCE7F3]',
];

function slugify(text) {
    return String(text || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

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

function productCategoryKey(product) {
    const rawSlug = (product?.category_slug || '').toLowerCase().trim();
    const rawCat = (product?.category || '').toLowerCase().trim();
    const name = (product?.name || '').toLowerCase().trim();

    if (rawSlug) return rawSlug;
    if (rawCat) return slugify(rawCat);
    if (name.includes('mobile') || name.includes('phone')) return 'deals';
    if (name.includes('pc') || name.includes('computer') || name.includes('laptop')) return 'electronics';
    if (name.includes('shoe') || name.includes('shoese') || name.includes('jaket') || name.includes('jacket')) {
        return 'fashion';
    }
    if (name.includes('blanket') || name.includes('kitchen')) return 'home-kitchen';
    if (name.includes('drug') || name.includes('medicine')) return 'health-household';
    if (name.includes('book')) return 'books-stationery';
    return 'general';
}

function matchesSlide(product, categorySlug) {
    if (!categorySlug) return true;
    const key = productCategoryKey(product);
    const name = (product?.name || '').toLowerCase();

    if (categorySlug === 'deals') {
        return key === 'deals' || key === 'mobile-accessories' || name.includes('mobile') || name.includes('phone');
    }
    if (categorySlug === 'electronics') {
        return key === 'electronics' || key === 'computers-laptops' || key === 'computers' || name.includes('pc');
    }
    if (categorySlug === 'fashion') {
        return (
            key === 'fashion' ||
            key.includes('fashion') ||
            name.includes('shoe') ||
            name.includes('shoese') ||
            name.includes('jaket') ||
            name.includes('jacket')
        );
    }
    if (categorySlug === 'home-kitchen') {
        return key === 'home-kitchen' || key.includes('kitchen') || name.includes('blanket');
    }
    if (categorySlug === 'beauty-personal-care') {
        return (
            key === 'beauty-personal-care' ||
            key.includes('beauty') ||
            key.includes('health') ||
            name.includes('drug') ||
            name.includes('medicine')
        );
    }
    return key === categorySlug;
}

const allCategories = computed(() => {
    const map = new Map();

    const defaults = [
        { name: 'Electronics', slug: 'electronics', children: [] },
        { name: 'Fashion', slug: 'fashion', children: [] },
        { name: 'Home & Kitchen', slug: 'home-kitchen', children: [] },
        { name: 'Computers', slug: 'computers', children: [] },
    ];

    const sourceCats = props.categories.length ? props.categories : defaults;
    for (const cat of sourceCats) {
        const slug = cat.slug || slugify(cat.name);
        if (!slug) continue;
        map.set(slug, {
            name: cat.name || slug,
            slug,
            children: Array.isArray(cat.children) ? cat.children : [],
        });
    }

    for (const prod of props.featuredProducts) {
        const slug = productCategoryKey(prod);
        if (!map.has(slug)) {
            const label = prod.category || slug.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
            map.set(slug, {
                name: label,
                slug,
                children: [],
            });
        }
    }

    return Array.from(map.values());
});

const heroBanners = computed(() => {
    const prods = props.featuredProducts;
    if (!prods.length) return [];

    const usedIds = new Set();
    const slides = [...baseHeroSlides];
    const knownSlugs = new Set(slides.map((s) => s.categorySlug).filter(Boolean));

    let extraIdx = 0;
    for (const cat of allCategories.value) {
        if (!knownSlugs.has(cat.slug)) {
            const theme = dynamicSlideThemes[extraIdx % dynamicSlideThemes.length];
            extraIdx += 1;
            slides.push({
                id: `slide-${cat.slug}`,
                title: cat.name,
                subtitle: `Shop ${cat.name.toLowerCase()}`,
                badge: `Shop ${cat.name}`,
                categorySlug: cat.slug,
                wrapper: theme,
                subtext: 'text-white/90',
                footer: 'text-white',
            });
            knownSlugs.add(cat.slug);
        }
    }

    return slides
        .map((slide) => {
            const matched = prods.find((p) => !usedIds.has(p.id) && matchesSlide(p, slide.categorySlug));
            const fallbackProd =
                slide.categorySlug === ''
                    ? prods.find((p) => !usedIds.has(p.id)) || prods[0]
                    : null;
            const prod = matched ?? fallbackProd;

            if (!prod) return null;
            usedIds.add(prod.id);

            const rawSrc = normalizeImageSrc(prod?.image || '');
            if (!rawSrc) return null;

            const href = slide.categorySlug
                ? `${props.shopUrl}?category=${encodeURIComponent(slide.categorySlug)}`
                : props.shopUrl;

            return {
                id: slide.id,
                title: slide.title,
                subtitle: slide.subtitle,
                badgeLabel: slide.badge,
                href,
                rawSrc,
                image: rawSrc,
                style: {
                    wrapper: slide.wrapper,
                    subtext: slide.subtext,
                    footerText: slide.footer,
                },
            };
        })
        .filter(Boolean);
});

const visibleHeroBanners = computed(() => {
    const all = heroBanners.value;
    if (all.length <= 4) return all;
    return Array.from({ length: 4 }, (_, idx) => all[(heroSlideIndex.value + idx) % all.length]);
});

function nextHero() {
    if (!heroBanners.value.length) return;
    heroSlideIndex.value = (heroSlideIndex.value + 1) % heroBanners.value.length;
}

function prevHero() {
    if (!heroBanners.value.length) return;
    heroSlideIndex.value = (heroSlideIndex.value - 1 + heroBanners.value.length) % heroBanners.value.length;
}

const quadCards = computed(() => {
    const cats = allCategories.value;
    const prods = props.featuredProducts;
    const assignedProductIds = new Set();

    return cats
        .map((cat, cIdx) => {
            const matched = [];

            for (const p of prods) {
                if (assignedProductIds.has(p.id)) continue;
                const isExactCat =
                    (p.category && p.category.toLowerCase() === cat.name.toLowerCase()) ||
                    productCategoryKey(p) === cat.slug;

                if (isExactCat) {
                    matched.push(p);
                    assignedProductIds.add(p.id);
                    if (matched.length === 4) break;
                }
            }

            if (!matched.length) return null;

            const tiles = Array.from({ length: 4 }, (_, tIdx) => {
                const subCat = cat.children?.[tIdx];
                const prod = matched[tIdx] ?? null;
                const rawSrc = normalizeImageSrc(prod?.image || '');

                return {
                    key: `${cat.slug}-${tIdx}`,
                    label: prod?.name || subCat?.name || '',
                    rawSrc,
                    image: rawSrc || transparentBlank,
                    href: subCat?.slug
                        ? `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}&subcategory=${encodeURIComponent(subCat.slug)}`
                        : (prod?.href || `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}`),
                    accentClass: tileAccentBg[(cIdx + tIdx) % tileAccentBg.length],
                };
            });

            return {
                slug: cat.slug,
                title: cat.name,
                href: `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}`,
                tiles,
            };
        })
        .filter(Boolean);
});
</script>

<template>
    <Head :title="labels.pageTitle || 'HabeshaCart'" />

    <div class="min-h-screen bg-[#E3E6E6] pb-14">
        <!-- 1. Amazon-style Full-Bleed Tall Promo Banners -->
        <section v-if="visibleHeroBanners.length" class="relative mx-auto max-w-[1500px]" aria-label="Featured highlights">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="banner in visibleHeroBanners"
                    :key="banner.id"
                    :href="banner.href"
                    class="group relative flex min-h-[26rem] flex-col justify-between overflow-hidden p-6 pb-14 transition sm:min-h-[32rem]"
                    :class="banner.style.wrapper"
                >
                    <div class="relative z-10">
                        <h1 class="text-3xl font-black leading-[1.04] tracking-tight drop-shadow-sm sm:text-[2.25rem]">
                            {{ banner.title }}
                        </h1>
                        <p class="mt-1.5 text-sm font-medium drop-shadow-xs" :class="banner.style.subtext">
                            {{ banner.subtitle }}
                        </p>
                    </div>

                    <div class="relative z-10 my-5 flex flex-1 items-center justify-center">
                        <img
                            :src="banner.image"
                            :alt="banner.title"
                            class="max-h-64 w-full object-contain drop-shadow-[0_18px_28px_rgba(0,0,0,0.28)] transition duration-300 group-hover:scale-105 sm:max-h-72"
                            @error="handleImgFallback"
                        >
                    </div>

                    <div
                        class="relative z-10 flex items-center justify-between border-t border-white/25 pt-3 text-xs font-extrabold"
                        :class="banner.style.footerText"
                    >
                        <span>{{ banner.badgeLabel }}</span>
                        <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                        </svg>
                    </div>
                </Link>
            </div>

            <button
                v-if="heroBanners.length > 1"
                type="button"
                aria-label="Previous"
                class="absolute start-1.5 top-1/2 z-30 flex h-16 w-10 -translate-y-1/2 items-center justify-center rounded-xs border border-slate-300/90 bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus:outline-2 focus:outline-[#007185]"
                @click="prevHero"
            >
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                </svg>
            </button>

            <button
                v-if="heroBanners.length > 1"
                type="button"
                aria-label="Next"
                class="absolute end-1.5 top-1/2 z-30 flex h-16 w-10 -translate-y-1/2 items-center justify-center rounded-xs border border-slate-300/90 bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus:outline-2 focus:outline-[#007185]"
                @click="nextHero"
            >
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                </svg>
            </button>
        </section>

        <!-- 2. Overlapping 2x2 Category Cards (Amazon style) -->
        <main class="relative z-10 mx-auto max-w-[1500px] px-4 sm:px-6" :class="visibleHeroBanners.length ? '-mt-9' : 'pt-8'">
            <div v-if="quadCards.length" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <section
                    v-for="card in quadCards"
                    :key="card.slug"
                    class="flex flex-col justify-between rounded-xs border border-slate-200/90 bg-white p-5 shadow-2xs"
                >
                    <div>
                        <div class="mb-3 flex items-start justify-between gap-2">
                            <h2 class="text-xl font-extrabold leading-snug text-slate-950">
                                {{ card.title }}
                            </h2>
                            <Link
                                :href="card.href"
                                class="mt-1 text-slate-600 hover:text-slate-950"
                                :aria-label="card.title"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                                </svg>
                            </Link>
                        </div>

                        <div class="grid grid-cols-2 gap-x-3 gap-y-3.5">
                            <Link
                                v-for="tile in card.tiles"
                                :key="tile.key"
                                :href="tile.href"
                                class="group block"
                            >
                                <div
                                    class="relative aspect-[4/3] w-full overflow-hidden rounded-xs"
                                    :class="tile.accentClass"
                                >
                                    <img
                                        v-if="tile.rawSrc"
                                        :src="tile.image"
                                        :alt="tile.label || card.title"
                                        class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                        @error="handleImgFallback"
                                    >
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center px-2 text-center text-[11px] font-semibold text-slate-500"
                                    >
                                        {{ tile.label || 'Browse' }}
                                    </div>
                                </div>
                                <p
                                    v-if="tile.label"
                                    class="mt-1.5 truncate text-xs font-medium text-slate-800 group-hover:text-[#C45500]"
                                >
                                    {{ tile.label }}
                                </p>
                            </Link>
                        </div>
                    </div>

                    <Link
                        :href="card.href"
                        class="mt-4 inline-block text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline"
                    >
                        {{ labels.shopNow || 'Shop now' }}
                    </Link>
                </section>
            </div>

            <!-- Empty Search Results State -->
            <section
                v-else
                class="mx-auto mt-6 max-w-2xl rounded-md border border-slate-200 bg-white p-8 text-center shadow-sm"
            >
                <h2 class="text-lg font-extrabold text-slate-900">No products found</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Try another keyword or clear your search filter.
                </p>
                <Link
                    :href="shopUrl"
                    class="mt-4 inline-flex rounded-full bg-[#FFD814] px-5 py-2 text-xs font-bold text-slate-950 hover:bg-[#F7CA00]"
                >
                    View all products
                </Link>
            </section>
        </main>
    </div>
</template>