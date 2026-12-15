<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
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
const closeButton = ref(null);
const labels = computed(() => props.storefront.labels);
const links = computed(() => props.storefront.links);
const categories = computed(() => props.storefront.categoryTree);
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
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        await nextTick();
        closeButton.value?.focus();

        return;
    }

    document.body.style.overflow = previousBodyOverflow;
});

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = previousBodyOverflow;
    }
});

function closeDrawer() {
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
                    class="storefront-drawer-panel absolute inset-y-0 flex w-[min(24rem,90vw)] max-w-[90vw] flex-col bg-white text-slate-900 shadow-2xl"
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

                    <div class="relative min-h-0 flex-1 overflow-hidden">
                        <Transition name="category-panel" mode="out-in">
                            <section
                                :key="activeCategory?.slug ?? 'main-menu'"
                                class="absolute inset-0 overflow-y-auto overscroll-contain"
                                :aria-label="activeCategory ? activeCategory.name : labels.mainNavigation"
                            >
                                <template v-if="activeCategory">
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-3 border-y border-slate-200 px-5 py-3 text-left text-xs font-extrabold tracking-wide text-slate-600 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                        :aria-label="labels.mainMenu"
                                        @click="showMainMenu"
                                    >
                                        <span aria-hidden="true" class="text-lg leading-none">←</span>
                                        <span>{{ labels.mainMenu.toUpperCase() }}</span>
                                    </button>
                                    <h2 class="px-5 py-3 text-base font-extrabold">{{ activeCategory.name }}</h2>
                                    <Link
                                        :href="activeCategory.url"
                                        class="flex items-center justify-between gap-3 px-5 py-3 text-sm font-bold transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                        @click="closeDrawer"
                                    >
                                        <span>{{ labels.browseAll }}</span>
                                        <span aria-hidden="true" class="text-xl leading-none">›</span>
                                    </Link>
                                    <Link
                                        v-for="subcategory in activeCategory.children"
                                        :key="subcategory.slug"
                                        :href="subcategory.url"
                                        class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                        @click="closeDrawer"
                                    >
                                        <span>{{ subcategory.name }}</span>
                                        <span aria-hidden="true" class="text-xl leading-none">›</span>
                                    </Link>
                                </template>

                                <template v-else>
                                    <section aria-labelledby="storefront-menu-categories" class="border-b border-slate-200 py-3">
                                        <h2 id="storefront-menu-categories" class="px-5 pb-2 text-base font-extrabold">
                                            {{ labels.shopByCategory }}
                                        </h2>
                                        <Link
                                            :href="links.shop"
                                            class="flex items-center justify-between gap-3 px-5 py-3 text-sm font-bold transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            <span>{{ labels.allProducts }}</span>
                                            <span aria-hidden="true" class="text-xl leading-none">›</span>
                                        </Link>
                                        <template v-for="category in categories" :key="category.slug">
                                            <button
                                                v-if="category.children.length"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-3 px-5 py-3 text-left text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                                :aria-expanded="activeCategory?.slug === category.slug"
                                                @click="activeCategory = category"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none">›</span>
                                            </button>
                                            <Link
                                                v-else
                                                :href="category.url"
                                                class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                                @click="closeDrawer"
                                            >
                                                <span>{{ category.name }}</span>
                                                <span aria-hidden="true" class="text-xl leading-none">›</span>
                                            </Link>
                                        </template>
                                    </section>

                                    <section aria-labelledby="storefront-menu-features" class="border-b border-slate-200 py-3">
                                        <h2 id="storefront-menu-features" class="px-5 pb-2 text-base font-extrabold">
                                            {{ labels.featuresAndOffers }}
                                        </h2>
                                        <Link
                                            :href="`${links.home}#products-section`"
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
                                        <Link
                                            :href="links.vendorRegister"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.sellOnHabeshaCart }}
                                        </Link>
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
                                        </div>
                                        <Link
                                            :href="links.contact"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.contactUs }}
                                        </Link>
                                        <Link
                                            :href="links.help"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.help }}
                                        </Link>
                                        <Link
                                            :href="links.about"
                                            class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700"
                                            @click="closeDrawer"
                                        >
                                            {{ labels.aboutUs }}
                                        </Link>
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
                                </template>
                            </section>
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
