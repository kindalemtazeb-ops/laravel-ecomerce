<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f8fafc">
        <title>{{ __('HabeshaCart') }} | {{ __('Your marketplace account') }}</title>
        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('habeshacart_theme');
                    var isDark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                } catch (e) {}
            })();
            (function () {
                try {
                    if (window.location.pathname.indexOf('/vendor') === 0 || window.location.pathname.indexOf('/login') === 0) {
                        window.sessionStorage.setItem('hc_workspace_tab_auth', '1');
                    }
                } catch (e) {}
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-50 w-full border-b border-slate-200/70 bg-white/95 px-4 py-3 backdrop-blur sm:px-6 dark:border-slate-800/70 dark:bg-slate-950/95">
                <div class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4">
                    <a
                        href="{{ route('home') }}"
                        data-ajax-nav
                        class="group inline-flex items-center gap-2 rounded-full border border-slate-200/90 bg-white/90 px-3.5 py-1.5 text-sm font-medium text-slate-700 shadow-xs transition-all hover:border-emerald-500/60 hover:bg-slate-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-emerald-300"
                    >
                        <span aria-hidden="true" class="transition-transform group-hover:-translate-x-0.5 rtl:rotate-180 rtl:group-hover:translate-x-0.5">←</span>
                        <span>{{ __('Return to HabeshaCart') }}</span>
                    </a>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            data-theme-toggle
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                            aria-label="Toggle theme"
                        >
                            <span data-theme-icon aria-hidden="true">🌙</span>
                            <span data-theme-label>Dark</span>
                        </button>
                        @include('layouts.language-switcher')
                    </div>
                </div>
            </header>
            <main class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:py-14">
                <a href="{{ route('home') }}" data-ajax-nav class="mb-6 rounded focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('HabeshaCart home') }}">
                    <span class="text-2xl font-black tracking-tight text-slate-950">HABESHA<span class="text-amber-500">CART</span></span>
                </a>
                <section class="w-full {{ request()->routeIs('vendor.*') ? 'max-w-xl' : 'max-w-md' }} overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5 sm:px-8">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">{{ __('Your marketplace account') }}</p>
                        <p class="mt-1 text-sm text-slate-600">
                            @if (request()->routeIs('verification.notice'))
                                {{ __('Verify your email to activate your account.') }}
                            @elseif (request()->routeIs('password.*'))
                                {{ __('Securely manage access to your account.') }}
                            @else
                                {{ __('Sign in or create an account to continue shopping.') }}
                            @endif
                        </p>
                    </div>
                    <div class="px-6 py-6 sm:px-8">
                        {{ $slot }}
                    </div>
                </section>
                <p class="mt-6 max-w-md text-center text-xs leading-5 text-slate-500">
                    {{ __('By continuing, you agree to HabeshaCart’s') }}
                    <a href="{{ route('terms') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Terms') }}</a>
                    {{ __('and') }}
                    <a href="{{ route('privacy') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Privacy Policy') }}</a>.
                </p>
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} HabeshaCart. {{ __('Shop local. Delivered with care.') }}
            </footer>
        </div>
    </body>
</html>
