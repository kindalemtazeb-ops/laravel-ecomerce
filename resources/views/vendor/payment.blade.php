<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Subscription Payment</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900">

    @include('layouts.storefront-header')

    <main class="mx-auto flex w-full max-w-7xl flex-1 items-center justify-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="mb-4 text-center text-2xl font-black text-slate-950">💳 የነጋዴነት ክፍያ መፈጸሚያ</h2>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded mb-4 text-sm">
                {{ session('success') }}
                </div>
        @endif

        <p class="mb-6 text-center text-sm leading-6 text-slate-600">
            በዌብሳይቱ ላይ እቃ ለመለጠፍ የወር ክፍያ <strong>500 ETB</strong> በሚከተለው የቴሌብር አካውንት ይክፈሉ። የትራንዛክሽን ቁጥሩን ካስገቡ በኋላ አድሚኑ እስኪያጸድቅ በዳሽቦርዱ ላይ ይጠብቁ።
        </p>

        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
            <p class="mb-1 font-bold text-amber-950">📌 የቴሌብር ክፍያ መረጃ፦</p>
            <p>👤 <strong>ስም:</strong> Kindalem Tazeb Belete</p>
            <p>📞 <strong>ስልክ/ቴሌብር:</strong> 0919967772</p>
        </div>

        <form action="{{ route('vendor.payment.submit') }}" method="POST" class="grid gap-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700">የቴሌብር ትራንዛክሽን ቁጥር (Transaction ID)</label>
                <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" required placeholder="e.g. TXN98765432" class="mt-1 w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('transaction_id')
                    <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 py-3 font-bold text-slate-950 transition hover:bg-amber-400">
                የክፍያ ማረጋገጫ ላክ (Submit for Approval)
            </button>
        </form>
    </div>
    </main>
    @include('layouts.storefront-footer')

</body>
</html>