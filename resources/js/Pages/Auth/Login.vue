<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import { ajaxRequest } from '../../utils/ajax';
import { isValidEmail } from '../../utils/validation';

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
    securityChallenge: {
        type: Object,
        default: () => ({
            required: false,
            target: null,
            starting: 1,
            token: '',
        }),
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
    redirect: props.redirect,
    security_answer: props.securityChallenge?.starting ?? 1,
    security_token: props.securityChallenge?.token ?? '',
});

watch(() => props.securityChallenge, (challenge) => {
    if (challenge?.required) {
        form.security_answer = challenge.starting ?? 1;
        form.security_token = challenge.token ?? '';
    }
}, { deep: true });

function stepSecurityAnswer(delta) {
    const current = Number.parseInt(String(form.security_answer), 10);
    const base = Number.isFinite(current) ? current : 1;
    form.security_answer = Math.min(9, Math.max(1, base + delta));
}

const page = usePage();
const locale = computed(() => page.props.locale ?? 'en');
const storefront = computed(() => page.props.storefront ?? {});
const locales = computed(() => storefront.value.locales ?? {});
const languageUrls = computed(() => storefront.value.languageUrls ?? {});
const flash = computed(() => page.props.flash ?? {});
const touched = ref({ email: false, password: false });

const clientEmailError = computed(() => {
    if (!touched.value.email && !form.email) return '';
    const trimmed = String(form.email ?? '').trim();
    if (!trimmed) return 'Please enter your email address.';
    return isValidEmail(trimmed) ? '' : 'Please enter a valid email address.';
});

const clientPasswordError = computed(() => {
    if (!touched.value.password) return '';
    return String(form.password ?? '').length > 0 ? '' : 'Please enter your password.';
});

async function changeLocale(event) {
    const nextLocale = event.target.value;
    const languageUrl = languageUrls.value[nextLocale];

    if (typeof languageUrl !== 'string') {
        return;
    }

    try {
        const result = await ajaxRequest(languageUrl, { method: 'POST' });
        if (result.redirected) return;
        if (result.ok) {
            document.documentElement.lang = result.data?.locale || nextLocale;
            document.documentElement.dir = result.data?.dir || (nextLocale === 'ar' ? 'rtl' : 'ltr');
            router.reload({ preserveScroll: true });
            return;
        }
    } catch {
        // Fallback to standard navigation
    }

    window.location.href = languageUrl;
}

function submit() {
    touched.value.email = true;
    touched.value.password = true;
    form.email = String(form.email ?? '').trim();

    if (clientEmailError.value || clientPasswordError.value) {
        return;
    }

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
    <Head :title="labels.pageTitle" />

    <div
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
        class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased"
    >
        <header class="sticky top-0 z-50 w-full border-b border-slate-200/70 bg-white/95 px-4 py-3 backdrop-blur sm:px-6 dark:border-slate-800/70 dark:bg-slate-950/95">
            <div class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4">
                <Link
                    :href="urls.home"
                    class="group inline-flex items-center gap-2 rounded-full border border-slate-200/90 bg-white/90 px-3.5 py-1.5 text-sm font-medium text-slate-700 shadow-xs transition-all hover:border-emerald-500/60 hover:bg-slate-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-emerald-300"
                >
                    <span aria-hidden="true" class="transition-transform group-hover:-translate-x-0.5 rtl:rotate-180 rtl:group-hover:translate-x-0.5">←</span>
                    <span>{{ labels.returnToStore }}</span>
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
                                :aria-invalid="Boolean(form.errors.email || clientEmailError)"
                                :aria-describedby="(form.errors.email || clientEmailError) ? 'email-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400"
                                @blur="touched.email = true; form.email = String(form.email ?? '').trim()"
                            >
                            <p v-if="form.errors.email || clientEmailError" id="email-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.email || clientEmailError }}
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
                                :aria-invalid="Boolean(form.errors.password || clientPasswordError)"
                                :aria-describedby="(form.errors.password || clientPasswordError) ? 'password-error' : null"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400"
                                @blur="touched.password = true"
                            >
                            <p v-if="form.errors.password || clientPasswordError" id="password-error" class="text-sm text-red-700" role="alert">
                                {{ form.errors.password || clientPasswordError }}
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

                        <section
                            v-if="securityChallenge?.required"
                            class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-700/60 dark:bg-amber-950/30"
                            aria-labelledby="login-security-puzzle-title"
                        >
                            <div class="mb-3">
                                <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-800 dark:text-amber-300">
                                    {{ $t('Security verification') }}
                                </p>
                                <h2 id="login-security-puzzle-title" class="mt-1 font-bold text-slate-950 dark:text-white">
                                    {{ $t('Solve this puzzle to protect your account') }}
                                </h2>
                                <p id="login-security-puzzle-instructions" aria-live="polite" class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $t('Use the arrows to match the target number:') }}
                                    <strong class="text-slate-950 dark:text-amber-300">{{ securityChallenge.target }}</strong>
                                </p>
                            </div>

                            <div class="flex items-center justify-center gap-3">
                                <button
                                    type="button"
                                    :aria-label="$t('Decrease selected number')"
                                    :title="$t('Decrease selected number')"
                                    class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-xl font-bold text-slate-800 shadow-sm transition hover:border-amber-500 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                    @click="stepSecurityAnswer(-1)"
                                >
                                    ←
                                </button>
                                <div>
                                    <label for="login_security_answer" class="sr-only">{{ $t('Selected number') }}</label>
                                    <input
                                        id="login_security_answer"
                                        v-model.number="form.security_answer"
                                        type="number"
                                        min="1"
                                        max="9"
                                        step="1"
                                        inputmode="numeric"
                                        required
                                        aria-describedby="login-security-puzzle-instructions"
                                        class="h-11 w-20 rounded-lg border-slate-300 bg-white text-center text-lg font-bold text-slate-900 shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                    >
                                </div>
                                <button
                                    type="button"
                                    :aria-label="$t('Increase selected number')"
                                    :title="$t('Increase selected number')"
                                    class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-xl font-bold text-slate-800 shadow-sm transition hover:border-amber-500 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                    @click="stepSecurityAnswer(1)"
                                >
                                    →
                                </button>
                            </div>
                            <p v-if="form.errors.security_answer" class="mt-2 text-center text-sm font-semibold text-red-700 dark:text-rose-400" role="alert">
                                {{ form.errors.security_answer }}
                            </p>
                        </section>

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
                            class="flex w-full items-center justify-center gap-3 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                        >
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-9.37z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.11-6.7-4.94H1.22v3.1C3.19 21.31 7.28 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.3 14.29A7.19 7.19 0 0 1 4.92 12c0-.79.14-1.56.38-2.29V6.61H1.22A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.22 5.39l4.08-3.1z"/>
                                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0 7.28 0 3.19 2.69 1.22 6.61l4.08 3.1c.94-2.83 3.58-4.94 6.7-4.94z"/>
                            </svg>
                            <span>{{ labels.continueWithGoogle }}</span>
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
