<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { translate } from '../composables/useI18n';
import CategorySidebar from './CategorySidebar.vue';
import LanguageSwitcher from '../Components/LanguageSwitcher.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';

const props = defineProps({
    storefront: {
        type: Object,
        required: true,
    },
    user: {
        type: Object,
        default: null,
    },
    cartCount: {
        type: Number,
        default: 0,
    },
    locale: {
        type: String,
        default: 'en',
    },
});

const page = usePage();
const accountContainerRef = ref(null);
const accountMenuOpen = ref(false);
const categoryDrawerOpen = ref(false);
const categoryButton = ref(null);
const megaMenuRef = ref(null);
const megaMenuOpen = ref(false);
const activeMegaCategorySlug = ref('');
const searchContainerRef = ref(null);
const searchDropdownOpen = ref(false);
const activeSuggestionIndex = ref(-1);

const labels = computed(() => props.storefront.labels);
const links = computed(() => props.storefront.links);
const categories = computed(() => props.storefront.categories);
const categoryTree = computed(() => props.storefront.categoryTree ?? []);
const activeMegaCategory = computed(() =>
    categoryTree.value.find((cat) => cat.slug === activeMegaCategorySlug.value)
    ?? categoryTree.value[0]
    ?? null
);
const locales = computed(() => props.storefront.locales);
const languageUrls = computed(() => props.storefront.languageUrls);
const selectedCategory = ref('');
const searchTerm = ref('');
const recentSearches = ref([]);
const liveCartCount = computed(() => Math.max(0, Number(props.cartCount) || 0));

const RECENT_SEARCH_KEY = 'habeshacart_recent_searches_v1';

const defaultSuggestions = [
    { label: 'good books', category: '', query: 'book' },
    { label: 'electronic', category: 'electronics', query: '' },
    { label: 'home in Home and Kitchen', category: 'home-kitchen', query: '' },
    { label: 'makeup', category: 'beauty-personal-care', query: 'makeup' },
    { label: 'fashion', category: 'fashion', query: '' },
    { label: 'beauty needs', category: 'beauty-personal-care', query: '' },
    { label: 'best sellers in computers', category: 'computers', query: '' },
    { label: 'kitchen', category: 'home-kitchen', query: 'kitchen' },
];

function loadRecentSearches() {
    try {
        const raw = localStorage.getItem(RECENT_SEARCH_KEY);
        const parsed = JSON.parse(raw || '[]');
        recentSearches.value = Array.isArray(parsed) ? parsed.slice(0, 6) : [];
    } catch {
        recentSearches.value = [];
    }
}

function saveRecentSearch(term) {
    const clean = String(term || '').trim();
    if (!clean) return;
    const next = [clean, ...recentSearches.value.filter((item) => item.toLowerCase() !== clean.toLowerCase())].slice(0, 6);
    recentSearches.value = next;
    try {
        localStorage.setItem(RECENT_SEARCH_KEY, JSON.stringify(next));
    } catch {
        // Ignore storage errors
    }
}

function removeRecentSearch(term) {
    recentSearches.value = recentSearches.value.filter((item) => item !== term);
    try {
        localStorage.setItem(RECENT_SEARCH_KEY, JSON.stringify(recentSearches.value));
    } catch {
        // Ignore storage errors
    }
}

const searchSuggestions = computed(() => {
    const q = searchTerm.value.trim().toLowerCase();
    const items = [];

    for (const term of recentSearches.value) {
        if (!q || term.toLowerCase().includes(q)) {
            items.push({
                id: `recent-${term}`,
                label: term,
                sublabel: null,
                category: selectedCategory.value || '',
                query: term,
                isRecent: true,
            });
        }
    }

    for (const cat of categories.value || []) {
        const name = String(cat?.name || '');
        const slug = String(cat?.slug || '');
        if (!name || !slug) continue;
        if (!q || name.toLowerCase().includes(q) || slug.includes(q)) {
            items.push({
                id: `cat-${slug}`,
                label: q ? translate(':query in :category', { query: searchTerm.value.trim(), category: name }) : name,
                sublabel: q ? null : translate('Category'),
                category: slug,
                query: q ? searchTerm.value.trim() : '',
                isRecent: false,
            });
        }
    }

    for (const sug of defaultSuggestions) {
        if (!q || sug.label.toLowerCase().includes(q)) {
            items.push({
                id: `def-${sug.label}`,
                label: sug.label,
                sublabel: null,
                category: sug.category,
                query: sug.query,
                isRecent: false,
            });
        }
    }

    const seen = new Set();
    return items
        .filter((item) => {
            const key = item.label.toLowerCase();
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        })
        .slice(0, 9);
});

