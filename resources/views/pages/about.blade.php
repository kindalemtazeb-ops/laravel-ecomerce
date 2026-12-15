<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('About HabeshaCart') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-10 sm:px-6 lg:py-12">
        <div class="mb-4">
            <x-back-button :fallback="route('home')" />
        </div>
        <h1 class="text-3xl font-black">{{ __('About HabeshaCart') }}</h1>
        <p class="mt-4 leading-7 text-slate-600">{{ __('HabeshaCart is a trusted multi-vendor marketplace in Ethiopia. We help sellers reach more people online and help shoppers find quality products with confidence.') }}</p>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>