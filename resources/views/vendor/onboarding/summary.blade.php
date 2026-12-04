@extends('vendor.onboarding.layout', ['progress' => 100, 'showExit' => true])

@section('content')
    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Your seller setup guide</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950">Preparing your HabeshaCart seller setup guide...</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Your answers are saved. Here is a summary and a checklist to help you get ready to sell.</p>
        </div>

        <dl class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-semibold text-slate-500">Business or residence country</dt>
                <dd class="mt-1 font-bold text-slate-900">{{ $country }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-slate-500">Business type</dt>
                <dd class="mt-1 font-bold text-slate-900">{{ $businessType }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-semibold text-slate-500">Planned products</dt>
                <dd class="mt-1 font-bold text-slate-900">{{ implode(', ', $selectedProductTypes) }}</dd>
            </div>
        </dl>

        <div>
            <h2 class="text-lg font-extrabold text-slate-950">Account setup — What you'll need</h2>
            <p class="mt-1 text-sm text-slate-600">Gather these items for your HabeshaCart seller application in Ethiopia.</p>
            <ul class="mt-3 grid gap-3 text-sm leading-6 text-slate-700">
                <li class="flex gap-3 rounded-lg border border-slate-200 p-3">
                    <span class="font-black text-emerald-700" aria-hidden="true">✓</span>
                    <span><strong>Valid identification:</strong> Kebele ID, Fayda ID, or passport.</span>
                </li>
                <li class="flex gap-3 rounded-lg border border-slate-200 p-3">
                    <span class="font-black text-emerald-700" aria-hidden="true">✓</span>
                    <span><strong>Payment details:</strong> a bank account or mobile money details for your business.</span>
                </li>
                <li class="flex gap-3 rounded-lg border border-slate-200 p-3">
                    <span class="font-black text-emerald-700" aria-hidden="true">✓</span>
                    <span><strong>Subscription payment readiness:</strong> Telebirr, Chapa, or CBE Birr for the 500 ETB vendor subscription.</span>
                </li>
                <li class="flex gap-3 rounded-lg border border-slate-200 p-3">
                    <span class="font-black text-emerald-700" aria-hidden="true">✓</span>
                    <span><strong>Active mobile phone:</strong> keep the verified number available for important seller updates.</span>
                </li>
            </ul>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-between">
            <a href="{{ route('vendor.onboarding.product-types') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
            <form method="POST" action="{{ route('vendor.onboarding.complete') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 sm:w-auto">
                    Continue to account setup
                </button>
            </form>
        </div>
    </div>
@endsection
