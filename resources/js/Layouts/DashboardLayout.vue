<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watchEffect } from 'vue';
import LanguageSwitcher from '../Components/LanguageSwitcher.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';

const TAB_AUTH_KEY = 'hc_workspace_tab_auth';
const page = usePage();
const dashboard = computed(() => page.props.dashboard);
const user = computed(() => page.props.auth?.user ?? null);
const locale = computed(() => page.props.locale ?? 'en');
const isGuardedWorkspace = computed(() =>
    page.url.startsWith('/admin') || page.url.startsWith('/vendor')
);
const tabAuthorized = ref(true);

onMounted(() => {
    if (!isGuardedWorkspace.value || typeof window === 'undefined') {
        return;
    }

    try {
        if (page.props.auth?.tabGrant) {
            window.sessionStorage.setItem(TAB_AUTH_KEY, '1');
        }

        if (!window.sessionStorage.getItem(TAB_AUTH_KEY)) {
            tabAuthorized.value = false;
            const logoutUrl = page.props.storefront?.links?.logout || '/logout';
            router.post(logoutUrl, { redirect_to: 'login' }, { replace: true });
        }
    } catch {
        tabAuthorized.value = true;
    }
});

function clearTabAuth() {
    if (typeof window !== 'undefined') {
        try {
            window.sessionStorage.removeItem(TAB_AUTH_KEY);
        } catch {}
    }
}

watchEffect(() => {
    if (typeof document !== 'undefined') {
        document.documentElement.dir = locale.value === 'ar' ? 'rtl' : 'ltr';
        document.documentElement.lang = locale.value;
    }
});
</script>

<template>
    <div
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
        class="min-h-screen bg-slate-100 text-slate-900 dark:bg-slate-900 dark:text-slate-100"
    >
        <div class="mx-auto flex min-h-screen max-w-[1600px] flex-col md:flex-row">
            <aside class="w-full shrink-0 border-b border-slate-800 bg-slate-950 text-white md:sticky md:top-0 md:h-screen md:w-64 md:overflow-y-auto md:border-b-0 md:border-r">
                <Link href="/" class="flex h-16 items-center px-6 text-lg font-black tracking-tight">
                    HABESHA<span class="text-amber-400">CART</span>
                </Link>

                <div
                    v-if="dashboard.vendorProfile"
                    class="mx-3 mb-2 flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/90 p-3 md:mx-4 md:mt-2"
                >
                    <img
                        v-if="dashboard.vendorProfile.photoUrl"
                        :src="dashboard.vendorProfile.photoUrl"
                        :alt="dashboard.vendorProfile.shopName"
                        class="h-11 w-11 shrink-0 rounded-full border border-slate-700 object-cover"
                    >
                    <div
                        v-else
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-teal-800 text-base font-black text-white"
                    >
                        {{ (dashboard.vendorProfile.shopName || user?.name || 'V').slice(0, 1).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-white">
                            {{ dashboard.vendorProfile.shopName || user?.name }}
                        </p>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ user?.email }}
                        </p>
                        <span
                            class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                            :class="dashboard.vendorProfile.isApproved && dashboard.vendorProfile.isSubscriptionActive
                                ? 'bg-emerald-500/20 text-emerald-300'
                                : 'bg-amber-500/20 text-amber-300'"
                        >
                            {{ dashboard.vendorProfile.statusLabel }}
                        </span>
                    </div>
                </div>

                <nav class="flex gap-2 overflow-x-auto px-3 pb-3 md:grid md:content-start md:gap-1 md:px-4 md:py-4">
                    <Link
                        v-for="item in dashboard.links"
                        :key="item.url"
                        :href="item.url"
                        class="flex shrink-0 items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-800 hover:text-white"
                    >
                        <span>{{ item.label }}</span>
                        <span
                            v-if="item.badge > 0"
                            class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] font-black text-slate-950"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </nav>
                <div v-if="!dashboard.vendorProfile" class="hidden border-t border-slate-800 p-4 md:grid md:gap-3">
                    <p class="truncate text-sm font-bold">{{ user?.name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ user?.email }}</p>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col overflow-x-clip">
                <header class="sticky top-0 z-30 flex min-h-16 flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-800/95 sm:px-6">
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ dashboard.title }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <LanguageSwitcher variant="surface" />
                        <ThemeToggle variant="surface" />
                        <Link href="/" class="text-sm font-semibold text-teal-800 hover:underline dark:text-teal-300">
                            {{ dashboard.store }}
                        </Link>
                        <Link
                            :href="page.props.storefront.links.logout"
                            method="post"
                            as="button"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                            @click="clearTabAuth"
                        >
                            {{ dashboard.signOut }}
                        </Link>
                    </div>
                </header>

                <div v-if="page.props.flash?.success" class="mx-4 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 sm:mx-6" role="status">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="mx-4 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 sm:mx-6" role="alert">
                    {{ page.props.flash.error }}
                </div>

                <main class="min-w-0 flex-1 overflow-x-clip p-4 sm:p-6 lg:p-8">
                    <slot v-if="tabAuthorized" />
                </main>
            </div>
        </div>
    </div>
</template>
