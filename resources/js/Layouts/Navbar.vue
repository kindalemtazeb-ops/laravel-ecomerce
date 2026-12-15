<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import CategorySidebar from './CategorySidebar.vue';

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
const accountMenuOpen = ref(false);
const categoryDrawerOpen = ref(false);
const categoryButton = ref(null);
const labels = computed(() => props.storefront.labels);
const links = computed(() => props.storefront.links);
const categories = computed(() => props.storefront.categories);
const locales = computed(() => props.storefront.locales);
const languageUrls = computed(() => props.storefront.languageUrls);
const selectedCategory = ref('');
const searchTerm = ref('');
const liveCartCount = computed(() => Math.max(0, Number(props.cartCount) || 0));

const updateSearchFields = (url) => {
    const query = new URL(url, 'https://habeshacart.invalid').searchParams;

    selectedCategory.value = query.get('category') ?? '';
    searchTerm.value = query.get('search') ?? '';
};

watch(() => page.url, updateSearchFields, { immediate: true });

function submitSearch() {
    const filters = {};
    const trimmedSearch = searchTerm.value.trim();

    if (selectedCategory.value) {
        filters.category = selectedCategory.value;
    }

    if (trimmedSearch) {
        filters.search = trimmedSearch;
    }

    router.get(links.value.home, filters, {
        preserveScroll: false,
        preserveState: false,
    });
}

function openCategoryDrawer() {
    categoryDrawerOpen.value = true;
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
    <header class="sticky top-0 z-40 text-white shadow-md">
        <div class="bg-[#131921]">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5 sm:px-6 lg:flex-nowrap lg:gap-4 lg:px-8">
                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <Link
                        :href="links.home"
                        class="shrink-0 rounded px-1 py-1 text-sm font-black tracking-tight hover:outline hover:outline-1 hover:outline-white sm:text-xl lg:text-2xl"
                        :aria-label="labels.home"
                    >
                        <span class="text-white">HABESHA</span><span class="text-amber-400">CART</span>
                    </Link>

                    <div class="hidden shrink-0 text-[10px] leading-tight sm:block sm:text-xs">
                        <span class="block text-slate-300">{{ labels.deliveringAcross }}</span>
                        <span class="font-bold">{{ labels.ethiopia }}</span>
                    </div>
                </div>

                <div class="order-3 basis-full px-1 text-[10px] leading-none text-slate-300 sm:hidden">
                    {{ labels.deliveringAcross }} <span class="font-bold text-white">{{ labels.ethiopia }}</span>
                </div>

                <form
                    class="order-4 relative w-full min-w-0 basis-full flex-1 lg:order-none lg:basis-0"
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
                            class="w-32 shrink-0 border-0 border-r border-slate-200 bg-slate-100 px-2 text-xs text-slate-700 focus:ring-0 sm:w-48 sm:px-3"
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

                <nav
                    class="order-2 ml-auto flex shrink-0 items-center gap-1 text-[10px] sm:gap-3 sm:text-xs lg:order-none lg:ml-0"
                    :aria-label="labels.mainNavigation"
                >
                    <div class="relative">
                        <button
                            type="button"
                            class="rounded py-1 text-left leading-tight hover:text-amber-300 sm:px-1"
                            aria-haspopup="menu"
                            :aria-expanded="accountMenuOpen"
                            @click="accountMenuOpen = !accountMenuOpen"
                        >
                            <span class="hidden text-[10px] text-slate-300 lg:block">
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

                    <Link
                        :href="user ? links.orders : links.trackOrder"
                        class="rounded py-1 leading-tight hover:text-amber-300 sm:px-1"
                    >
                        <span v-if="user" class="hidden text-[10px] text-slate-300 lg:block">{{ labels.returns }}</span>
                        <span class="font-bold">{{ user ? labels.orders : labels.trackOrder }}</span>
                    </Link>

                    <details class="relative">
                        <summary class="cursor-pointer list-none rounded-lg border border-white/20 px-2 py-2 text-xs font-bold text-white hover:bg-white/10 sm:px-3">
                            <span aria-hidden="true">🌐</span>
                            <span class="hidden sm:inline">{{ labels.language }}: </span>
                            {{ locales[locale] ?? locale }}
                        </summary>
                        <div class="absolute right-0 z-50 mt-2 grid min-w-44 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl">
                            <Link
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
                            </Link>
                        </div>
                    </details>

                    <Link
                        :href="links.cart"
                        class="relative flex items-center gap-1 rounded py-1 font-extrabold hover:text-amber-300 sm:px-1"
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
                <button
                    ref="categoryButton"
                    type="button"
                    class="flex w-fit shrink-0 items-center gap-2 rounded border border-white/30 px-3 py-1.5 transition hover:border-amber-300 hover:text-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300"
                    aria-controls="storefront-category-drawer"
                    aria-haspopup="dialog"
                    :aria-expanded="categoryDrawerOpen"
                    @click="openCategoryDrawer"
                >
                    <span class="text-base leading-none" aria-hidden="true">≡</span>
                    {{ labels.shopByCategory }}
                </button>

                <div class="flex w-full flex-none flex-wrap items-center gap-x-4 gap-y-2 py-1 sm:w-auto sm:flex-1 lg:flex-nowrap lg:gap-5">
                    <Link :href="links.shop" class="shrink-0 transition hover:text-amber-300">{{ labels.allProducts }}</Link>
                    <Link :href="`${links.home}#products-section`" class="shrink-0 transition hover:text-amber-300">
                        {{ labels.popularProducts }}
                    </Link>
          <a :href="links.trackOrder" class="shrink-0 transition hover:text-amber-300">{{ labels.trackOrder }}</a>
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