const updateSearchFields = (url) => {
    const query = new URL(url, 'https://habeshacart.invalid').searchParams;

    selectedCategory.value = query.get('category') ?? '';
    searchTerm.value = query.get('search') ?? '';
};

watch(() => page.url, updateSearchFields, { immediate: true });

function navigateSearch(categorySlug, term) {
    const filters = {};
    const trimmedSearch = String(term || '').trim();

    if (categorySlug) {
        filters.category = categorySlug;
    }

    if (trimmedSearch) {
        filters.search = trimmedSearch;
        saveRecentSearch(trimmedSearch);
    }

    searchDropdownOpen.value = false;
    activeSuggestionIndex.value = -1;

    router.get(links.value.home, filters, {
        preserveScroll: false,
        preserveState: false,
    });
}

function submitSearch() {
    navigateSearch(selectedCategory.value, searchTerm.value);
}

function selectSuggestion(item) {
    selectedCategory.value = item.category || '';
    searchTerm.value = item.query || item.label || '';
    navigateSearch(item.category || '', item.query || item.label || '');
}

function onSearchKeydown(event) {
    if (!searchDropdownOpen.value && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
        searchDropdownOpen.value = true;
    }

    const list = searchSuggestions.value;
    if (!list.length) return;

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeSuggestionIndex.value = (activeSuggestionIndex.value + 1) % list.length;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeSuggestionIndex.value = (activeSuggestionIndex.value - 1 + list.length) % list.length;
    } else if (event.key === 'Escape') {
        searchDropdownOpen.value = false;
        activeSuggestionIndex.value = -1;
    }
}

function handleDocumentClick(event) {
    if (searchContainerRef.value && !searchContainerRef.value.contains(event.target)) {
        searchDropdownOpen.value = false;
        activeSuggestionIndex.value = -1;
    }
    if (accountContainerRef.value && !accountContainerRef.value.contains(event.target)) {
        accountMenuOpen.value = false;
    }
    if (megaMenuRef.value && !megaMenuRef.value.contains(event.target)) {
        megaMenuOpen.value = false;
    }
}

function handleDocumentKeydown(event) {
    if (event.key === 'Escape') {
        accountMenuOpen.value = false;
        megaMenuOpen.value = false;
        searchDropdownOpen.value = false;
        activeSuggestionIndex.value = -1;
    }
}

onMounted(() => {
    loadRecentSearches();
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleDocumentKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleDocumentKeydown);
});

function openCategoryDrawer() {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024) {
        megaMenuOpen.value = !megaMenuOpen.value;
        if (megaMenuOpen.value && !activeMegaCategorySlug.value && categoryTree.value.length) {
            activeMegaCategorySlug.value = categoryTree.value[0].slug;
        }
        return;
    }
    categoryDrawerOpen.value = true;
}

function openMegaMenuOnHover() {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024) {
        megaMenuOpen.value = true;
        if (!activeMegaCategorySlug.value && categoryTree.value.length) {
            activeMegaCategorySlug.value = categoryTree.value[0].slug;
        }
    }
}

function closeMegaMenu() {
    megaMenuOpen.value = false;
}

function closeCategoryDrawer() {
    categoryDrawerOpen.value = false;
    nextTick(() => categoryButton.value?.focus());
}

function closeAccountMenu() {
    accountMenuOpen.value = false;
}
</script>

