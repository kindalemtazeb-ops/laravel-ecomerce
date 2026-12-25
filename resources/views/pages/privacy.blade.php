<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Privacy policy') }} - HabeshaCart</title>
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
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-900 dark:text-slate-100">
    @include('layouts.storefront-header')

    @php
        $sections = [
            [
                'id' => 'section-collect',
                'num' => '01',
                'title' => __('Information We Collect'),
                'intro' => __('We collect only the information needed to operate a safe Ethiopian multi-vendor marketplace and fulfill orders accurately.'),
                'points' => [
                    __('Account details such as your full name, email address, and role (customer, vendor, or administrator).'),
                    __('International E.164 phone numbers and delivery details including country/region, city, sub-city, and street notes.'),
                    __('Order records, HC tracking numbers, and shipment status updates from checkout to delivery.'),
                    __('Vendor verification records including shop name, business documents, and product photos.'),
                    __('Telebirr and local bank payment proof screenshots and transaction references uploaded during checkout or subscription renewal.'),
                ],
            ],
            [
                'id' => 'section-use',
                'num' => '02',
                'title' => __('How We Use Information'),
                'intro' => __('Your data powers order fulfillment, transparent payment verification, and responsive customer and seller support.'),
                'points' => [
                    __('Verify Telebirr and bank transfer screenshots before approving orders and notifying sellers to pack and ship.'),
                    __('Prevent fraud, duplicate payment reference submissions, and unauthorized account activity.'),
                    __('Provide real-time delivery tracking updates and resolve inquiries submitted via Help & Support.'),
                    __('Manage 30-day vendor subscriptions, renewal approvals, and store publishing permissions.'),
                ],
            ],
            [
                'id' => 'section-protection',
                'num' => '03',
                'title' => __('Data Protection & Storage'),
                'intro' => __('HabeshaCart applies strict access controls so sensitive records are only visible to authorized personnel.'),
                'points' => [
                    __('Payment proof screenshots and verification documents are stored securely and restricted by role-based admin and scoped vendor access.'),
                    __('We never sell, rent, or trade your personal information to third-party advertisers or data brokers.'),
                    __('Passwords are encrypted, and session cookies are protected across storefront, vendor, and admin workspaces.'),
                ],
            ],
            [
                'id' => 'section-cookies',
                'num' => '04',
                'title' => __('Cookies, Locale & Theme Preferences'),
                'intro' => __('We use essential session cookies and browser storage to keep your shopping experience consistent.'),
                'points' => [
                    __('Session cookies preserve your authenticated login state and shopping cart items across page navigations.'),
                    __('Language selection (English, አማርኛ, Afaan Oromoo, ትግርኛ, العربية) and Light/Dark theme preferences are remembered across visits.'),
                ],
            ],
            [
                'id' => 'section-rights',
                'num' => '05',
                'title' => __('User Rights & Account Control'),
                'intro' => __('You remain in control of your personal profile and marketplace records.'),
                'points' => [
                    __('Update your account details, password, or store profile directly from your dashboard settings.'),
                    __('Request data corrections, payment proof removal after order completion, or account deletion anytime through our Help or Contact pages.'),
                ],
            ],
            [
                'id' => 'section-contact',
                'num' => '06',
                'title' => __('Policy Updates & Contact'),
                'intro' => __('We may update this Privacy Policy as HabeshaCart introduces new payment, logistics, or seller features.'),
                'points' => [
                    __('Material updates are reflected by the "Last updated" date at the top of this page.'),
                    __('For privacy questions or data requests, reach our operations team via the Help & Support desk or Contact page.'),
                ],
            ],
        ];
    @endphp

    <main class="w-full flex-1 pb-12">
        <!-- Compact Dark-Emerald Header Band -->
        <section class="w-full bg-gradient-to-r from-[#071f1a] via-[#0d3b32] to-[#134e44] text-white shadow-md">
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-back-button :fallback="route('home')" />
                    <span class="rounded-full border border-amber-300/45 bg-slate-950/35 px-3 py-1 text-[11px] font-extrabold uppercase tracking-[0.14em] text-amber-300">
                        {{ __('Last updated: December 2026') }}
                    </span>
                </div>
                <h1 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">{{ __('Privacy policy') }}</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-white/90 sm:text-base">
                    {{ __('HabeshaCart works to protect your information. We do not share your personal information with third parties.') }}
                </p>
            </div>
        </section>

        <!-- 2-Column Legal Layout -->
        <div class="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:grid lg:grid-cols-12 lg:gap-8 lg:px-8">
            <!-- Sticky Left Table of Contents -->
            <aside class="mb-6 lg:col-span-4 lg:mb-0 xl:col-span-3">
                <nav aria-label="{{ __('Table of contents') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 lg:sticky lg:top-24">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-teal-800 dark:text-amber-400">
                        {{ __('Contents') }}
                    </p>
                    <ul class="mt-3 space-y-1.5 text-sm">
                        @foreach ($sections as $section)
                            <li>
                                <a
                                    href="#{{ $section['id'] }}"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-semibold text-slate-700 transition hover:bg-teal-50 hover:text-teal-900 dark:text-slate-200 dark:hover:bg-slate-700/70 dark:hover:text-amber-300"
                                >
                                    <span class="font-mono text-xs font-extrabold text-teal-700 dark:text-amber-400">{{ $section['num'] }}</span>
                                    <span>{{ $section['title'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </aside>

            <!-- Right Content Cards -->
            <div class="space-y-6 lg:col-span-8 xl:col-span-9">
                @foreach ($sections as $section)
                    <article
                        id="{{ $section['id'] }}"
                        class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-8"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 font-mono text-xs font-black text-teal-800 dark:bg-amber-400/15 dark:text-amber-300">
                                {{ $section['num'] }}
                            </span>
                            <h2 class="text-xl font-black text-slate-950 dark:text-white">
                                {{ $section['title'] }}
                            </h2>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                            {{ $section['intro'] }}
                        </p>
                        <ul class="mt-4 space-y-2.5 text-sm leading-6 text-slate-700 dark:text-slate-200">
                            @foreach ($section['points'] as $point)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-teal-700 dark:bg-amber-400"></span>
                                    <span>{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach

                <!-- Quick Cross-Link Card -->
                <section aria-label="{{ __('Related links') }}" class="rounded-2xl border border-teal-800/15 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-8">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-teal-800 dark:text-amber-400">
                                {{ __('Legal & Support') }}
                            </p>
                            <h2 class="mt-1 text-lg font-black text-slate-950 dark:text-white">
                                {{ __('Need help with your data or orders?') }}
                            </h2>
                        </div>
                        <div class="flex flex-wrap gap-2.5">
                            <a href="{{ route('terms') }}" class="rounded-full border border-slate-300 px-4 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-700">
                                {{ __('Terms and conditions') }}
                            </a>
                            <a href="{{ route('help.index') }}" class="rounded-full bg-teal-800 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-teal-900 dark:bg-amber-300 dark:text-slate-950 dark:hover:bg-amber-400">
                                {{ __('Help & support') }}
                            </a>
                            <a href="{{ route('contact') }}" class="rounded-full border border-slate-300 px-4 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-700">
                                {{ __('Contact support') }}
                            </a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
