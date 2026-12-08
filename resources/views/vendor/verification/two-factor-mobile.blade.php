<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Verify 2-Step Verification') }}</h1>
        <p class="mt-2 text-sm leading-5 text-slate-600">{{ __('Enter the 6-digit code sent to your verified number,') }} <strong class="text-slate-800">{{ $phone }}</strong>.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if ($showCodePreview && session('vendor_otp_preview'))
        <div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900" role="status">
            {{ __('Local SMS test code:') }} <strong class="font-mono tracking-widest">{{ session('vendor_otp_preview') }}</strong>
        </div>
    @endif

    <form method="POST" action="{{ route('vendor.verification.two-factor-mobile.verify') }}" class="grid gap-4">
        @csrf
        <div>
            <label for="code" class="block text-sm font-semibold text-slate-800">{{ __('Enter OTP') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]{6}" maxlength="6" required autofocus
                   class="mt-1 block w-full rounded-lg border-slate-300 text-center text-lg tracking-[0.3em] shadow-sm focus:border-amber-400 focus:ring-amber-400">
            @error('code')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Verify and continue') }}
        </button>
    </form>

    <div class="mt-5 flex items-center justify-between gap-4 text-sm">
        <a href="{{ route('vendor.verification.two-factor') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Change method') }}</a>
        <form method="POST" action="{{ route('vendor.verification.two-factor-mobile.resend') }}">
            @csrf
            <button type="submit" class="font-semibold text-indigo-700 hover:underline">{{ __('Resend code') }}</button>
        </form>
    </div>
</x-guest-layout>