<template>
    <header class="sticky top-0 z-50 w-full text-white shadow-sm">
        <div class="bg-[#131921]">
            <div class="mx-auto flex w-full max-w-[1440px] flex-wrap items-center gap-2 px-3 py-2 sm:gap-3 sm:px-4 lg:flex-nowrap">
                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <Link
                        :href="links.home"
                        class="shrink-0 whitespace-nowrap rounded px-2 py-1 text-sm font-black tracking-tight hover:outline hover:outline-1 hover:outline-white sm:text-lg lg:text-xl"
                        :aria-label="labels.home"
                    >
                        <span class="text-white">HABESHA</span><span class="text-amber-400">CART</span>
                    </Link>

                    <div class="hidden shrink-0 flex-col text-[10px] leading-tight xl:flex xl:text-xs">
                        <span class="block text-slate-300">{{ labels.deliveringAcross }}</span>
                        <span class="font-bold">{{ labels.ethiopia }}</span>
                    </div>
                </div>

                <div class="order-3 basis-full px-1 text-[10px] leading-none text-slate-300 sm:hidden">
                    {{ labels.deliveringAcross }} <span class="font-bold text-white">{{ labels.ethiopia }}</span>
                </div>

                <div
                    ref="searchContainerRef"
                    class="order-4 relative w-full min-w-0 basis-full flex-1 lg:order-none lg:basis-0"
                >
                    <form
                        role="search"
                        dir="ltr"
                        @submit.prevent="submitSearch"
                    >
                        <label for="storefront-category-search" class="sr-only">{{ labels.shopByCategory }}</label>
                        <div class="flex w-full min-w-0 overflow-hidden rounded-lg border-2 border-transparent bg-white focus-within:border-amber-400">
                            <select
                                id="storefront-category-search"
                                v-model="selectedCategory"
                                dir="auto"
                                class="w-28 shrink-0 border-0 border-r border-slate-200 bg-slate-100 px-2 text-xs text-slate-700 focus:ring-0 sm:w-36 sm:px-2.5 lg:w-40"
                            >
                                <option value="">{{ labels.allProducts }}</option>
                                <option v-for="category in categories" :key="category.slug" :value="category.slug">
                                    {{ category.name }}
                                </option>
                            </select>
                            <label for="storefront-search" class="sr-only">{{ labels.searchProducts }}</label>
                            <input
                                id="storefront-search"
                                v-model="searchTerm"
                                type="search"
                                autocomplete="off"
                                dir="auto"
                                :placeholder="labels.searchPlaceholder"
                                class="min-w-0 flex-1 border-0 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:ring-0 sm:px-4"
                                @focus="searchDropdownOpen = true"
                                @input="searchDropdownOpen = true; activeSuggestionIndex = -1"
                                @keydown="onSearchKeydown"
                            >
                            <button
                                type="submit"
                                class="flex shrink-0 items-center justify-center bg-amber-400 px-4 text-slate-950 transition hover:bg-amber-300"
                                :aria-label="labels.search"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke-width="2" />
                                    <path d="m20 20-4-4" stroke-linecap="round" stroke-width="2" />
                                </svg>
                            </button>
                        </div>
                    </form>

                    <!-- Amazon-style Search Suggestions Dropdown -->
                    <div
                        v-if="searchDropdownOpen && searchSuggestions.length"
                        role="listbox"
                        aria-label="Search suggestions"
                        class="absolute inset-x-0 top-full z-50 mt-0.5 overflow-hidden rounded-b-md border border-slate-300 bg-white text-slate-900 shadow-2xl"
                    >
                        <ul class="divide-y divide-slate-100 py-1">
                            <li
                                v-for="(item, idx) in searchSuggestions"
                                :key="item.id"
                                role="option"
                                :aria-selected="idx === activeSuggestionIndex"
                                class="flex items-center justify-between gap-2 px-3.5 py-2 text-sm transition"
                                :class="idx === activeSuggestionIndex ? 'bg-slate-100' : 'hover:bg-slate-50'"
                            >
                                <button
                                    type="button"
                                    class="flex min-w-0 flex-1 items-center gap-2 text-left"
                                    @mousedown.prevent="selectSuggestion(item)"
                                >
                                    <span
                                        class="truncate font-semibold"
                                        :class="item.isRecent ? 'text-[#1155CC]' : 'text-slate-900'"
                                    >
                                        {{ item.label }}
                                    </span>
                                    <span v-if="item.sublabel" class="shrink-0 text-xs text-slate-500">
                                        {{ item.sublabel }}
                                    </span>
                                </button>

                                <button
                                    v-if="item.isRecent"
                                    type="button"
                                    aria-label="Remove search"
                                    class="rounded px-1.5 py-0.5 text-xs font-bold text-slate-400 hover:bg-slate-200 hover:text-slate-700"
                                    @mousedown.stop.prevent="removeRecentSearch(item.label)"
                                >
                                    &times;
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <nav
                    class="order-2 ml-auto flex shrink-0 items-center gap-1.5 text-xs sm:gap-2 sm:text-sm lg:order-none lg:ml-0"
                    :aria-label="labels.mainNavigation"
                >
                    <div ref="accountContainerRef" class="relative shrink-0">
                        <button
                            type="button"
                            class="shrink-0 whitespace-nowrap rounded px-2.5 py-1.5 text-left text-xs leading-tight hover:text-amber-300 sm:text-sm"
                            aria-haspopup="menu"
                            :aria-expanded="accountMenuOpen"
                            @click="accountMenuOpen = !accountMenuOpen"
                        >
                            <span class="hidden text-[10px] text-slate-300 xl:block">
                                {{ user ? labels.your : labels.helloSignIn }}
                            </span>
                            <span class="font-bold">{{ labels.account }}</span>
                        </button>

                        <Transition name="account-menu">
                            <div
                                v-if="accountMenuOpen"
                                class="absolute right-0 z-50 mt-2 grid min-w-48 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl"
                                role="menu"
                            >
                                <Link
                                    :href="links.account"
                                    class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                    role="menuitem"
                                    @click="closeAccountMenu"
                                >
                                    {{ labels.account }}
                                </Link>
                                <template v-if="user">
                                    <Link
                                        :href="links.orders"
                                        class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                        role="menuitem"
                                        @click="closeAccountMenu"
                                    >
                                        {{ labels.myOrders }}
                                    </Link>
                                    <Link
                                        :href="links.wishlist"
                                        class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                        role="menuitem"
                                        @click="closeAccountMenu"
                                    >
                                        {{ labels.wishlist }}
                                    </Link>
                                    <Link
                                        :href="links.profile"
                                        class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                        role="menuitem"
                                        @click="closeAccountMenu"
                                    >
                                        {{ labels.account }}
                                    </Link>
                                    <Link
                                        :href="links.logout"
                                        method="post"
                                        as="button"
                                        class="rounded-lg px-3 py-2 text-left hover:bg-slate-100"
                                        role="menuitem"
                                        @click="closeAccountMenu"
                                    >
                                        {{ labels.signOut }}
                                    </Link>
                                </template>
                                <Link
                                    v-else
                                    :href="links.login"
                                    class="rounded-lg px-3 py-2 hover:bg-slate-100"
                                    role="menuitem"
                                    @click="closeAccountMenu"
                                >
                                    {{ labels.signIn }}
                                </Link>
                            </div>
                        </Transition>
                    </div>

                    <LanguageSwitcher variant="header" />

                    <ThemeToggle variant="header" />

                    <Link
                        :href="links.cart"
                        class="relative flex shrink-0 items-center gap-1 whitespace-nowrap rounded px-2.5 py-1.5 text-xs font-extrabold hover:text-amber-300 sm:text-sm"
                        :aria-label="`${labels.shoppingCart}: ${liveCartCount}`"
                    >
                        <svg class="h-6 w-6 sm:h-7 sm:w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6" />
                            <circle cx="10" cy="20" r="1" />
                            <circle cx="18" cy="20" r="1" />
                        </svg>
                        <span class="hidden sm:inline">{{ labels.cart }}</span>
                        <span
                            v-if="liveCartCount > 0"
                            class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-black text-slate-950 sm:-right-2 sm:-top-2"
                            aria-live="polite"
                        >
                            {{ liveCartCount }}
                        </span>
                    </Link>
                </nav>
            </div>
        </div>

        <div class="bg-teal-800">
            <nav
                class="mx-auto flex max-w-7xl flex-wrap items-start gap-2 px-4 py-2 text-[11px] font-semibold sm:gap-4 sm:px-6 sm:text-sm lg:flex-nowrap lg:items-center lg:px-8"
                :aria-label="labels.allProducts"
            >
                <div
                    ref="megaMenuRef"
                    class="relative shrink-0"
                    @mouseenter="openMegaMenuOnHover"
                    @mouseleave="closeMegaMenu"
                >
                    <button
                        ref="categoryButton"
                        type="button"
                        class="flex w-fit shrink-0 items-center gap-2 rounded border border-white/30 px-3 py-1.5 transition hover:border-amber-300 hover:text-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300"
                        aria-controls="storefront-category-drawer"
                        aria-haspopup="true"
                        :aria-expanded="megaMenuOpen || categoryDrawerOpen"
                        @click="openCategoryDrawer"
                    >
                        <span class="text-base leading-none" aria-hidden="true">≡</span>
                        {{ labels.shopByCategory }}
                    </button>

                    <!-- Desktop Jiji-style Flyout Mega-Menu -->
                    <div
                        v-if="megaMenuOpen && categoryTree.length"
                        class="absolute start-0 top-full z-50 mt-1 hidden w-[min(46rem,92vw)] overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-2xl lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        role="region"
                        :aria-label="labels.shopByCategory"
                    >
                        <div class="max-h-[70vh] overflow-y-auto border-e border-slate-200 bg-slate-50/80 py-2 dark:border-slate-700 dark:bg-slate-950/60">
                            <button
                                v-for="cat in categoryTree"
                                :key="cat.slug"
                                type="button"
                                class="flex w-full items-center justify-between gap-2 px-4 py-2 text-start text-xs font-semibold transition"
                                :class="activeMegaCategory?.slug === cat.slug
                                    ? 'bg-white text-teal-800 shadow-2xs dark:bg-slate-800 dark:text-teal-300'
                                    : 'text-slate-700 hover:bg-white/70 hover:text-teal-800 dark:text-slate-300 dark:hover:bg-slate-800/70'"
                                @mouseenter="activeMegaCategorySlug = cat.slug"
                                @focus="activeMegaCategorySlug = cat.slug"
                                @click="activeMegaCategorySlug = cat.slug"
                            >
                                <span class="truncate">{{ cat.name }}</span>
                                <span aria-hidden="true" class="text-sm text-slate-400 rtl:rotate-180">›</span>
                            </button>
                        </div>

                        <div v-if="activeMegaCategory" class="max-h-[70vh] overflow-y-auto p-5">
                            <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-700">
                                <h3 class="text-base font-black text-slate-950 dark:text-white">
                                    {{ activeMegaCategory.name }}
                                </h3>
                                <Link
                                    :href="activeMegaCategory.url"
                                    class="shrink-0 rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-800 transition hover:bg-teal-100 dark:bg-teal-950/70 dark:text-teal-300"
                                    @click="closeMegaMenu"
                                >
                                    {{ labels.browseAll }} →
                                </Link>
                            </div>
                            <div v-if="activeMegaCategory.children?.length" class="grid grid-cols-2 gap-2.5">
                                <Link
                                    v-for="sub in activeMegaCategory.children"
                                    :key="sub.slug"
                                    :href="sub.url"
                                    class="rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 transition hover:border-teal-600 hover:bg-teal-50/60 hover:text-teal-900 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200 dark:hover:border-teal-500 dark:hover:text-teal-300"
                                    @click="closeMegaMenu"
                                >
                                    {{ sub.name }}
                                </Link>
                            </div>
                            <p v-else class="text-xs text-slate-500 dark:text-slate-400">
                                {{ labels.browseAll }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex w-full flex-none flex-wrap items-center gap-x-4 gap-y-2 py-1 sm:w-auto sm:flex-1 lg:flex-nowrap lg:gap-5">
                    <Link :href="links.shop" class="shrink-0 transition hover:text-amber-300">{{ labels.allProducts }}</Link>
                    <Link :href="`${links.shop}?sort=popular`" class="shrink-0 transition hover:text-amber-300">
                        {{ labels.popularProducts }}
                    </Link>
                    <Link :href="links.trackOrder" class="shrink-0 transition hover:text-amber-300">{{ labels.trackOrder }}</Link>
                    <a :href="links.contact" class="shrink-0 transition hover:text-amber-300">{{ labels.contactUs }}</a>
                    <a :href="links.help" class="shrink-0 transition hover:text-amber-300">{{ labels.help }}</a>
                    <a :href="links.vendorRegister" class="shrink-0 transition hover:text-amber-300">
                        {{ labels.sellOnHabeshaCart }}
                    </a>
                    <a :href="links.about" class="shrink-0 transition hover:text-amber-300">{{ labels.aboutUs }}</a>
                    <Link v-if="user" :href="links.wishlist" class="shrink-0 transition hover:text-amber-300">
                        {{ labels.wishlist }}
                    </Link>
                </div>
            </nav>
        </div>

        <CategorySidebar
            :open="categoryDrawerOpen"
            :storefront="storefront"
            :user="user"
            :locale="locale"
            @close="closeCategoryDrawer"
        />
    </header>
</template>

<style scoped>
.account-menu-enter-active,
.account-menu-leave-active {
    transition: opacity 140ms ease, transform 140ms ease;
}

.account-menu-enter-from,
.account-menu-leave-to {
    transform: translateY(-0.25rem);
    opacity: 0;
}
</style>
