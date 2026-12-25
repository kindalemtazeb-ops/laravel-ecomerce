<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Terms and conditions') }} - HabeshaCart</title>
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
                'id' => 'section-acceptance',
                'num' => '01',
                'title' => __('Acceptance of Terms & Account Eligibility'),
                'intro' => __('By accessing or placing an order on HabeshaCart, you agree to comply with these Terms and Conditions and all applicable marketplace policies.'),
                'points' => [
                    __('You must provide accurate registration details, including a valid name and reachable phone number, and keep your login credentials confidential.'),
                    __('You are responsible for all activity occurring under your customer or vendor account.'),
                ],
            ],
            [
                'id' => 'section-orders',
                'num' => '02',
                'title' => __('Marketplace Orders & ETB Payments'),
                'intro' => __('All marketplace prices are displayed in Ethiopian Birr (ETB) and processed through verified local payment workflows.'),
                'points' => [
                    __('When paying via Telebirr or local bank transfer, buyers must upload a clear, authentic payment proof screenshot at checkout.'),
                    __('Orders remain in Pending Payment status until HabeshaCart operations verifies the payment screenshot and approves the order for fulfillment.'),
                    __('Duplicate, altered, or invalid payment references may result in order rejection and stock release.'),
                ],
            ],
            [
                'id' => 'section-shipping',
                'num' => '03',
                'title' => __('Shipping, Order Tracking & Returns/Refunds'),
                'intro' => __('Approved orders advance through transparent fulfillment stages tracked via unique HC tracking numbers.'),
                'points' => [
                    __('Track shipment progress across Payment Approved, Packed, In Transit, and Delivered milestones on the Track Order page.'),
                    __('If an item arrives damaged, defective, or materially different from its listing, contact Help & Support with your order ID for review and resolution.'),
                ],
            ],
            [
                'id' => 'section-vendors',
                'num' => '04',
                'title' => __('Seller / Vendor Terms'),
                'intro' => __('Independent Ethiopian merchants selling on HabeshaCart must maintain active subscriptions and accurate product catalogs.'),
                'points' => [
                    __('Verified sellers operate on a 30-day subscription cycle; active approved vendors may publish and update eligible products directly.'),
                    __('Expired subscriptions restrict creating, editing, or publishing listings until renewal payment proof is submitted and approved by Admin.'),
                    __('Vendors must list authentic products with accurate ETB pricing and stock counts; prohibited, counterfeit, or misleading items may be removed or suspended.'),
                ],
            ],
            [
                'id' => 'section-ip',
                'num' => '05',
                'title' => __('Intellectual Property, Liability & Prohibited Conduct'),
                'intro' => __('Respect marketplace integrity, brand assets, and fair commerce standards across all HabeshaCart services.'),
                'points' => [
                    __('HabeshaCart trademarks, interface design, and platform software remain the property of HabeshaCart; sellers retain rights to their own store media.'),
                    __('Users may not attempt unauthorized access, submit fraudulent screenshots, scrape platform data, or abuse support channels.'),
                    __('To the extent permitted by law, HabeshaCart is not liable for indirect or consequential damages beyond the verified value of the affected order.'),
                ],
            ],
            [
                'id' => 'section-governing',
                'num' => '06',
                'title' => __('Governing Law & Contact'),
                'intro' => __('These terms are governed by the laws of the Federal Democratic Republic of Ethiopia.'),
                'points' => [
                    __('Disputes are handled first through HabeshaCart Help & Support mediation before formal legal remedies.'),
                    __('Questions regarding these Terms and Conditions may be sent via our Help & Support desk or Contact page.'),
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
                <h1 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">{{ __('Terms and conditions') }}</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-white/90 sm:text-base">
                    {{ __('By using HabeshaCart, you agree to follow its terms and policies.') }}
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
                                {{ __('Questions about orders, payments, or selling?') }}
                            </h2>
                        </div>
                        <div class="flex flex-wrap gap-2.5">
                            <a href="{{ route('privacy') }}" class="rounded-full border border-slate-300 px-4 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-700">
                                {{ __('Privacy policy') }}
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
