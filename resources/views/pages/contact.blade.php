<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Contact us') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-10 sm:px-6 lg:py-12">
        <div class="mb-4">
            <x-back-button :fallback="route('home')" />
        </div>
        <h1 class="text-3xl font-black">{{ __('Contact us') }}</h1>
        <p class="mt-4 leading-7 text-slate-600">{{ __('Questions or feedback? Reach us using the contact details below.') }}</p>
        <ul class="mt-5 grid gap-3 text-slate-700">
            <li>📍 <strong>{{ __('Address') }}:</strong> Addis Ababa, Ethiopia (Debark University)</li>
            <li>📧 <strong>{{ __('Email') }}:</strong> <a class="text-indigo-700 hover:underline" href="mailto:support@habeshacart.com">kindalemtazeb@gmail.com</a></li>
            <li>📞 <strong>{{ __('Phone') }}:</strong> <a class="text-indigo-700 hover:underline" href="tel:+251900000000">+251 919967772</a></li>
        </ul>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>