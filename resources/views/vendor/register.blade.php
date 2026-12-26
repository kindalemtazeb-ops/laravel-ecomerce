<x-guest-layout>
    @include('vendor.partials.onboarding-progress', ['currentStep' => 1, 'isApproved' => false])

    <div class="relative mb-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-extrabold text-slate-950">{{ __('Create your seller account') }}</h1>
            <a href="{{ route('home') }}" class="group -mr-2 flex h-8 w-8 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('Close and return to home') }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </a>
        </div>
        <p class="mt-1 text-sm leading-5 text-slate-600">{{ __('Tell us who you are, then complete a quick security check.') }}</p>
        <div class="mt-2">
            <x-back-button :fallback="route('home')" variant="minimal" />
        </div>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-bold">{{ __('Please review the highlighted fields.') }}</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('vendor.register.submit') }}" method="POST" class="grid gap-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-800">{{ __('Your name') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required
                   class="mt-1 block w-full rounded-lg shadow-sm focus:border-amber-400 focus:ring-amber-400 {{ $errors->has('name') ? 'border-red-400' : 'border-slate-300' }}">
            @error('name')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-800">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg shadow-sm focus:border-amber-400 focus:ring-amber-400 {{ $errors->has('email') ? 'border-red-400' : 'border-slate-300' }}">
            @error('email')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
            @if (session('vendor_existing_login_url'))
                <p class="mt-1.5 text-sm">
                    <a href="{{ session('vendor_existing_login_url') }}" class="font-bold text-indigo-700 underline hover:text-indigo-900">
                        {{ __('Account exists — Sign in to continue verification') }}
                    </a>
                </p>
            @endif
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-800">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" minlength="6" autocomplete="new-password" required
                   class="mt-1 block w-full rounded-lg shadow-sm focus:border-amber-400 focus:ring-amber-400 {{ $errors->has('password') ? 'border-red-400' : 'border-slate-300' }}">
            <p class="mt-1 text-xs text-slate-500">{{ __('Passwords must be at least 6 characters.') }}</p>
            @error('password')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">{{ __('Re-enter password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="6" autocomplete="new-password" required
                   class="mt-1 block w-full rounded-lg shadow-sm focus:border-amber-400 focus:ring-amber-400 {{ $errors->has('password_confirmation') || $errors->has('password') ? 'border-red-400' : 'border-slate-300' }}">
            @error('password_confirmation')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <section class="rounded-xl border border-amber-200 bg-amber-50 p-4" aria-labelledby="security-puzzle-title">
            <div class="mb-3">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-800">{{ __('Security verification') }}</p>
                <h2 id="security-puzzle-title" class="mt-1 font-bold text-slate-950">{{ __('Solve this puzzle to protect your account') }}</h2>
                <p id="security-puzzle-instructions" class="mt-1 text-sm text-slate-600">
                    {{ __('Use the arrows to match the target number:') }} <strong id="security-puzzle-target" class="text-slate-950">{{ $targetNumber }}</strong>
                </p>
            </div>

            <div data-vendor-security-puzzle class="flex items-center justify-center gap-3">
                <button type="button" data-security-step="-1" aria-label="{{ __('Decrease selected number') }}"
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-xl font-bold text-slate-800 shadow-sm transition hover:border-amber-500 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    &larr;
                </button>
                <div>
                    <label for="security_answer" class="sr-only">{{ __('Selected number') }}</label>
                    <input id="security_answer" name="security_answer" type="number" min="1" max="9" step="1" inputmode="numeric"
                           value="{{ old('security_answer', $startingNumber) }}" required
                           aria-describedby="security-puzzle-instructions"
                           class="h-11 w-20 rounded-lg border-slate-300 text-center text-lg font-bold shadow-sm focus:border-amber-400 focus:ring-amber-400">
                </div>
                <button type="button" data-security-step="1" aria-label="{{ __('Increase selected number') }}"
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-xl font-bold text-slate-800 shadow-sm transition hover:border-amber-500 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    &rarr;
                </button>
            </div>
            @error('security_answer')
                <p class="mt-2 text-center text-sm font-semibold text-red-700">{{ $message }}</p>
            @enderror
        </section>

        <button type="submit"
                class="mt-1 w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
            {{ __('Create account and continue') }}
        </button>
    </form>

    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200"></div>
        </div>
        <div class="relative flex justify-center text-xs font-semibold uppercase tracking-wider">
            <span class="bg-white px-3 text-slate-500">{{ __('Or continue with') }}</span>
        </div>
    </div>

    <div class="grid gap-3">
        <a href="{{ route('social.redirect', ['provider' => 'google', 'intent' => 'vendor', 'return' => 'vendor.register']) }}"
           class="flex w-full items-center justify-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-400">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-9.37z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.11-6.7-4.94H1.22v3.1C3.19 21.31 7.28 24 12 24z"/>
                <path fill="#FBBC05" d="M5.3 14.29A7.19 7.19 0 0 1 4.92 12c0-.79.14-1.56.38-2.29V6.61H1.22A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.22 5.39l4.08-3.1z"/>
                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0 7.28 0 3.19 2.69 1.22 6.61l4.08 3.1c.94-2.83 3.58-4.94 6.7-4.94z"/>
            </svg>
            <span>{{ __('Continue with Google') }}</span>
        </a>

        <a href="{{ route('social.redirect', ['provider' => 'facebook', 'intent' => 'vendor', 'return' => 'vendor.register']) }}"
           class="flex w-full items-center justify-center gap-2.5 rounded-lg bg-[#1877F2] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#166FE5] focus:outline-none focus:ring-2 focus:ring-amber-400">
            <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/>
            </svg>
            <span>{{ __('Continue with Facebook') }}</span>
        </a>
    </div>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('Already have an account?') }}
        <a href="{{ route('login', ['intent' => 'vendor']) }}" class="font-bold text-indigo-700 hover:underline">{{ __('Sign in') }}</a>
    </p>
</x-guest-layout>
