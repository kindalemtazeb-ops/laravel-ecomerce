<x-guest-layout>
    <div class="space-y-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">
                {{ __('Local development') }}
            </p>
            <h1 class="mt-1 text-xl font-bold text-slate-950">
                {{ __('Continue with :provider (Local Test Account)', ['provider' => $providerLabel]) }}
            </h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                @if ($providerConfigured)
                    {{ __('Choose a local test account below, or continue to :provider if your OAuth credentials are valid.', ['provider' => $providerLabel]) }}
                @else
                    {{ __('OAuth credentials are not configured. This local-only form creates or signs in to a HabeshaCart test account; it does not contact :provider.', ['provider' => $providerLabel]) }}
                @endif
            </p>
        </div>

        @if ($providerConfigured)
            <a href="{{ route('social.redirect', [
                'provider' => $provider,
                'intent' => $intent,
                'return' => $returnRoute,
                'use_provider' => '1',
            ]) }}"
                class="block rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-800 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                {{ __('Continue to :provider', ['provider' => $providerLabel]) }}
            </a>
        @endif

        @if ($intent === 'vendor')
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-950">
                {{ __('Seller accounts still need to complete phone verification, 2-step verification, and seller setup.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('social.local.create', ['provider' => $provider]) }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Name') }}</label>
                <input id="name" name="name" type="text" value="{{ is_string(old('name')) ? old('name') : '' }}" required maxlength="255"
                    autocomplete="name" autofocus
                    placeholder="{{ __('Enter your name') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Email address') }}</label>
                <input id="email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required maxlength="255"
                    autocomplete="email"
                    placeholder="{{ __('Enter your email address') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2">
                {{ __('Continue with :provider (Local Test Account)', ['provider' => $providerLabel]) }}
            </button>
        </form>

        <a href="{{ route($returnRoute) }}" class="block text-center text-sm font-semibold text-indigo-700 hover:underline">
            {{ __('Back to previous page') }}
        </a>
    </div>
</x-guest-layout>
