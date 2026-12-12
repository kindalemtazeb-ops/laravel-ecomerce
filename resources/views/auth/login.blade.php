<x-guest-layout>
    <div class="relative mb-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-extrabold text-slate-950">{{ __('Sign in') }}</h1>
            <a href="{{ route('home') }}" class="group -mr-2 flex h-8 w-8 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="Close and return to home">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </a>
        </div>
        <p class="mt-1 text-sm text-slate-600">{{ __('Welcome back to HabeshaCart.') }}</p>
        <div class="mt-2">
            <a href="{{ route('home') }}" class="inline-flex items-center text-xs font-semibold text-indigo-700 hover:underline">
                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
                Back to HabeshaCart
            </a>
        </div>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="mt-4 flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-amber-500 shadow-sm focus:ring-amber-400" name="remember">
                <span class="ms-2 text-sm text-slate-600">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-indigo-700 hover:underline" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <div class="mt-6 grid gap-4">
            <x-primary-button class="w-full justify-center">
                {{ __('Sign in') }}
            </x-primary-button>
        </div>
    </form>

    <!-- Or Divider -->
    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200"></div>
        </div>
        <div class="relative flex justify-center text-xs font-semibold uppercase tracking-wider">
            <span class="bg-white px-3 text-slate-500">{{ __('Or continue with') }}</span>
        </div>
    </div>

    <!-- Social Login Buttons -->
    <div class="grid gap-3">
        <a href="{{ route('social.redirect', ['provider' => 'google', 'intent' => request()->query('intent', 'customer'), 'return' => 'login']) }}"
           class="flex w-full items-center justify-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-400">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-9.37z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.11-6.7-4.94H1.22v3.1C3.19 21.31 7.28 24 12 24z"/>
                <path fill="#FBBC05" d="M5.3 14.29A7.19 7.19 0 0 1 4.92 12c0-.79.14-1.56.38-2.29V6.61H1.22A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.22 5.39l4.08-3.1z"/>
                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0 7.28 0 3.19 2.69 1.22 6.61l4.08 3.1c.94-2.83 3.58-4.94 6.7-4.94z"/>
            </svg>
            <span>{{ __('Continue with Google') }}</span>
        </a>

        <a href="{{ route('social.redirect', ['provider' => 'facebook', 'intent' => request()->query('intent', 'customer'), 'return' => 'login']) }}"
           class="flex w-full items-center justify-center gap-2.5 rounded-lg bg-[#1877F2] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#166FE5] focus:outline-none focus:ring-2 focus:ring-amber-400">
            <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/>
            </svg>
            <span>{{ __('Continue with Facebook') }}</span>
        </a>
    </div>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('New to HabeshaCart?') }}
        <a href="{{ request()->query('intent') === 'vendor' ? route('vendor.register') : route('register') }}" class="font-bold text-indigo-700 hover:underline">
            {{ request()->query('intent') === 'vendor' ? __('Create seller account') : __('Create your account') }}
        </a>
    </p>
</x-guest-layout>