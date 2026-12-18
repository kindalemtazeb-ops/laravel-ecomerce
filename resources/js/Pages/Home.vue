<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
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

const page = usePage();
const heroSlideIndex = ref(0);
const addingProductId = ref(null);
const brokenUrls = ref(new Set());

const heroCardStyles = [
    {
        wrapper: 'bg-gradient-to-b from-[#6C88A6] via-[#89A5C2] to-[#D4E0EC] text-white',
        subtext: 'text-white/90',
        footerText: 'text-slate-900',
    },
    {
        wrapper: 'bg-gradient-to-b from-[#3B2E8C] via-[#5A47B8] to-[#9888EC] text-white',
        subtext: 'text-white/90',
        footerText: 'text-slate-950',
    },
    {
        wrapper: 'bg-gradient-to-b from-[#ECE9FF] via-[#D8D1FF] to-[#9C89FA] text-slate-950',
        subtext: 'text-slate-700',
        footerText: 'text-slate-950',
    },
    {
        wrapper: 'bg-gradient-to-b from-[#F538C8] via-[#FA6BE0] to-[#FCDCF5] text-white',
        subtext: 'text-white/95',
        footerText: 'text-slate-950',
    },
];

const tileAccentBg = [
    'bg-[#FFE8F0]',
    'bg-[#E4F7EA]',
    'bg-[#E8F1FF]',
    'bg-[#F3E8FF]',
];

const transparentBlank =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='180' viewBox='0 0 240 180'%3E%3C/svg%3E";

