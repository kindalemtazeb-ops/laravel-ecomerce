<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Privacy policy') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-10 sm:px-6 lg:py-12">
        <div class="mb-4">
            <x-back-button :fallback="route('home')" />
        </div>
        <h1 class="text-3xl font-black">{{ __('Privacy policy') }}</h1>
        <p class="mt-4 leading-7 text-slate-600">{{ __('HabeshaCart works to protect your information. We do not share your personal information with third parties.') }}</p>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>