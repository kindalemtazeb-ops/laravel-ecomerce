@extends('vendor.onboarding.layout', ['progress' => 0])

@section('content')
    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">{{ __('HabeshaCart Seller Center') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold leading-tight text-slate-950 sm:text-3xl">{{ __('Welcome to HabeshaCart Seller Center!') }}</h1>
            <p class="mt-3 text-base leading-7 text-slate-600">{{ __('Let’s get you ready to sell. We’ll ask a few questions to prepare a setup guide for your business.') }}</p>
        </div>

        @if ($canResume)
            <div class="rounded-lg border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm leading-6 text-indigo-900">
                {{ __('Your answers are saved. Continue where you left off, or review and update them as you go.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('vendor.onboarding.start') }}" class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                {{ $canResume ? __('Resume setup') : __('Get started') }}
            </button>
            <p class="text-sm text-slate-500">{{ __('Your progress will be saved to your seller account.') }}</p>
        </form>
    </div>
@endsection
