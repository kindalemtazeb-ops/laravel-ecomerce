<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Status - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900">
    @include('layouts.storefront-header')

    <main class="mx-auto flex w-full max-w-7xl flex-1 items-center justify-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="mb-4 text-5xl text-amber-500">⏳</div>
        <h1 class="mb-2 text-2xl font-black text-slate-950">ማረጋገጫ በመጠበቅ ላይ...</h1>
        <p class="mb-6 text-sm leading-6 text-slate-600">
            የክፍያ መረጃዎ (Transaction ID) ደርሶናል። አድሚኑ ክፍያዎን አረጋግጦ አካውንትዎን እስኪያጸድቀው እባክዎ በትዕግስት ይጠብቁ።
        </p>
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            አሁን ያለዎት ሁኔታ (Status): <strong>{{ ucfirst($vendor->status ?? 'Pending') }}</strong>
            </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-sm font-semibold text-rose-700 hover:underline">ውጣ (Logout)</button>
        </form>
    </div>
    </main>
    @include('layouts.storefront-footer')

</body>
</html>