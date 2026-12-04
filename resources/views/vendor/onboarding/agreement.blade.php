@extends('vendor.onboarding.layout', ['progress' => 0])

@section('content')
    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Before you begin</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950">Seller agreement</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">To sell on HabeshaCart, agree to provide accurate business and product information, follow applicable Ethiopian laws, and fulfill orders responsibly.</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-700">
            You are responsible for the authenticity, safety, and lawful sale of your products. HabeshaCart may review your seller profile, payment reference, and listings before approving seller tools.
            <a href="{{ route('terms') }}" class="font-semibold text-indigo-700 underline hover:text-indigo-900">Read the HabeshaCart terms</a>.
        </div>

        <form method="POST" action="{{ route('vendor.onboarding.agree') }}" class="grid gap-5 border-t border-slate-200 pt-5">
            @csrf
            <label for="agreement" class="flex items-start gap-3 text-sm leading-6 text-slate-700">
                <input id="agreement" name="agreement" type="checkbox" value="1" required
                    class="mt-1 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span>I have read and agree to the HabeshaCart seller requirements and terms.</span>
            </label>
            @error('agreement')
                <p class="-mt-3 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <a href="{{ route('vendor.onboarding.welcome') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                    Agree and continue
                </button>
            </div>
        </form>
    </div>
@endsection
