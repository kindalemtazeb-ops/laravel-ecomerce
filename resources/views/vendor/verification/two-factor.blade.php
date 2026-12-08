<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">{{ __('Step 2 of 2') }}</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-950">{{ __('Enroll a 2-Step Verification authenticator') }}</h1>
        <p class="mt-2 text-sm leading-5 text-slate-600">{{ __('Choose how you’ll confirm this account. You’ll verify your choice before continuing.') }}</p>
    </div>

    @error('method')
        <p class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('vendor.verification.two-factor.choose') }}" class="grid gap-3">
        @csrf
        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 hover:border-amber-400 hover:bg-amber-50">
            <input type="radio" name="method" value="mobile" required class="mt-1 border-slate-300 text-amber-500 focus:ring-amber-400">
            <span>
                <span class="block font-bold text-slate-900">{{ __('Use your mobile number') }}</span>
                <span class="mt-1 block text-sm text-slate-600">{{ __('Receive a one-time security code at your verified number.') }}</span>
            </span>
        </label>
        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 hover:border-amber-400 hover:bg-amber-50">
            <input type="radio" name="method" value="authenticator" required class="mt-1 border-slate-300 text-amber-500 focus:ring-amber-400">
            <span>
                <span class="block font-bold text-slate-900">{{ __('Use an authenticator app') }}</span>
                <span class="mt-1 block text-sm text-slate-600">{{ __('Set up Google Authenticator, Authy, or another TOTP app.') }}</span>
            </span>
        </label>
        <button type="submit" class="mt-2 w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Continue') }}
        </button>
    </form>
</x-guest-layout>
