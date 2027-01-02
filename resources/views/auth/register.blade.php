<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Create your account') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Join HabeshaCart to shop and track your orders.') }}</p>
        <div class="mt-2">
            <x-back-button :fallback="route('home')" variant="minimal" />
        </div>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf
        @if (! empty($redirect))
            <input type="hidden" name="redirect" value="{{ $redirect }}">
        @endif

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 grid gap-4">
            <x-primary-button class="w-full justify-center">
                {{ __('Create account') }}
            </x-primary-button>
        </div>
    </form>

    <!-- Or Divider -->
    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200"></div>
        </div>
        <div class="relative flex justify-center text-xs font-semibold uppercase tracking-wider">
            <span class="bg-white px-3 text-slate-500">{{ __('Or sign up with') }}</span>
        </div>
    </div>

    <!-- Social Register Buttons -->
    <div class="grid gap-3">
        <a href="{{ route('social.redirect', ['provider' => 'google', 'intent' => 'customer', 'return' => 'register']) }}"
           data-no-pjax
           class="flex w-full items-center justify-center gap-3 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-9.37z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.11-6.7-4.94H1.22v3.1C3.19 21.31 7.28 24 12 24z"/>
                <path fill="#FBBC05" d="M5.3 14.29A7.19 7.19 0 0 1 4.92 12c0-.79.14-1.56.38-2.29V6.61H1.22A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.22 5.39l4.08-3.1z"/>
                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0 7.28 0 3.19 2.69 1.22 6.61l4.08 3.1c.94-2.83 3.58-4.94 6.7-4.94z"/>
            </svg>
            <span>{{ __('Continue with Google') }}</span>
        </a>
    </div>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('Already registered?') }}
        <a class="font-bold text-indigo-700 hover:underline" href="{{ route('login', ! empty($redirect) ? ['redirect' => $redirect] : []) }}">{{ __('Sign in') }}</a>
    </p>
</x-guest-layout>