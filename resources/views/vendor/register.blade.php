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

        <!-- Session Error Display -->
        @if (session('error'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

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

        <!-- Or Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-xs font-semibold uppercase tracking-wider">
                <span class="bg-white px-3 text-slate-500">{{ __('Or continue with') }}</span>
            </div>
        </div>

        <!-- Social Auth Buttons -->
        <div class="grid gap-3">
            <a href="{{ route('social.redirect', 'google') }}"
               class="flex w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-9.37z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.11-6.7-4.94H1.22v3.1C3.19 21.31 7.28 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.3 14.29A7.19 7.19 0 0 1 4.92 12c0-.79.14-1.56.38-2.29V6.61H1.22A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.22 5.39l4.08-3.1z"/>
                    <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0 7.28 0 3.19 2.69 1.22 6.61l4.08 3.1c.94-2.83 3.58-4.94 6.7-4.94z"/>
                </svg>
                <span>{{ __('Continue with Google') }}</span>
            </a>

            <a href="{{ route('social.redirect', 'facebook') }}"
               class="flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#1877F2] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#166FE5] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/>
                </svg>
                <span>{{ __('Continue with Facebook') }}</span>
            </a>
        </div>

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