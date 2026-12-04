@extends('vendor.onboarding.layout', ['progress' => 75, 'showExit' => true, 'stepForm' => 'wizard-step-form'])

@section('content')
    @php($checkedProductTypes = old('product_types', $selectedProductTypes))

    <div class="grid gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Step 3 of 3</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950">What products do you plan to sell?</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Select all that apply. Local crafts and generic products are welcome.</p>
        </div>

        <form id="wizard-step-form" method="POST" action="{{ route('vendor.onboarding.product-types.save') }}" class="grid gap-5">
            @csrf
            <fieldset class="grid gap-3">
                <legend class="sr-only">Planned product types</legend>
                @foreach ($productTypes as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                        <input type="checkbox" name="product_types[]" value="{{ $value }}"
                            @checked(is_array($checkedProductTypes) && in_array($value, $checkedProductTypes, true))
                            class="mt-1 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm font-semibold leading-6 text-slate-800">{{ $label }}</span>
                    </label>
                @endforeach
                @error('product_types')
                    <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
                @error('product_types.*')
                    <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('vendor.onboarding.business-type') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">Next</button>
            </div>
        </form>
    </div>
@endsection
