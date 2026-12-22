<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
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
    redirect: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
    redirect: props.redirect,
});

const page = usePage();
const locale = computed(() => page.props.locale ?? 'en');
const storefront = computed(() => page.props.storefront ?? {});
const locales = computed(() => storefront.value.locales ?? {});
const languageUrls = computed(() => storefront.value.languageUrls ?? {});
const flash = computed(() => page.props.flash ?? {});

function changeLocale(event) {
    const languageUrl = languageUrls.value[event.target.value];

    if (typeof languageUrl === 'string') {
        window.location.href = languageUrl;
    }
}

function submit() {
    form.post(props.urls.login, {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <div
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
        class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased"
    >
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4 px-4 pt-4 sm:px-6">
            <Link
                :href="urls.home"
                class="rounded text-sm font-semibold text-indigo-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
            >
                <span aria-hidden="true">←</span>
                {{ labels.returnToStore }}
            </Link>

            <div class="flex items-center gap-2">
                <ThemeToggle variant="surface" />
                <label class="sr-only" for="login-locale">{{ labels.language }}</label>
                <select
                    id="login-locale"
                    :value="locale"
                    class="rounded-lg border-slate-300 bg-white py-2 text-xs font-bold text-slate-700 focus:border-amber-400 focus:ring-amber-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                    @change="changeLocale"
                >
                    <option v-for="(language, code) in locales" :key="code" :value="code">
                        {{ language }}
                    </option>
                </select>
            </div>
        </header>

        <main class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:py-14">
            <Link
                :href="urls.home"
                class="mb-6 rounded text-2xl font-black tracking-tight text-slate-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                :aria-label="labels.returnToStore"
            >
                HABESHA<span class="text-amber-500">CART</span>
            </Link>

            <section class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5 sm:px-8">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">
                        {{ labels.account }}
                    </p>
                    <h1 class="mt-1 text-xl font-extrabold text-slate-950">{{ labels.pageTitle }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ labels.welcome }}</p>
                </div>

                <div class="grid gap-4 px-6 py-6 sm:px-8">
                    <div
                        v-if="flash.error"
                        class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
                        role="alert"
                    >
                        {{ flash.error }}
                    </div>
                    <div
                        v-if="flash.status"
                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800"
                        role="status"
                    >
                        {{ flash.status }}
                    </div>

                    <form class="grid gap-4" @submit.prevent="submit">
                        <div class="grid gap-1.5">
                            <label for="email" class="text-sm font-semibold text-slate-700">{{ labels.email }}</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                name="email"
                                required
                                autocomplete="username"
                                :aria-invalid="Boolean(form.errors.email)"
                                :aria-describedby="form.errors.email ? 'email-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400"
                            >
                            <p v-if="form.errors.email" id="email-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <label for="password" class="text-sm font-semibold text-slate-700">{{ labels.password }}</label>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                :aria-invalid="Boolean(form.errors.password)"
                                :aria-describedby="form.errors.password ? 'password-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400"
                            >
                            <p v-if="form.errors.password" id="password-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    id="remember"
                                    v-model="form.remember"
                                    type="checkbox"
                                    name="remember"
                                    class="rounded border-slate-300 text-amber-500 shadow-sm focus:ring-amber-400"
                                >
                                {{ labels.rememberMe }}
                            </label>

                            <a
                                :href="urls.forgotPassword"
                                class="text-sm font-semibold text-indigo-700 hover:underline"
                            >
                                {{ labels.forgotPassword }}
                            </a>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            :aria-busy="form.processing"
                            class="mt-1 flex w-full justify-center rounded-lg bg-amber-400 px-4 py-2.5 text-sm font-bold text-slate-950 shadow-sm transition hover:bg-amber-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ labels.signIn }}
                        </button>
                    </form>

                    <div class="relative flex items-center justify-center text-xs font-semibold uppercase tracking-wider">
                        <span class="absolute inset-x-0 border-t border-slate-200" aria-hidden="true"></span>
                        <span class="relative bg-white px-3 text-slate-500">{{ labels.orContinueWith }}</span>
                    </div>

                    <div class="grid gap-3">
                        <a
                            :href="urls.googleRedirect"
                            class="flex w-full items-center justify-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                        >
                            <span aria-hidden="true" class="text-base font-bold text-blue-600">G</span>
                            <span>{{ labels.continueWithGoogle }}</span>
                        </a>

                        <a
                            :href="urls.facebookRedirect"
                            class="flex w-full items-center justify-center gap-2.5 rounded-lg bg-[#1877F2] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#166FE5] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                        >
                            <span aria-hidden="true" class="text-base font-bold">f</span>
                            <span>{{ labels.continueWithFacebook }}</span>
                        </a>
                    </div>

                    <p class="text-center text-sm text-slate-600">
                        {{ labels.newToHabeshaCart }}
                        <a :href="urls.register" class="font-bold text-indigo-700 hover:underline">
                            {{ labels.createAccount }}
                        </a>
                    </p>
                </div>
            </section>

            <p class="mt-6 max-w-md text-center text-xs leading-5 text-slate-500">
                {{ labels.termsNotice }}
                <a :href="urls.terms" class="font-semibold text-indigo-700 hover:underline">
                    {{ labels.terms }}
                </a>
                {{ labels.and }}
                <a :href="urls.privacy" class="font-semibold text-indigo-700 hover:underline">
                    {{ labels.privacyPolicy }}
                </a>.
            </p>
        </main>

        <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
            &copy; {{ new Date().getFullYear() }} HabeshaCart. {{ labels.shopTagline }}
        </footer>
    </div>
</template>