function ownImageSrc(src) {
    if (
        typeof src === 'string' &&
        src.trim() !== '' &&
        !brokenUrls.value.has(src)
    ) {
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

const heroBanners = computed(() => {
    const cats = props.categories;
    const prods = props.featuredProducts;
    const count = Math.max(4, cats.length);
    const list = [];

    for (let i = 0; i < count; i++) {
        const cat = cats[i % Math.max(1, cats.length)];
        const prod = i < prods.length ? prods[i] : null;
        const style = heroCardStyles[i % heroCardStyles.length];
        const title = cat?.name || ['Tech must-haves', 'Kitchen needs', 'Top deals', 'Beauty & care'][i % 4];
        const rawSrc = prod?.image || '';

        list.push({
            id: cat?.slug ? `${cat.slug}-${i}` : `hero-${i}`,
            title,
            subtitle: cat?.name
                ? `${props.labels.shopCategory || 'Shop'} ${cat.name.toLowerCase()}`
                : ['Shop electronics', 'Shop by category', 'Shop top deals', 'Upgrade your routine'][i % 4],
            badgeLabel: cat?.name || 'Explore',
            href: cat?.slug
                ? `${props.shopUrl}?category=${encodeURIComponent(cat.slug)}`
                : props.shopUrl,
            rawSrc,
            image: ownImageSrc(rawSrc),
            style,
        });
    }

    return list;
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
    const cats = props.categories.length ? props.categories : [
        { name: 'Electronics', slug: 'electronics', children: [] },
        { name: 'Fashion', slug: 'fashion', children: [] },
        { name: 'Home & Kitchen', slug: 'home-kitchen', children: [] },
        { name: 'Computers', slug: 'computers', children: [] },
    ];
    const prods = props.featuredProducts;

    return cats.map((cat, cIdx) => {
        const matched = prods.filter(
            (p) => p.category_slug === cat.slug || p.category === cat.name
        );

        const tiles = Array.from({ length: 4 }, (_, tIdx) => {
            const subCat = cat.children?.[tIdx];
            const prod = matched[tIdx] || null;
            const label = subCat?.name || prod?.name || '';
            const rawSrc = prod?.image || '';

            return {
                key: `${cat.slug}-${tIdx}`,
                label,
                rawSrc,
                image: ownImageSrc(rawSrc),
                href: subCat?.slug && cat.children?.length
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
    });
});

function splitPrice(price) {
    const num = Number(price) || 0;
    const [whole, fraction] = num.toFixed(2).split('.');
    return {
        whole: Number(whole).toLocaleString('en-US'),
        fraction,
    };
}

function addToCart(product) {
    if (!product?.addToCartUrl || addingProductId.value !== null) return;
    addingProductId.value = product.id;
    router.post(product.addToCartUrl, { quantity: 1 }, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            addingProductId.value = null;
        },
    });
}
</script>

<template>
    <Head :title="labels.pageTitle || 'HabeshaCart'" />

    <div class="min-h-screen bg-[#E3E6E6] pb-12">
        <!-- 1. Top 4-Column Tall Promo Banners + Arrow -->
        <section class="relative mx-auto max-w-[1500px]" aria-label="Featured highlights">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="banner in visibleHeroBanners"
                    :key="banner.id"
                    :href="banner.href"
                    class="group relative flex min-h-[24rem] flex-col justify-between overflow-hidden p-6 pb-12 transition sm:min-h-[29rem]"
                    :class="banner.style.wrapper"
                >
                    <div class="z-10">
                        <h1 class="text-3xl font-black leading-[1.08] tracking-tight sm:text-[2.1rem]">
                            {{ banner.title }}
                        </h1>
                        <p class="mt-1.5 text-sm font-medium" :class="banner.style.subtext">
                            {{ banner.subtitle }}
                        </p>
                    </div>

                    <div class="z-10 my-4 flex flex-1 items-center justify-center">
                        <img
                            :src="banner.image"
                            :alt="banner.title"
                            class="max-h-44 w-auto object-contain drop-shadow-xl transition duration-300 group-hover:scale-105 sm:max-h-48"
                            @error="handleBrokenImg($event, banner.rawSrc)"
                        >
                    </div>

                    <div
                        class="z-10 flex items-center justify-between border-t border-black/10 pt-2.5 text-xs font-extrabold"
                        :class="banner.style.footerText"
                    >
                        <span>{{ banner.badgeLabel }}</span>
                        <span class="text-base leading-none transition group-hover:translate-x-1">&rsaquo;</span>
                    </div>
                </Link>
            </div>

            <button
                type="button"
                aria-label="Previous"
                class="absolute start-2 top-1/2 z-20 flex h-12 w-9 -translate-y-1/2 items-center justify-center rounded-md border border-slate-300 bg-white/90 text-xl font-bold text-slate-900 shadow-md hover:bg-white"
                @click="prevHero"
            >
                &lsaquo;
            </button>

            <button
                type="button"
                aria-label="Next"
                class="absolute end-2 top-1/2 z-20 flex h-12 w-9 -translate-y-1/2 items-center justify-center rounded-md border border-slate-300 bg-white/90 text-xl font-bold text-slate-900 shadow-md hover:bg-white"
                @click="nextHero"
            >
                &rsaquo;
            </button>
        </section>

        <!-- 2. Overlapping 2x2 Sub-Item Cards (Amazon style) -->
        <main class="relative z-10 mx-auto -mt-7 max-w-[1500px] px-4 sm:px-6">
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <section
                    v-for="card in quadCards.slice(0, 4)"
                    :key="card.slug"
                    class="flex flex-col justify-between bg-white p-5 shadow-xs"
                >
                    <div>
                        <div class="mb-3 flex items-start justify-between gap-2">
                            <h2 class="text-xl font-extrabold leading-snug text-slate-950">
                                {{ card.title }}
                            </h2>
                            <Link
                                :href="card.href"
                                class="text-lg font-bold text-slate-500 hover:text-slate-900"
                                :aria-label="card.title"
                            >
                                &rsaquo;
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
                                    class="aspect-[4/3] overflow-hidden rounded-xs p-2.5"
                                    :class="tile.accentClass"
                                >
                                    <img
                                        :src="tile.image"
                                        :alt="tile.label"
                                        class="h-full w-full object-contain transition duration-200 group-hover:scale-105"
                                        @error="handleBrokenImg($event, tile.rawSrc)"
                                    >
                                </div>
                                <p class="mt-1 truncate text-xs font-medium text-slate-800 group-hover:text-[#C45500]">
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

            <!-- 3. Amazon-style Product Results Grid (Balanced Image Size & Compact Price) -->
            <section v-if="featuredProducts.length" class="mt-6 bg-white p-5 shadow-xs" aria-label="Results">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-950">
                            {{ labels.results || 'Results' }}
                        </h2>
                        <p class="text-xs text-slate-600">
                            {{ labels.featuredSubtitle || 'Check each product page for details, stock, and availability.' }}
                        </p>
                    </div>
                    <Link :href="shopUrl" class="text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline">
                        {{ labels.seeAll || 'See all products' }} &rsaquo;
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                    <article
                        v-for="(product, idx) in featuredProducts"
                        :key="product.id"
                        class="flex flex-col justify-between rounded-md border border-slate-200 bg-white transition hover:shadow-md"
                    >
                        <div>
                            <Link
                                :href="product.href"
                                class="relative flex h-44 w-full items-center justify-center bg-[#F7F7F7] p-3"
                            >
                                <span
                                    v-if="idx === 0"
                                    class="absolute start-2 top-2 rounded-xs bg-[#232F3E] px-2 py-0.5 text-[10px] font-bold text-white"
                                >
                                    {{ labels.overallPick || 'Overall Pick' }}
                                </span>
                                <span
                                    v-else-if="idx === 1"
                                    class="absolute start-2 top-2 rounded-xs bg-[#C45500] px-2 py-0.5 text-[10px] font-bold text-white"
                                >
                                    {{ labels.bestSeller || 'Best Seller' }}
                                </span>

                                <img
                                    :src="ownImageSrc(product.image)"
                                    :alt="product.name"
                                    loading="lazy"
                                    class="max-h-full max-w-full object-contain transition duration-300 hover:scale-105"
                                    @error="handleBrokenImg($event, product.image)"
                                >
                            </Link>

                            <div class="p-3.5 pb-2">
                                <Link
                                    :href="product.href"
                                    class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900 hover:text-[#C45500]"
                                >
                                    {{ product.name }}
                                </Link>

                                <div class="mt-1 flex items-center gap-1 text-xs">
                                    <span class="font-bold text-slate-800">4.6</span>
                                    <span class="tracking-tighter text-[#FFA41C]" aria-hidden="true">★★★★★</span>
                                    <span class="text-[11px] text-[#007185]">(120)</span>
                                </div>

                                <div class="mt-2 flex items-baseline text-slate-950">
                                    <span class="text-[11px] font-bold text-slate-700">ETB</span>
                                    <span class="ms-1 text-lg font-black leading-none tracking-tight">
                                        {{ splitPrice(product.price).whole }}
                                    </span>
                                    <span class="text-[11px] font-bold text-slate-700">
                                        .{{ splitPrice(product.price).fraction }}
                                    </span>
                                </div>

                                <p
                                    class="mt-1 text-xs font-semibold"
                                    :class="product.stock > 0 ? 'text-[#007600]' : 'text-[#B12704]'"
                                >
                                    {{ product.stock > 0 ? (labels.inStock || 'In stock') : (labels.outOfStock || 'Out of stock') }}
                                </p>
                            </div>
                        </div>

                        <div class="px-3.5 pb-3.5 pt-1">
                            <button
                                v-if="product.addToCartUrl"
                                type="button"
                                class="w-full rounded-full bg-[#FFD814] px-3 py-1.5 text-xs font-bold text-slate-950 shadow-2xs transition hover:bg-[#F7CA00] disabled:bg-slate-200 disabled:text-slate-500"
                                :disabled="addingProductId === product.id || product.stock < 1"
                                @click="addToCart(product)"
                            >
                                {{ labels.addToCart || 'Add to cart' }}
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </main>
    </div>
</template>
