<x-guest-layout>
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-700" aria-hidden="true">
        ✉
    </div>

    <h1 class="mt-4 text-xl font-extrabold text-slate-950">{{ __('Verify your email address') }}</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">
        {{ __('We sent a six-digit verification code to the email address on your account:') }}
    </p>
    <p class="mt-3 break-all rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-900">
        {{ auth()->user()->email }}
    </p>
    <p class="mt-3 text-sm leading-6 text-slate-600">
        {{ __('Enter the code from your email to activate your account and continue shopping. The code expires in 10 minutes.') }}
    </p>

    @if (session('status') === 'verification-code-sent')
        <div class="mt-4 flex gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
            <span class="font-black" aria-hidden="true">✓</span>
            <p class="font-semibold">{{ __('A new verification code has been sent. Check your inbox and spam folder.') }}</p>
        </div>
    @endif

    @if (app()->environment('local') && config('mail.default') === 'log')
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">
            <p class="font-bold">{{ __('Running locally?') }}</p>
            <p>{{ __('The app is logging emails instead of delivering them. Find the verification code in storage/logs/laravel.log, or configure SMTP in your local environment to receive it by email.') }}</p>
        </div>
    @endif

    <div class="mt-6 grid gap-3">
        <form method="POST" action="{{ route('verification.code.verify') }}" class="space-y-3">
            @csrf
            @if (request()->query('redirect'))
                <input type="hidden" name="redirect" value="{{ request()->query('redirect') }}">
            @endif
            <label for="code" class="block text-sm font-bold text-slate-700">{{ __('Enter verification code') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-4 py-3 text-center text-lg font-bold tracking-[0.4em] text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   value="{{ old('code') }}">
            @error('code')
                <p class="text-sm font-semibold text-red-600" role="alert">{{ $message }}</p>
            @enderror
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                {{ __('Verify email and continue') }}
            </button>
        </form>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-800 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                {{ __('Resend verification code') }}
            </button>
        </form>

        <a href="{{ route('home') }}" class="inline-flex w-full items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-800 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ __('Back to the marketplace') }}
        </a>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="rounded text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {{ __('Sign out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
