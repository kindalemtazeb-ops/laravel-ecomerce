<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">{{ __('Step 1 of 2') }}</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-950">{{ __('Add mobile number') }}</h1>
        <p class="mt-2 text-sm leading-5 text-slate-600">{{ __('We’ll text a one-time code to verify this number. Your country code defaults to Ethiopia.') }}</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $countries = config('countries.dial_codes', []);
        $defaultCode = $phoneCountryCode ?? config('countries.default_dial_code', '+251');
        $selectedCode = old('country_code', $defaultCode);
    @endphp

    <form method="POST" action="{{ route('vendor.verification.phone.send') }}" class="grid gap-4">
        @csrf
        <div>
            <label for="country_code" class="block text-sm font-semibold text-slate-800">{{ __('Country code') }}</label>
            <select id="country_code" name="country_code" required
                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                @foreach ($countries as $country)
                    @php
                        $dialCode = $country['code'];
                        $label = "{$country['name']} ({$dialCode})";
                        $isSelected = ($selectedCode === $dialCode)
                            && ($dialCode !== '+251' || $country['name'] === 'Ethiopia');
                    @endphp
                    <option value="{{ $dialCode }}" @selected($isSelected)>{{ $label }}</option>
                @endforeach
            </select>
            @error('country_code')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="phone" class="block text-sm font-semibold text-slate-800">{{ __('Mobile number') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                   value="{{ old('phone', $phoneNumber) }}" placeholder="0919967772" maxlength="20" required
                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
            <p class="mt-1 text-xs text-slate-500">{{ __('Enter your local or international number (e.g. 0919967772 or +251919967772).') }}</p>
            @error('phone')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <fieldset class="grid gap-2">
            <legend class="block text-sm font-semibold text-slate-800">{{ __('OTP delivery channel') }}</legend>
            @php($selectedChannel = old('channel', 'both'))
            <div class="grid gap-2 sm:grid-cols-3">
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $selectedChannel === 'both' ? 'border-amber-400 bg-amber-50 text-slate-950' : 'border-slate-300 bg-white text-slate-700' }}">
                    <input type="radio" name="channel" value="both" @checked($selectedChannel === 'both') class="text-amber-500 focus:ring-amber-400">
                    <span>{{ __('Both Email & SMS (Recommended)') }}</span>
                </label>
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $selectedChannel === 'sms' ? 'border-amber-400 bg-amber-50 text-slate-950' : 'border-slate-300 bg-white text-slate-700' }}">
                    <input type="radio" name="channel" value="sms" @checked($selectedChannel === 'sms') class="text-amber-500 focus:ring-amber-400">
                    <span>{{ __('Mobile SMS only') }}</span>
                </label>
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $selectedChannel === 'email' ? 'border-amber-400 bg-amber-50 text-slate-950' : 'border-slate-300 bg-white text-slate-700' }}">
                    <input type="radio" name="channel" value="email" @checked($selectedChannel === 'email') class="text-amber-500 focus:ring-amber-400">
                    <span>{{ __('Email only') }}</span>
                </label>
            </div>
        </fieldset>
        <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Send verification code') }}
        </button>
    </form>
</x-guest-layout>