<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#131921">
        <title>HabeshaCart | Your marketplace account</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="bg-slate-950 text-white">
                <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="rounded px-1 py-1 text-xl font-black tracking-tight focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('HabeshaCart home') }}">
                        HABESHA<span class="text-amber-400">CART</span>
                    </a>
                    <a href="{{ route('home') }}" class="text-sm font-semibold text-slate-200 transition hover:text-amber-300">
                        {{ __('Continue shopping') }}
                    </a>
                    @include('layouts.language-switcher', ['onDark' => true])
                </div>
                <div class="bg-slate-800">
                    <div class="mx-auto flex max-w-7xl items-center gap-5 overflow-x-auto px-4 py-2 text-xs font-semibold text-slate-100 sm:px-6 sm:text-sm lg:px-8">
                        <a href="{{ route('products.index') }}" class="shrink-0 hover:text-amber-300">{{ __('All products') }}</a>
                        <a href="{{ route('vendor.register') }}" class="shrink-0 hover:text-amber-300">{{ __('Sell on HabeshaCart') }}</a>
                        <a href="{{ route('about') }}" class="shrink-0 hover:text-amber-300">{{ __('About us') }}</a>
                        <span class="ml-auto hidden shrink-0 text-slate-300 sm:block">{{ __('Trusted local stores across Ethiopia') }}</span>
                    </div>
                </div>
            </header>

            <main class="flex flex-1 flex-col items-center px-4 py-10 sm:py-14">
                <a href="{{ route('home') }}" class="mb-6 rounded focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('Return to HabeshaCart') }}">
                    <span class="text-2xl font-black tracking-tight text-slate-950">HABESHA<span class="text-amber-500">CART</span></span>
                </a>
                <section class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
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
