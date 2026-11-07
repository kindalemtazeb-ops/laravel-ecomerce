<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Sign in') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Welcome back to HabeshaCart.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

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
            <x-primary-button class="w-full">
                {{ __('Sign in') }}
            </x-primary-button>
            <p class="text-center text-sm text-slate-600">
                {{ __('New to HabeshaCart?') }}
                <a href="{{ route('register') }}" class="font-bold text-indigo-700 hover:underline">{{ __('Create your account') }}</a>
            </p>
        </div>
    </form>
</x-guest-layout>
