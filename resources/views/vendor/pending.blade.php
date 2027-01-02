<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8fafc">
    <title>{{ __('Vendor status') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl flex-col items-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="mb-4 flex w-full items-center justify-between gap-4">
            <x-back-button :fallback="route('home')" />
            @include('layouts.language-switcher')
        </div>
        <a href="{{ route('home') }}" data-ajax-nav class="mb-6 rounded text-2xl font-black tracking-tight text-slate-950 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('HabeshaCart home') }}">
            HABESHA<span class="text-amber-500">CART</span>
        </a>

        <section class="w-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @include('vendor.partials.onboarding-progress', [
                'currentStep' => 4,
                'isApproved' => $vendor->status === 'approved',
            ])

            <div class="text-center">
                <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900">{{ __('Pending approval') }}</span>
                <h1 class="mt-4 text-2xl font-black text-slate-950">{{ __('Your payment is under review') }}</h1>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">
                    {{ __('We received your Telebirr transaction reference. Your seller tools will be ready after the HabeshaCart team approves your account.') }}
                </p>
            </div>

            <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                <p class="font-semibold text-slate-500">{{ __('Transaction ID') }}</p>
                <p class="mt-1 break-all font-mono font-bold text-slate-900">{{ $vendor->transaction_id ?: __('Not submitted') }}</p>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="mt-6 text-center">
                @csrf
                <button type="submit" class="text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-950">
                    {{ __('Sign out') }}
                </button>
            </form>
        </section>
    </main>
</body>
</html>
