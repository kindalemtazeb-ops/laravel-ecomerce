@extends('vendor.onboarding.layout', ['progress' => 50, 'showExit' => true, 'stepForm' => 'wizard-step-form'])

@section('content')
    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Step 2 of 3</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950">What type of business are you?</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Choose the option that best describes your seller account.</p>
        </div>

        <form id="wizard-step-form" method="POST" action="{{ route('vendor.onboarding.business-type.save') }}" class="grid gap-5">
            @csrf
            <fieldset class="grid gap-3">
                <legend class="sr-only">Business type</legend>
                @foreach ($businessTypes as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                        <input type="radio" name="business_type" value="{{ $value }}" required
                            @checked(old('business_type', $businessType) === $value)
                            class="mt-1 border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm font-semibold leading-6 text-slate-800">{{ $label }}</span>
                    </label>
                @endforeach
                @error('business_type')
                    <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('vendor.onboarding.location') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">Next</button>
            </div>
        </form>
    </div>
@endsection
