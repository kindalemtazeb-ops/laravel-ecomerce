<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f8fafc">
        <title>Seller setup - HabeshaCart</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <form id="wizard-exit-form" method="POST" action="{{ route('vendor.onboarding.exit') }}" class="hidden">
            @csrf
        </form>

        <div class="flex min-h-screen flex-col">
            <header class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <a href="{{ route('home') }}" class="rounded focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="HabeshaCart home">
                    <span class="text-xl font-black tracking-tight text-slate-950 sm:text-2xl">HABESHA<span class="text-amber-500">CART</span></span>
                </a>
                @include('layouts.language-switcher')
            </header>

            <main class="flex flex-1 justify-center px-4 pb-10 pt-3 sm:px-6 sm:pb-14">
                <section class="h-fit w-full max-w-3xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    @include('vendor.onboarding.partials.progress', [
                        'progress' => $progress ?? 0,
                        'showExit' => $showExit ?? false,
                        'stepForm' => $stepForm ?? null,
                    ])

                    <div class="grid gap-4 px-5 py-6 sm:px-8 sm:py-8">
                        @if (session('success'))
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                                Please review the highlighted information and try again.
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </section>
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} HabeshaCart. {{ __('Shop local. Delivered with care.') }}
            </footer>
        </div>
    </body>
</html>
