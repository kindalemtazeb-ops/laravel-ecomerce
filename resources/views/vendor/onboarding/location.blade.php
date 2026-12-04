@extends('vendor.onboarding.layout', ['progress' => 25, 'showExit' => true, 'stepForm' => 'wizard-step-form'])

@section('content')
    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Step 1 of 3</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950">Where is your business or residence located?</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Choose the country where you operate. This helps us tailor your seller setup guide.</p>
        </div>

        <form id="wizard-step-form" method="POST" action="{{ route('vendor.onboarding.location.save') }}" class="grid gap-5">
            @csrf
            <div>
                <label for="country" class="block text-sm font-semibold text-slate-800">Country</label>
                <input id="country" name="country" type="text" list="vendor-countries" value="{{ is_string(old('country')) ? old('country') : $country }}"
                    autocomplete="country-name" required class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <datalist id="vendor-countries">
                    @foreach ($countries as $countryOption)
                        <option value="{{ $countryOption }}">
                    @endforeach
                </datalist>
                <p class="mt-1 text-xs text-slate-500">Start typing to search the country list. Ethiopia is selected by default.</p>
                @error('country')
                    <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('vendor.onboarding.agreement') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">Next</button>
            </div>
        </form>
    </div>
@endsection
