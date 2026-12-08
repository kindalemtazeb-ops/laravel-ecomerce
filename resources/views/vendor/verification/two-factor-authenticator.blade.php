<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Set up your authenticator app') }}</h1>
        <p class="mt-2 text-sm leading-5 text-slate-600">{{ __('Add this account in your authenticator app using the setup key, then enter its current 6-digit code.') }}</p>
    </div>

    <div class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">{{ __('Setup key') }}</p>
        <code class="mt-2 block break-all text-base font-bold tracking-widest text-slate-900">{{ $secret }}</code>
        <a href="{{ $authenticatorUri }}" class="mt-3 inline-block text-sm font-semibold text-indigo-700 underline">{{ __('Open in authenticator app') }}</a>
        <p class="mt-2 text-xs leading-5 text-slate-500">{{ __('Keep this key private. It can generate codes for your account.') }}</p>
    </div>

    <form method="POST" action="{{ route('vendor.verification.authenticator.verify') }}" class="grid gap-4">
        @csrf
        <div>
            <label for="code" class="block text-sm font-semibold text-slate-800">{{ __('Enter authenticator code') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]{6}" maxlength="6" required autofocus
                   class="mt-1 block w-full rounded-lg border-slate-300 text-center text-lg tracking-[0.3em] shadow-sm focus:border-amber-400 focus:ring-amber-400">
            @error('code')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Verify authenticator') }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('vendor.verification.two-factor') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Choose a different method') }}</a>
    </p>
</x-guest-layout>
