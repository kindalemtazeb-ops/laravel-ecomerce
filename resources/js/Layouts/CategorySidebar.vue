<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },
    storefront: {
        type: Object,
        required: true,
    },
    user: {
        type: Object,
        default: null,
    },
    locale: {
        type: String,
        default: 'en',
    },
});

const emit = defineEmits(['close']);
const activeCategory = ref(null);
const showAllDepartments = ref(false);
const closeButton = ref(null);
const labels = computed(() => props.storefront.labels);
const links = computed(() => props.storefront.links);
const categories = computed(() => props.storefront.categoryTree);
const featuredSlugs = ['electronics', 'phones-tablets', 'home-kitchen', 'fashion', 'vehicles'];
const ethiopianMarketSlugs = ['grocery-ethiopian-spices', 'food-agriculture-farming', 'services', 'repair-construction'];
const featuredCategories = computed(() =>
    categories.value.filter((cat) => featuredSlugs.includes(cat.slug))
);
const ethiopianMarketCategories = computed(() =>
    categories.value.filter((cat) => ethiopianMarketSlugs.includes(cat.slug))
);
const departmentCategories = computed(() =>
    categories.value.filter((cat) => !featuredSlugs.includes(cat.slug) && !ethiopianMarketSlugs.includes(cat.slug))
);
const visibleDepartments = computed(() =>
    showAllDepartments.value ? departmentCategories.value : departmentCategories.value.slice(0, 6)
);
const locales = computed(() => props.storefront.locales);
const languageUrls = computed(() => props.storefront.languageUrls);
const isRtl = computed(() => props.locale === 'ar');
let previousBodyOverflow = '';

watch(() => props.open, async (isOpen) => {
    if (typeof document === 'undefined') {
        return;
    }

    if (isOpen) {
        activeCategory.value = null;
        showAllDepartments.value = false;
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        await nextTick();
        closeButton.value?.focus();

        return;
    }

    document.body.style.overflow = previousBodyOverflow;
    document.body.classList.remove('overflow-hidden');
});

function handleExternalClose() {
    if (props.open) {
        closeDrawer();
    }
    if (typeof document !== 'undefined') {
        document.body.style.overflow = previousBodyOverflow;
        document.body.classList.remove('overflow-hidden');
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('habesha:close-drawer', handleExternalClose);
        window.addEventListener('habesha:pjax-blade', handleExternalClose);
        window.addEventListener('habesha:pjax-loaded', handleExternalClose);
        window.addEventListener('popstate', handleExternalClose);
    }
});

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = previousBodyOverflow;
        document.body.classList.remove('overflow-hidden');
    }
    if (typeof window !== 'undefined') {
        window.removeEventListener('habesha:close-drawer', handleExternalClose);
        window.removeEventListener('habesha:pjax-blade', handleExternalClose);
        window.removeEventListener('habesha:pjax-loaded', handleExternalClose);
        window.removeEventListener('popstate', handleExternalClose);
    }
});

function closeDrawer() {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = previousBodyOverflow;
        document.body.classList.remove('overflow-hidden');
    }
    emit('close');
}

function showMainMenu() {
    activeCategory.value = null;
}
</script>

