<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-950">{{ __('Reset your password') }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-6 grid gap-4">
            <x-primary-button class="w-full">
                {{ __('Email Password Reset Link') }}
            </x-primary-button>
            <a href="{{ route('login') }}" class="text-center text-sm font-semibold text-indigo-700 hover:underline">{{ __('Back to sign in') }}</a>
        </div>
    </form>
</x-guest-layout>
