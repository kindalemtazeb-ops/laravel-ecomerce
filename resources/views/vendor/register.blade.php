<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Become a seller') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900">
    @include('layouts.storefront-header')

    <main class="mx-auto flex w-full max-w-7xl flex-1 items-center justify-center px-4 py-8 sm:px-6">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        
        <!-- Header / Logo Area -->
        <div class="mb-8 text-center">
            <div class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-900">
                🏪
            </div>
            <h2 class="text-2xl font-black text-slate-950">የነጋዴ (Merchant) ምዝገባ</h2>
            <p class="mt-1 text-sm text-slate-500">መደብርዎን በመክፈት እቃዎችን መሸጥ ይጀምሩ</p>
        </div>

        <!-- Validation Errors Display -->
        @if ($errors->any())
            <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg text-sm">
                <p class="font-bold">እባክዎ የሚከተሉትን ስህተቶች ያርሙ፦</p>
                <ul class="mt-1 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('vendor.register.submit') }}" method="POST" class="space-y-5">
            @csrf
            
            <!-- Full Name / Store Name -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">ሙሉ ስም / የድርጅት ስም</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="እባክዎ ስምዎን ያስገቡ">
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">ኢሜይል (Email)</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="name@example.com">
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">የይለፍ ቃል (Password)</label>
                <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="••••••••">
            </div>

            <!-- Confirm Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">የይለፍ ቃል ማረጋገጫ (Confirm Password)</label>
                <input type="password" name="password_confirmation" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="••••••••">
            </div>

            <!-- Submit Button -->
            <button type="submit" class="mt-2 w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3.5 font-bold text-slate-950 transition hover:bg-amber-400">
                ተመዝገብ እና ወደ ክፍያ ሂድ 🚀
            </button>
        </form>

        <!-- Footer link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-slate-600">አካውንት አለዎት?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-700 hover:underline">ግባ (Login)</a>
            </p>
        </div>

    </div>
    </main>
    @include('layouts.storefront-footer')

</body>
</html>