<template>
    <Teleport to="body">
        <Transition name="storefront-drawer">
            <div
                v-if="open"
                class="fixed inset-0 z-[70]"
                @keydown.esc.stop.prevent="closeDrawer"
            >
                <button
                    type="button"
                    class="absolute inset-0 h-full w-full cursor-default bg-slate-950/60"
                    :aria-label="labels.closeMenu"
                    @click="closeDrawer"
                />

                <aside
                    id="storefront-category-drawer"
                    class="storefront-drawer-panel fixed inset-y-0 z-50 flex w-80 max-w-[88vw] flex-col bg-white text-slate-900 shadow-2xl dark:bg-slate-900 dark:text-slate-100"
                    :class="isRtl ? 'right-0' : 'left-0'"
                    :style="{ '--drawer-offset': isRtl ? '100%' : '-100%' }"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="labels.mainNavigation"
                    :dir="isRtl ? 'rtl' : 'ltr'"
                >
                    <div class="flex shrink-0 items-center gap-3 bg-[#232f3e] px-4 py-4 text-white sm:px-5">
                        <Link
                            :href="links.account"
                            class="flex min-w-0 flex-1 items-center gap-3 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300"
                            @click="closeDrawer"
                        >
                            <svg class="h-7 w-7 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5" stroke-width="1.8" />
                                <path d="M5 20a7 7 0 0 1 14 0" stroke-linecap="round" stroke-width="1.8" />
                            </svg>
                            <span class="min-w-0">
                                <span class="block text-xs text-slate-300">{{ labels.account }}</span>
                                <span v-if="user" class="block truncate font-bold">{{ user.name }}</span>
                                <span v-else class="block truncate font-bold">{{ labels.helloSignIn }}</span>
                            </span>
                        </Link>

                        <button
                            ref="closeButton"
                            type="button"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-2xl leading-none transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300"
                            :aria-label="labels.closeMenu"
                            @click="closeDrawer"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain">
                        <Transition name="category-panel" mode="out-in">
                            <div v-if="activeCategory" :key="`sub-${activeCategory.slug}`" class="py-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-3 border-b border-slate-200 px-5 py-3 text-left text-xs font-extrabold uppercase tracking-wider text-slate-700 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    @click="showMainMenu"
                                >
                                    <span aria-hidden="true" class="text-base leading-none rtl:rotate-180">←</span>
                                    <span>{{ labels.mainMenu }}</span>
                                </button>
                                <div class="px-5 pt-3 pb-2">
                                    <h2 class="text-base font-black text-slate-950 dark:text-white">{{ activeCategory.name }}</h2>
                                    <Link
                                        :href="activeCategory.url"
                                        class="mt-1 inline-block text-xs font-bold text-teal-800 hover:underline dark:text-teal-300"
                                        @click="closeDrawer"
                                    >
                                        {{ $t('Browse all in :name', { name: activeCategory.name }) }} ›
                                    </Link>
                                </div>
                                <Link
                                    v-for="subcategory in activeCategory.children"
                                    :key="subcategory.slug"
                                    :href="`${links.shop}?category=${encodeURIComponent(subcategory.slug)}`"
                                    class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 dark:hover:bg-slate-800"
                                    @click="closeDrawer"
                                >
                                    <span>{{ subcategory.name }}</span>
                                    <span aria-hidden="true" class="text-lg leading-none rtl:rotate-180">›</span>
                                </Link>
                            </div>

                            <div v-else key="main-menu">
                                <section aria-labelledby="storefront-menu-categories" class="border-b border-slate-200 py-3 dark:border-slate-700">
                                    <h2 id="storefront-menu-categories" class="px-5 pb-2 text-base font-extrabold">
                                        {{ labels.shopByCategory }}
                                    </h2>
                                    <Link
                                        :href="links.shop"
                                        class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm font-bold transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 dark:hover:bg-slate-800"
                                        @click="closeDrawer"
                                    >
                                        <span>{{ labels.allProducts }}</span>
                                        <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                    </Link>

                                    <template v-if="featuredCategories.length">
                                        <p class="mt-2 px-5 pb-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            {{ $t('Featured') }}
                                        </p>
                                        <template v-for="category in featuredCategories" :key="`m-feat-${category.slug}`">
                                            <button
                                                v-if="category.children.length"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-3 px-5 py-2.5 text-left text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                                @click="activeCategory = category"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                            </button>
                                            <Link
                                                v-else
                                                :href="category.url"
                                                class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                                @click="closeDrawer"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                            </Link>
                                        </template>
                                    </template>

                                    <template v-if="ethiopianMarketCategories.length">
                                        <p class="mt-3 px-5 pb-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            {{ $t('Ethiopian Market') }}
                                        </p>
                                        <template v-for="category in ethiopianMarketCategories" :key="`m-et-${category.slug}`">
                                            <button
                                                v-if="category.children.length"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-3 px-5 py-2.5 text-left text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                                @click="activeCategory = category"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                            </button>
                                            <Link
                                                v-else
                                                :href="category.url"
                                                class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                                @click="closeDrawer"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                            </Link>
                                        </template>
                                    </template>

                                    <p class="mt-3 px-5 pb-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        {{ $t('Shop by Department') }}
                                    </p>
                                    <template v-for="category in visibleDepartments" :key="category.slug">
                                        <button
                                            v-if="category.children.length"
                                            type="button"
                                            class="flex w-full items-center justify-between gap-3 px-5 py-2.5 text-left text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                            @click="activeCategory = category"
                                        >
                                            <span>{{ category.name }}</span>
                                            <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                        </button>
                                        <Link
                                            v-else
                                            :href="category.url"
                                            class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                            @click="closeDrawer"
                                        >
                                            <span>{{ category.name }}</span>
                                            <span aria-hidden="true" class="text-xl leading-none rtl:rotate-180">›</span>
                                        </Link>
                                    </template>

                                    <button
                                        v-if="departmentCategories.length > 6"
                                        type="button"
                                        class="mt-1 flex w-full items-center justify-between px-5 py-2.5 text-left text-xs font-bold text-teal-800 hover:bg-slate-100 dark:text-teal-300 dark:hover:bg-slate-800"
                                        @click="showAllDepartments = !showAllDepartments"
                                    >
                                        <span>{{ showAllDepartments ? $t('See less') : $t('See all') }}</span>
                                        <span aria-hidden="true">{{ showAllDepartments ? '▴' : '▾' }}</span>
                                    </button>
                                </section>

                                    <section aria-labelledby="storefront-menu-features" class="border-b border-slate-200 py-3">
                                        <h2 id="storefront-menu-features" class="px-5 pb-2 text-base font-extrabold">
                                            {{ labels.featuresAndOffers }}
                                        </h2>
                                        <Link
                                            :href="`${links.shop}?sort=popular`"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.popularProducts }}
                                        </Link>
                                        <Link
                                            :href="links.shop"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.todaysDeals }}
                                        </Link>
                                        <a
                                            :href="links.vendorRegister"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.sellOnHabeshaCart }}
                                        </a>
                                        <Link
                                            :href="links.cart"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.shoppingCart }}
                                        </Link>
                                        <Link
                                            :href="links.trackOrder"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.trackOrder }}
                                        </Link>
                                        <Link
                                            v-if="user"
                                            :href="links.orders"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.orders }}
                                        </Link>
                                    </section>

                                    <section aria-labelledby="storefront-menu-help" class="py-3">
                                        <h2 id="storefront-menu-help" class="px-5 pb-2 text-base font-extrabold">
                                            {{ labels.helpAndSettings }}
                                        </h2>
                                        <Link
                                            :href="links.account"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.account }}
                                        </Link>
                                        <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                            <span>{{ labels.ethiopia }} · ETB</span>
                                            <details class="relative">
                                                <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">
                                                    <span aria-hidden="true">🌐</span>
                                                    {{ labels.language }}: {{ locales[locale] ?? locale }}
                                                </summary>
                                                <div class="absolute right-0 z-50 mt-2 grid min-w-44 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl">
                                                    <a
                                                        v-for="(language, languageCode) in locales"
                                                        :key="languageCode"
                                                        :href="languageUrls[languageCode]"
                                                        :hreflang="languageCode"
                                                        :lang="languageCode"
                                                        :aria-current="locale === languageCode ? 'true' : undefined"
                                                        class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                                        :class="locale === languageCode ? 'font-bold text-indigo-700' : ''"
                                                    >
                                                        {{ language }}
                                                    </a>
                                                </div>
                                            </details>
                                        </div>
                                        <a
                                            :href="links.contact"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.contactUs }}
                                        </a>
                                        <a
                                            :href="links.help"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.help }}
                                        </a>
                                        <a
                                            :href="links.about"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.aboutUs }}
                                        </a>
                                        <Link
                                            v-if="user"
                                            :href="links.logout"
                                            method="post"
                                            as="button"
                                            class="w-full px-5 py-3 text-left text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.signOut }}
                                        </Link>
                                        <Link
                                            v-else
                                            :href="links.login"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.helloSignIn }}
                                        </Link>
                                    </section>
                            </div>
                        </Transition>
                    </div>
                </aside>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.storefront-drawer-enter-active,
