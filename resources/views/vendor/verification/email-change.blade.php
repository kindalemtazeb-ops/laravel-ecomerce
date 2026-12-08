<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 2, 'isApproved' => false])

    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Change your email') }}</h1>
        <p class="mt-1 text-sm leading-5 text-slate-600">{{ __('We’ll send a new security code to the updated address.') }}</p>
    </div>

    <form method="POST" action="{{ route('vendor.verification.email.change.update') }}" class="grid gap-4">
        @csrf
        @method('PATCH')
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-800">{{ __('Email address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
            @error('email')
                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Update email and resend code') }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('vendor.verification.email') }}" class="font-semibold text-indigo-700 hover:underline">{{ __('Back to email verification') }}</a>
    </p>
</x-guest-layout>
