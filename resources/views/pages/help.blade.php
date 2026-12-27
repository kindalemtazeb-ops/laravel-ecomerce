<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Help & Support') }} - HabeshaCart</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('habeshacart_theme');
                var isDark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    @include('layouts.storefront-header')

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <div class="mb-5">
            <x-back-button :fallback="route('home')" />
        </div>

        <div class="mb-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-800 dark:text-teal-400">{{ __('HabeshaCart Support Center') }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl dark:text-white">{{ __('How can we help you?') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base dark:text-slate-300">
                {{ __('Whether you are shopping for products or setting up your HabeshaCart seller store, reach our marketplace administrator directly below.') }}
            </p>
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-12">
            {{-- Admin Profile Card & Direct Support Channels --}}
            <aside class="space-y-6 lg:sticky lg:top-24 lg:col-span-5 lg:self-start">
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm dark:border-slate-700/80 dark:bg-slate-900">
                    <div class="overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                        @if ($adminAvatar)
                            <img src="{{ $adminAvatar }}"
                                 alt="{{ $adminName }}"
                                 class="aspect-[4/3] w-full rounded-xl object-cover object-top">
                        @else
                            <div class="flex aspect-[4/3] w-full items-center justify-center rounded-xl bg-teal-800 text-5xl font-black tracking-tight text-amber-300" aria-hidden="true">
                                {{ $adminInitials }}
                            </div>
                        @endif
                    </div>

                    <div class="mt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                {{ __('Verified Marketplace Support') }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-900 dark:bg-amber-900/40 dark:text-amber-200">
                                {{ __('Support Lead') }}
                            </span>
                        </div>
                        <h2 class="mt-2.5 text-xl font-extrabold text-slate-950 dark:text-white">{{ $adminName }}</h2>
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ $adminTitle }}</p>
                    </div>

                    <div class="mt-5 space-y-4 border-t border-slate-200 pt-5 dark:border-slate-700">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/70">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Direct email') }}</p>
                            <a href="mailto:{{ $adminEmail }}" class="mt-1 block break-all text-sm font-bold text-teal-800 hover:underline dark:text-teal-300">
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
                            <div class="border-t border-slate-200 pt-4 dark:border-slate-700">
                                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Other support channels') }}</p>
                                <div class="grid gap-2.5">
                                    @if ($supportPhone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-teal-700 hover:bg-teal-50 dark:border-slate-700 dark:text-slate-200 dark:hover:border-teal-500 dark:hover:bg-teal-950/40">
                                            <span>{{ __('Call support') }}</span>
                                            <span class="font-mono text-xs text-teal-800 dark:text-teal-300">{{ $supportPhone }}</span>
                                        </a>
                                    @endif

                                    @if ($supportTelegramUrl)
                                        <a href="{{ $supportTelegramUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-600 hover:bg-sky-50 dark:border-slate-700 dark:text-slate-200 dark:hover:border-sky-500 dark:hover:bg-sky-950/40">
                                            <span>{{ __('Telegram support') }}</span>
                                            <span class="text-xs font-bold text-sky-700 dark:text-sky-300">{{ __('Open chat') }} &rarr;</span>
                                        </a>
                                    @endif

                                    @if ($supportWhatsappUrl)
                                        <a href="{{ $supportWhatsappUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-emerald-600 hover:bg-emerald-50 dark:border-slate-700 dark:text-slate-200 dark:hover:border-emerald-500 dark:hover:bg-emerald-950/40">
                                            <span>{{ __('WhatsApp support') }}</span>
                                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">{{ __('Message us') }} &rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm dark:border-slate-700/80 dark:bg-slate-900">
                    <h2 class="text-base font-extrabold text-slate-950 dark:text-white">{{ __('Quick self-service links') }}</h2>
                    <ul class="mt-3 grid gap-2.5 text-sm">
                        <li>
                            <a href="{{ route('track-order.index') }}" class="font-semibold text-teal-800 hover:underline dark:text-teal-300">
                                {{ __('Track an order') }} &rarr;
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('vendor.register') }}" class="font-semibold text-teal-800 hover:underline dark:text-teal-300">
                                {{ __('Sell on HabeshaCart') }} &rarr;
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('contact') }}" class="font-semibold text-teal-800 hover:underline dark:text-teal-300">
                                {{ __('Contact us') }} &rarr;
                            </a>
                        </li>
                    </ul>
                </section>
            </aside>

            {{-- Quick Support Message Form --}}
            <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8 lg:col-span-7 dark:border-slate-700/80 dark:bg-slate-900">
                <h2 class="text-xl font-extrabold text-slate-950 dark:text-white">{{ __('Send a support message') }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Describe your question or issue and we will send it straight to our administrator inbox.') }}
                </p>

                @if (session('success'))
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200" role="status">
                        <p>{{ session('success') }}</p>
                        @if (session('support_ticket_id'))
                            <p class="mt-1 text-xs font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-300">
                                {{ __('Ticket reference:') }} #HC-SUP-{{ str_pad((string) session('support_ticket_id'), 4, '0', STR_PAD_LEFT) }}
                            </p>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200" role="alert">
                        <p class="font-bold">{{ __('Please fix the highlighted fields:') }}</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-5">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Quick topics') }}</p>
                    <div class="flex flex-wrap gap-2" data-help-topic-chips>
                        @foreach ([__('500 ETB Payment'), __('OTP / Account'), __('Order Tracking'), __('Store Approval')] as $topic)
                            <button type="button"
                                    data-topic="{{ $topic }}"
                                    class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-teal-600 hover:bg-teal-50 hover:text-teal-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-teal-400 dark:hover:bg-teal-950/50">
                                {{ $topic }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('help.send') }}" class="mt-5 grid gap-4">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="help-name" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('Your name') }}</label>
                            <input id="help-name"
                                   name="name"
                                   type="text"
                                   value="{{ old('name') }}"
                                   placeholder="{{ __('Enter your full name') }}"
                                   required
                                   maxlength="255"
                                   class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-400">
                            @error('name')
                                <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="help-email" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('Your email') }}</label>
                            <input id="help-email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email') }}"
                                   placeholder="{{ __('you@example.com') }}"
                                   required
                                   maxlength="255"
                                   class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-400">
                            @error('email')
                                <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="help-account-type" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('I am a') }}</label>
                            <select id="help-account-type"
                                    name="account_type"
                                    class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                @php($selectedType = old('account_type', $defaultAccountType))
                                <option value="customer" @selected($selectedType === 'customer')>{{ __('Customer / Shopper') }}</option>
                                <option value="vendor" @selected($selectedType === 'vendor')>{{ __('Vendor / Seller') }}</option>
                                <option value="visitor" @selected($selectedType === 'visitor')>{{ __('Visitor') }}</option>
                            </select>
                            @error('account_type')
                                <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="help-subject" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('Subject') }}</label>
                            <input id="help-subject"
                                   name="subject"
                                   type="text"
                                   value="{{ old('subject') }}"
                                   required
                                   maxlength="160"
                                   placeholder="{{ __('e.g. Vendor verification or order question') }}"
                                   class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-400">
                            @error('subject')
                                <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="help-message" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('Message') }}</label>
                        <textarea id="help-message"
                                  name="message"
                                  rows="5"
                                  required
                                  minlength="10"
                                  maxlength="3000"
                                  placeholder="{{ __('Tell us how we can help you...') }}"
                                  class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-amber-400 focus:ring-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-400">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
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

        {{-- Quick Answers FAQ Accordion --}}
        <section class="mt-10 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-700/80 dark:bg-slate-900" aria-labelledby="help-faq-title">
            <h2 id="help-faq-title" class="text-xl font-extrabold text-slate-950 dark:text-white">{{ __('Quick Answers') }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Common questions from HabeshaCart shoppers and sellers.') }}</p>

            <div class="mt-5 divide-y divide-slate-200 dark:divide-slate-700">
                <details class="group py-3.5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-slate-900 dark:text-white">
                        <span>{{ __('How do I pay the 500 ETB monthly seller subscription?') }}</span>
                        <span class="text-lg font-normal text-slate-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        {{ __('Select Telebirr, CBE Birr, or Chapa in Seller Setup. For Telebirr or CBE Birr, upload your payment screenshot on the payment screen; for Chapa, complete direct checkout without a screenshot.') }}
                    </p>
                </details>

                <details class="group py-3.5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-slate-900 dark:text-white">
                        <span>{{ __('Why did I not receive my email or mobile OTP code?') }}</span>
                        <span class="text-lg font-normal text-slate-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        {{ __('Check your spam folder or click Resend code on the verification page. You can also switch between SMS and email delivery for phone verification.') }}
                    </p>
                </details>

                <details class="group py-3.5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-slate-900 dark:text-white">
                        <span>{{ __('How can I track my order or verify Telebirr/CBE payment?') }}</span>
                        <span class="text-lg font-normal text-slate-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        {{ __('Visit Track an order in the top bar and enter your tracking number (HC-...) to see payment verification and live delivery updates.') }}
                    </p>
                </details>

                <details class="group py-3.5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-slate-900 dark:text-white">
                        <span>{{ __('How long does seller store approval take?') }}</span>
                        <span class="text-lg font-normal text-slate-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        {{ __('Once your 500 ETB subscription proof is submitted, our administrator reviews it shortly. Approved sellers can publish and edit products immediately.') }}
                    </p>
                </details>
            </div>
        </section>
    </main>

    @include('layouts.storefront-footer')

    <script>
        (function () {
            var chips = document.querySelectorAll('[data-help-topic-chips] [data-topic]');
            var subjectInput = document.getElementById('help-subject');
            if (!chips.length || !subjectInput) return;

            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    subjectInput.value = chip.getAttribute('data-topic') || '';
                    subjectInput.focus();
                });
            });
        })();
    </script>
</body>
</html>