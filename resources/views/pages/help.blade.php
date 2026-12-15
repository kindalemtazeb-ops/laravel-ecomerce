<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Help & Support') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <div class="mb-5">
            <x-back-button :fallback="route('home')" />
        </div>
        <div class="mb-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-800">{{ __('HabeshaCart Support Center') }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">{{ __('How can we help you?') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">
                {{ __('Whether you are shopping for products or setting up your HabeshaCart seller store, reach our marketplace administrator directly below.') }}
            </p>
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-12">
            {{-- Admin Profile Card & Direct Support Channels --}}
            <aside class="space-y-6 lg:col-span-5">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 bg-slate-950 p-5 text-white">
                        @if ($adminAvatar)
                            <div class="flex h-56 w-full items-center justify-center overflow-hidden rounded-xl bg-slate-900 p-2">
                                <img src="{{ $adminAvatar }}"
                                     alt="{{ $adminName }}"
                                     class="h-full w-full object-contain">
                            </div>
                        @else
                            <div class="flex h-56 w-full items-center justify-center rounded-xl bg-teal-800 text-5xl font-black tracking-tight text-amber-300" aria-hidden="true">
                                {{ $adminInitials }}
                            </div>
                        @endif

                        <div class="mt-4">
                            <span class="inline-flex items-center rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-amber-300">
                                {{ __('Support Lead') }}
                            </span>
                            <h2 class="mt-1.5 text-xl font-extrabold text-white">{{ $adminName }}</h2>
                            <p class="text-sm text-slate-300">{{ $adminTitle }}</p>
                        </div>
                    </div>

                    <div class="space-y-4 p-6">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Direct email') }}</p>
                            <a href="mailto:{{ $adminEmail }}" class="mt-1 block break-all text-sm font-bold text-indigo-700 hover:underline">
                                {{ $adminEmail }}
                            </a>
                        </div>

                        <a href="mailto:{{ $adminEmail }}"
                           class="flex w-full items-center justify-center gap-2 rounded-full border border-amber-400 bg-amber-300 px-4 py-3 text-sm font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            {{ __('Email admin directly') }}
                        </a>

                        @if ($supportPhone || $supportTelegramUrl || $supportWhatsappUrl)
                            <div class="border-t border-slate-200 pt-4">
                                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Other support channels') }}</p>
                                <div class="grid gap-2.5">
                                    @if ($supportPhone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-teal-700 hover:bg-teal-50">
                                            <span>{{ __('Call support') }}</span>
                                            <span class="font-mono text-xs text-teal-800">{{ $supportPhone }}</span>
                                        </a>
                                    @endif

                                    @if ($supportTelegramUrl)
                                        <a href="{{ $supportTelegramUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-600 hover:bg-sky-50">
                                            <span>{{ __('Telegram support') }}</span>
                                            <span class="text-xs font-bold text-sky-700">{{ __('Open chat') }} &rarr;</span>
                                        </a>
                                    @endif

                                    @if ($supportWhatsappUrl)
                                        <a href="{{ $supportWhatsappUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-emerald-600 hover:bg-emerald-50">
                                            <span>{{ __('WhatsApp support') }}</span>
                                            <span class="text-xs font-bold text-emerald-700">{{ __('Message us') }} &rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-extrabold text-slate-950">{{ __('Quick self-service links') }}</h2>
                    <ul class="mt-3 grid gap-2.5 text-sm">
                        <li>
                            <a href="{{ route('track-order.index') }}" class="font-semibold text-indigo-700 hover:underline">
                                {{ __('Track an order') }} &rarr;
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('vendor.register') }}" class="font-semibold text-indigo-700 hover:underline">
                                {{ __('Sell on HabeshaCart') }} &rarr;
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('contact') }}" class="font-semibold text-indigo-700 hover:underline">
                                {{ __('Contact us') }} &rarr;
                            </a>
                        </li>
                    </ul>
                </section>
            </aside>

            {{-- Quick Support Message Form --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 lg:col-span-7">
                <h2 class="text-xl font-extrabold text-slate-950">{{ __('Send a support message') }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ __('Describe your question or issue and we will send it straight to our administrator inbox.') }}
                </p>

                @if (session('success'))
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-bold">{{ __('Please fix the highlighted fields:') }}</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('help.send') }}" class="mt-6 grid gap-4">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="help-name" class="block text-sm font-semibold text-slate-800">{{ __('Your name') }}</label>
                            <input id="help-name"
                                   name="name"
                                   type="text"
                                   value="{{ old('name', $defaultName) }}"
                                   required
                                   maxlength="255"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                            @error('name')
                                <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="help-email" class="block text-sm font-semibold text-slate-800">{{ __('Your email') }}</label>
                            <input id="help-email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email', $defaultEmail) }}"
                                   required
                                   maxlength="255"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                            @error('email')
                                <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="help-account-type" class="block text-sm font-semibold text-slate-800">{{ __('I am a') }}</label>
                            <select id="help-account-type"
                                    name="account_type"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                                @php($selectedType = old('account_type', $defaultAccountType))
                                <option value="customer" @selected($selectedType === 'customer')>{{ __('Customer / Shopper') }}</option>
                                <option value="vendor" @selected($selectedType === 'vendor')>{{ __('Vendor / Seller') }}</option>
                                <option value="visitor" @selected($selectedType === 'visitor')>{{ __('Visitor') }}</option>
                            </select>
                            @error('account_type')
                                <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="help-subject" class="block text-sm font-semibold text-slate-800">{{ __('Subject') }}</label>
                            <input id="help-subject"
                                   name="subject"
                                   type="text"
                                   value="{{ old('subject') }}"
                                   required
                                   maxlength="160"
                                   placeholder="{{ __('e.g. Vendor verification or order question') }}"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                            @error('subject')
                                <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="help-message" class="block text-sm font-semibold text-slate-800">{{ __('Message') }}</label>
                        <textarea id="help-message"
                                  name="message"
                                  rows="5"
                                  required
                                  minlength="10"
                                  maxlength="3000"
                                  placeholder="{{ __('Tell us how we can help you...') }}"
                                  class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="w-full rounded-full border border-amber-400 bg-amber-300 px-6 py-3 text-sm font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 sm:w-auto">
                            {{ __('Send support message') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>