.storefront-drawer-leave-active {
    transition: opacity 220ms ease;
}

.storefront-drawer-enter-active .storefront-drawer-panel,
.storefront-drawer-leave-active .storefront-drawer-panel {
    transition: transform 220ms ease;
}

.storefront-drawer-enter-from,
.storefront-drawer-leave-to {
    opacity: 0;
}

.storefront-drawer-enter-from .storefront-drawer-panel,
.storefront-drawer-leave-to .storefront-drawer-panel {
    transform: translateX(var(--drawer-offset));
}

.category-panel-enter-active,
.category-panel-leave-active {
    transition: opacity 180ms ease, transform 180ms ease;
}

.category-panel-enter-from {
    transform: translateX(1rem);
    opacity: 0;
}

.category-panel-leave-to {
    transform: translateX(-1rem);
    opacity: 0;
}

[dir='rtl'] .category-panel-enter-from {
    transform: translateX(-1rem);
}

[dir='rtl'] .category-panel-leave-to {
    transform: translateX(1rem);
}

@media (prefers-reduced-motion: reduce) {
    .storefront-drawer-enter-active,
    .storefront-drawer-leave-active,
    .storefront-drawer-enter-active .storefront-drawer-panel,
    .storefront-drawer-leave-active .storefront-drawer-panel,
    .category-panel-enter-active,
    .category-panel-leave-active {
        transition-duration: 0.01ms;
    }
}
</style>
