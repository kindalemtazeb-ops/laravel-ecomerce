<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8fafc">
    <title>Vendor payment - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl flex-col items-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="mb-4 flex w-full justify-end">
            @include('layouts.language-switcher')
        </div>
        <a href="{{ route('home') }}" class="mb-6 rounded text-2xl font-black tracking-tight text-slate-950 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="HabeshaCart home">
            HABESHA<span class="text-amber-500">CART</span>
        </a>

        <section class="w-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @include('vendor.partials.onboarding-progress', ['currentStep' => 3, 'isApproved' => false])

            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">Telebirr seller subscription</p>
                <h1 class="mt-1 text-2xl font-black text-slate-950">Complete your payment</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Pay the monthly seller subscription of <strong class="text-slate-950">500 ETB</strong> through Telebirr, then enter the transaction ID for admin review.
                </p>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-amber-950">Telebirr payment details</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-sm font-extrabold text-amber-900">500 ETB</span>
                </div>
                <p class="text-sm text-slate-700"><strong>Account name:</strong> Kindalem Tazeb Belete</p>
                <p class="text-sm text-slate-700"><strong>Telebirr number:</strong> 0919967772</p>
                <p class="mt-2 text-xs leading-5 text-slate-600">Keep your transaction receipt. HabeshaCart will review the reference before approving your seller account.</p>
            </div>

            <form action="{{ route('vendor.payment.submit') }}" method="POST" class="grid gap-4">
                @csrf
                <div>
                    <label for="transaction_id" class="block text-sm font-semibold text-slate-800">Telebirr transaction ID</label>
                    <input id="transaction_id" name="transaction_id" type="text" value="{{ old('transaction_id') }}" required
                           autocomplete="off" placeholder="e.g. TXN98765432"
                           class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                    @error('transaction_id')
                        <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                    Submit payment for approval
                </button>
            </form>

            <p class="mt-5 text-center text-xs leading-5 text-slate-500">
                Your transaction ID is used to verify this subscription payment. Do not share your Telebirr PIN or password.
            </p>
        </section>
    </main>
</body>
</html>
