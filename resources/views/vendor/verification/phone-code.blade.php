<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">{{ __('Phone verification') }}</p>
                <h1 class="mt-1 text-xl font-extrabold text-slate-950">{{ __('Verify mobile number') }}</h1>
            </div>
            <a href="{{ route('home') }}" onclick="document.body.classList.remove('overflow-hidden')" class="group -mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('Close') }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </a>
        </div>
        <p class="mt-2 text-sm leading-5 text-slate-600">
            {{ __('Enter the 6-digit code sent to') }} <strong class="text-slate-800">{{ $phone }}</strong>
            @if (! empty($email) && ($channel ?? 'both') !== 'sms')
                {{ __('and') }} <strong class="text-slate-800">{{ $email }}</strong>
            @endif.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('vendor.verification.phone-code.verify') }}" class="grid gap-4" data-verify-form>
        @csrf
        <div>
            <label for="code" class="block text-sm font-semibold text-slate-800">{{ __('Enter OTP') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="12" required autofocus
                   class="mt-1 block w-full rounded-lg border-slate-300 text-center text-lg tracking-[0.3em] shadow-sm focus:border-amber-400 focus:ring-amber-400">
            @error('code')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" data-verify-submit class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 disabled:opacity-60">
            {{ __('Verify mobile number') }}
        </button>
    </form>

    <div class="mt-5 flex items-center justify-between gap-4 text-sm">
        <a href="{{ route('vendor.verification.phone') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Change number') }}</a>
        <form method="POST" action="{{ route('vendor.verification.phone.resend') }}">
            @csrf
            <button type="submit" class="font-semibold text-indigo-700 hover:underline">{{ __('Resend code') }}</button>
        </form>
    </div>

    <script>
        (function () {
            document.body.classList.remove('overflow-hidden');
            var form = document.querySelector('[data-verify-form]');
            var btn = document.querySelector('[data-verify-submit]');
            if (form && btn) {
                var defaultText = btn.textContent;
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    btn.textContent = @json(__('Verifying...'));
                });
                window.addEventListener('pageshow', function () {
                    btn.disabled = false;
                    btn.textContent = defaultText;
                    document.body.classList.remove('overflow-hidden');
                });
            }
        })();
    </script>
</x-guest-layout>
