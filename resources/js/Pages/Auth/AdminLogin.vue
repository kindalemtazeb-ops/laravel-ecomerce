<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import ThemeToggle from '../../Components/ThemeToggle.vue';

const props = defineProps({
    labels: {
        type: Object,
        required: true,
    },
    urls: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    email: '',
    password: '',
});

const page = usePage();
const locale = computed(() => page.props.locale ?? 'en');
const flash = computed(() => page.props.flash ?? {});

function submit() {
    if (typeof window !== 'undefined') {
        try {
            window.sessionStorage.setItem('hc_workspace_tab_auth', '1');
        } catch {}
    }

    form.post(props.urls.login, {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
        class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-slate-950 via-teal-950 to-slate-900 px-4 py-10 font-sans text-slate-900 antialiased"
    >
        <Head :title="labels.pageTitle">
            <meta name="robots" content="noindex, nofollow" />
        </Head>

        <div class="absolute right-4 top-4 z-20 flex items-center gap-2 sm:right-6 sm:top-6">
            <LanguageSwitcher variant="header" />
            <ThemeToggle variant="header" />
        </div>

        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_rgba(20,184,166,0.18),_transparent_60%)]"
        />

        <div class="relative z-10 flex w-full max-w-md flex-col items-center">
            <header class="mb-7 flex flex-col items-center text-center select-none">
                <div class="inline-flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-amber-400/30 bg-teal-900/80 text-amber-400 shadow-lg shadow-slate-950/40">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"
                            />
                        </svg>
                    </span>
                    <span class="text-2xl font-black tracking-tight text-white sm:text-3xl">
                        HABESHA<span class="text-amber-400">CART</span>
                    </span>
                </div>
                <p class="mt-2.5 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-0.5 text-[11px] font-semibold uppercase tracking-[0.2em] text-teal-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400" aria-hidden="true" />
                    {{ labels.eyebrow }}
                </p>
            </header>

            <section class="w-full overflow-hidden rounded-2xl border border-white/10 bg-white shadow-2xl shadow-slate-950/60">
                <div class="h-1.5 w-full bg-gradient-to-r from-teal-700 via-teal-600 to-amber-400" />

                <div class="border-b border-slate-200 bg-slate-50/70 px-6 py-5 sm:px-8">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-900 text-amber-400 shadow-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2zm10-10V7a4 4 0 0 0-8 0v4h8z"
                                />
                            </svg>
                        </span>
                        <div>
                            <h1 class="text-xl font-extrabold text-slate-950">{{ labels.pageTitle }}</h1>
                            <p class="mt-0.5 text-sm text-slate-600">{{ labels.subtitle }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 px-6 py-6 sm:px-8">
                    <div
                        v-if="flash.error"
                        class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
                        role="alert"
                    >
                        {{ flash.error }}
                    </div>

                    <form class="grid gap-4" @submit.prevent="submit">
                        <div class="grid gap-1.5">
                            <label for="admin-email" class="text-sm font-semibold text-slate-700">
                                {{ labels.email }}
                            </label>
                            <input
                                id="admin-email"
                                v-model="form.email"
                                type="email"
                                name="email"
                                required
                                autofocus
                                autocomplete="username"
                                :aria-invalid="Boolean(form.errors.email)"
                                :aria-describedby="form.errors.email ? 'admin-email-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                            >
                            <p v-if="form.errors.email" id="admin-email-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <label for="admin-password" class="text-sm font-semibold text-slate-700">
                                {{ labels.password }}
                            </label>
                            <input
                                id="admin-password"
                                v-model="form.password"
                                type="password"
                                name="password"
                                required
                                minlength="14"
                                autocomplete="current-password"
                                :aria-invalid="Boolean(form.errors.password)"
                                :aria-describedby="form.errors.password ? 'admin-password-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                            >
                            <p v-if="form.errors.password" id="admin-password-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            :aria-busy="form.processing"
                            class="admin-submit-btn mt-1 flex w-full justify-center rounded-lg bg-teal-900 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-teal-800 hover:text-white active:bg-teal-950 active:text-white focus:bg-teal-800 focus:text-white focus:outline-none focus-visible:bg-teal-800 focus-visible:text-white focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-600 disabled:text-slate-100"
                        >
                            {{ labels.signIn }}
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.admin-submit-btn {
    background-color: #134e4a;
    color: #ffffff;
}

.admin-submit-btn:hover,
.admin-submit-btn:focus,
.admin-submit-btn:focus-visible {
    background-color: #115e59;
    color: #ffffff;
}

.admin-submit-btn:active {
    background-color: #042f2e;
    color: #ffffff;
}

.admin-submit-btn:disabled {
    background-color: #475569;
    color: #f1f5f9;
}
</style>
