<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('About HabeshaCart') }} - HabeshaCart</title>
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
    <style>
        @keyframes aboutMotionZoomPanRight {
            0% { transform: scale(1.04) translate3d(-1.5%, -0.6%, 0); }
            100% { transform: scale(1.13) translate3d(1.6%, 0.6%, 0); }
        }
        @keyframes aboutMotionZoomPanLeft {
            0% { transform: scale(1.12) translate3d(1.6%, -0.5%, 0); }
            100% { transform: scale(1.03) translate3d(-1.6%, 0.7%, 0); }
        }
        @keyframes aboutMotionDriftUp {
            0% { transform: scale(1.05) translate3d(0.6%, 1.4%, 0); }
            100% { transform: scale(1.14) translate3d(-0.8%, -1.4%, 0); }
        }
        @keyframes aboutMotionZoomOutPan {
            0% { transform: scale(1.14) translate3d(-1.2%, 0.8%, 0); }
            100% { transform: scale(1.03) translate3d(1.2%, -0.8%, 0); }
        }
        .about-motion-0 { animation: aboutMotionZoomPanRight 9s ease-in-out infinite alternate; will-change: transform; }
        .about-motion-1 { animation: aboutMotionZoomPanLeft 9.5s ease-in-out infinite alternate; will-change: transform; }
        .about-motion-2 { animation: aboutMotionDriftUp 9s ease-in-out infinite alternate; will-change: transform; }
        .about-motion-3 { animation: aboutMotionZoomOutPan 10s ease-in-out infinite alternate; will-change: transform; }
        .is-motion-paused [data-reel-bg] img {
            animation-play-state: paused !important;
        }
        @media (prefers-reduced-motion: reduce) {
            .about-motion-0,
            .about-motion-1,
            .about-motion-2,
            .about-motion-3 {
                animation: none !important;
                transform: none !important;
            }
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-900 dark:text-slate-100">
    @include('layouts.storefront-header')

    @php
        $globalVideoPath = collect(['media/about-reel.mp4', 'media/about-hero.mp4', 'media/video_1.mp4'])
            ->first(static fn (string $rel): bool => file_exists(public_path($rel)));

        $slides = [
            [
                'tag' => __('Ethiopian Marketplace'),
                'title' => __('Empowering trusted local stores across Ethiopia'),
                'summary' => __('HabeshaCart is a trusted multi-vendor marketplace in Ethiopia. We help sellers reach more people online and help shoppers find quality products with confidence.'),
                'ctaLabel' => __('Explore the marketplace'),
                'ctaUrl' => route('products.index'),
                'image' => '/images/about/city-skyline.jpg',
                'video' => '/media/about-market.mp4',
            ],
            [
                'tag' => __('Verified ETB Payments'),
                'title' => __('Telebirr & local bank proof verification you can trust'),
                'summary' => __('Shoppers pay in ETB via Telebirr or local bank transfer and upload payment screenshots directly at checkout for fast admin verification.'),
                'ctaLabel' => __('Track an order'),
                'ctaUrl' => route('track-order.index'),
                'image' => '/images/about/fulfillment-hub.jpg',
                'video' => '/media/about-payments.mp4',
            ],
            [
                'tag' => __('End-to-End Logistics'),
                'title' => __('Real-time order tracking from warehouse to doorstep'),
                'summary' => __('Every order receives a unique HC tracking number with live status milestones from Payment Approved and Packed to In Transit and Delivered.'),
                'ctaLabel' => __('Check delivery status'),
                'ctaUrl' => route('track-order.index'),
                'image' => file_exists(public_path('images/about/image_45ef74.jpg')) ? '/images/about/image_45ef74.jpg' : '/images/about/express-delivery.jpg',
                'video' => '/media/delivery.mp4',
            ],
            [
                'tag' => __('Seller Growth'),
                'title' => __('30-day seller subscriptions with instant product publishing'),
                'summary' => __('Verified sellers manage inventory, monitor ETB revenue per product, and publish or update listings immediately while their monthly plan is active.'),
                'ctaLabel' => __('Become a seller'),
                'ctaUrl' => route('vendor.register'),
                'image' => file_exists(public_path('images/about/image_45ca27.jpg')) ? '/images/about/image_45ca27.jpg' : '/images/about/ethiopia-trade-network.jpg',
                'video' => '/media/market.mp4',
            ],
            [
                'tag' => __('Local Craft & Everyday Essentials'),
                'title' => __('Books, fashion, electronics, and home essentials in one place'),
                'summary' => __('Discover curated departments tailored for Ethiopian households, students, and businesses—backed by responsive local support.'),
                'ctaLabel' => __('Help & support'),
                'ctaUrl' => route('help.index'),
                'image' => '/images/about/city-skyline.jpg',
                'video' => '/media/about-reel.mp4',
            ],
        ];
    @endphp

    <!-- About Editorial Sub-Navigation with Desktop Mega-Dropdown Panels -->
    <div class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <x-back-button :fallback="route('home')" />
                <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-teal-800 dark:text-amber-400">
                    {{ __('HabeshaCart News & Story') }}
                </span>
            </div>

            <nav class="relative hidden items-center gap-2 lg:flex" aria-label="{{ __('About navigation') }}" data-about-mega-nav>
                <div class="relative" data-mega-group>
                    <button
                        type="button"
                        data-mega-trigger
                        aria-expanded="false"
                        class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 hover:text-teal-800 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span>{{ __('Marketplace') }}</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                    </button>
                    <div data-mega-panel hidden class="absolute right-0 top-full z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">{{ __('Shop & Discover') }}</p>
                        <ul class="mt-2 grid gap-1.5 text-xs">
                            <li><a href="{{ route('products.index') }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('All products') }}</a></li>
                            <li><a href="{{ route('products.index', ['sort' => 'popular']) }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Popular products') }}</a></li>
                            <li><a href="{{ route('products.index', ['category' => 'electronics']) }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Electronics') }}</a></li>
                            <li><a href="{{ route('products.index', ['category' => 'fashion']) }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Fashion') }}</a></li>
                        </ul>
                    </div>
                </div>

                <div class="relative" data-mega-group>
                    <button
                        type="button"
                        data-mega-trigger
                        aria-expanded="false"
                        class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 hover:text-teal-800 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span>{{ __('Payments & Trust') }}</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                    </button>
                    <div data-mega-panel hidden class="absolute right-0 top-full z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">{{ __('Buyer Protection') }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600 dark:text-slate-300">{{ __('Every Telebirr and bank transfer screenshot is verified by HabeshaCart operations before seller payout.') }}</p>
                        <div class="mt-3 grid gap-1.5 text-xs">
                            <a href="{{ route('track-order.index') }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Track an order') }}</a>
                            <a href="{{ route('privacy') }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Privacy policy') }}</a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-mega-group>
                    <button
                        type="button"
                        data-mega-trigger
                        aria-expanded="false"
                        class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 hover:text-teal-800 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span>{{ __('Sell on HabeshaCart') }}</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                    </button>
                    <div data-mega-panel hidden class="absolute right-0 top-full z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">{{ __('Seller Center') }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600 dark:text-slate-300">{{ __('Launch your online store with a 500 ETB/month plan, order tracking tools, and direct publishing.') }}</p>
                        <div class="mt-3 grid gap-1.5 text-xs">
                            <a href="{{ route('vendor.register') }}" class="block rounded-lg bg-amber-300 px-3 py-2 text-center font-extrabold text-slate-950 hover:bg-amber-400">{{ __('Become a seller') }}</a>
                            <a href="{{ route('help.index') }}" class="block rounded-lg px-3 py-2 font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-700">{{ __('Help & support') }}</a>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
    </div>

    <main class="w-full flex-1 pb-12">
        <!-- Full-Bleed Edge-to-Edge Looping Hero Showcase -->
        <section
            id="about-spotlight"
            aria-label="{{ __('About HabeshaCart spotlight') }}"
            class="relative w-full overflow-hidden bg-[#071f1a] shadow-lg"
        >
            <!-- Full-Bleed Looping Background Layer (Per-slide Video if present, else Ken Burns Image) -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                @foreach ($slides as $bgIndex => $bgSlide)
                    @php
                        $slideVideoRel = ltrim((string) ($bgSlide['video'] ?? ''), '/');
                        $resolvedVideo = ($slideVideoRel !== '' && file_exists(public_path($slideVideoRel)))
                            ? '/' . $slideVideoRel
                            : ($globalVideoPath !== null ? '/' . $globalVideoPath : null);
                    @endphp
                    <div
                        data-reel-bg
                        class="absolute inset-0 h-full w-full transition-opacity duration-1000 ease-in-out {{ $bgIndex === 0 ? 'opacity-100' : 'opacity-0' }}"
                    >
                        <img
                            src="{{ $bgSlide['image'] }}"
                            alt=""
                            class="about-motion-{{ $bgIndex % 4 }} h-full w-full object-cover"
                        >
                        @if ($resolvedVideo !== null)
                            <video
                                src="{{ $resolvedVideo }}"
                                autoplay
                                loop
                                muted
                                playsinline
                                preload="metadata"
                                data-hero-video
                                onerror="this.remove()"
                                class="absolute inset-0 h-full w-full object-cover"
                            ></video>
                        @endif
                    </div>
                @endforeach
                <div class="absolute inset-0 bg-gradient-to-r from-[#071f1a]/80 via-[#071f1a]/45 to-transparent"></div>
            </div>

            <!-- Anchored Foreground Content -->
            <div class="relative z-10 mx-auto grid min-h-[420px] max-w-7xl items-center px-6 py-12 sm:py-16 lg:min-h-[500px] lg:px-10">
                @foreach ($slides as $index => $slide)
                    <article
                        data-spotlight-slide
                        aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                        class="col-start-1 row-start-1 flex flex-col justify-center gap-4 text-white transition-all duration-700 lg:max-w-3xl {{ $index === 0 ? 'opacity-100 translate-y-0 pointer-events-auto' : 'opacity-0 translate-y-2 pointer-events-none' }}"
                    >
                        <span class="w-fit rounded-full border border-amber-300/50 bg-slate-950/45 px-3 py-1 text-[11px] font-extrabold uppercase tracking-[0.16em] text-amber-300 backdrop-blur-xs">
                            {{ $slide['tag'] }}
                        </span>
                        <h1 class="text-3xl font-black leading-tight tracking-tight drop-shadow-md sm:text-5xl">
                            {{ $slide['title'] }}
                        </h1>
                        <p class="max-w-2xl text-sm leading-6 text-white/95 drop-shadow-sm sm:text-base">
                            {{ $slide['summary'] }}
                        </p>
                        <div class="pt-1">
                            <a
                                href="{{ $slide['ctaUrl'] }}"
                                class="inline-flex items-center gap-2 rounded-full bg-amber-300 px-6 py-3 text-xs font-extrabold text-slate-950 shadow-md transition hover:bg-amber-400"
                            >
                                <span>{{ $slide['ctaLabel'] }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Spotlight Controls Bar -->
            <div class="relative z-20 border-t border-white/15 bg-slate-950/80 text-xs text-white backdrop-blur-xs">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-3 lg:px-10">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            data-spotlight-prev
                            aria-label="{{ __('Previous slide') }}"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/25 bg-white/10 transition hover:bg-white/20"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" /></svg>
                        </button>
                        <button
                            type="button"
                            data-spotlight-next
                            aria-label="{{ __('Next slide') }}"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/25 bg-white/10 transition hover:bg-white/20"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" /></svg>
                        </button>
                        <span data-spotlight-counter class="ml-1 font-mono text-xs font-bold text-slate-200">
                            1 / {{ count($slides) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2" role="tablist" aria-label="{{ __('Slide navigation') }}">
                        @foreach ($slides as $index => $slide)
                            <button
                                type="button"
                                data-spotlight-dot="{{ $index }}"
                                aria-label="{{ __('Go to slide :number', ['number' => $index + 1]) }}"
                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-6 bg-amber-400' : 'w-2.5 bg-white/40 hover:bg-white/70' }}"
                            ></button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        data-spotlight-toggle
                        aria-pressed="false"
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold transition hover:bg-white/20"
                    >
                        <span data-spotlight-toggle-label>{{ __('Pause') }}</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Key Pillars -->
        <section id="marketplace-pillars" class="mx-auto mt-10 grid max-w-7xl gap-5 px-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">01 · {{ __('Verified Sellers') }}</p>
                <h2 class="mt-2 text-lg font-black text-slate-950 dark:text-white">{{ __('Trusted local businesses') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('HabeshaCart verifies business documents, phone numbers, and monthly subscriptions so shoppers buy from real Ethiopian stores.') }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">02 · {{ __('ETB Checkout') }}</p>
                <h2 class="mt-2 text-lg font-black text-slate-950 dark:text-white">{{ __('Telebirr & bank proof') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Pay seamlessly in Ethiopian Birr with screenshot verification reviewed by our operations team.') }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">03 · {{ __('Order Tracking') }}</p>
                <h2 class="mt-2 text-lg font-black text-slate-950 dark:text-white">{{ __('Transparent delivery updates') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Follow every shipment milestone in real time from approval and packing through final delivery.') }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">04 · {{ __('Dedicated Support') }}</p>
                <h2 class="mt-2 text-lg font-black text-slate-950 dark:text-white">{{ __('Direct help when you need it') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Reach our support desk directly from the Help page for order, payment, or seller inquiries.') }}</p>
            </article>
        </section>

        <!-- Full-Width Feature Spotlight Banner -->
        <section aria-label="{{ __('Feature spotlight') }}" class="relative mt-12 w-full overflow-hidden bg-[#071f1a]">
            <div class="relative min-h-[22rem] w-full sm:min-h-[26rem]">
                <img
                    src="/images/about/ethiopia-trade-network.jpg"
                    alt="{{ __('HabeshaCart nationwide trade and payment trust network') }}"
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 h-full w-full object-cover"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/25 to-transparent"></div>

                <div class="relative z-10 mx-auto flex min-h-[22rem] max-w-7xl items-end px-4 py-8 sm:min-h-[26rem] sm:px-6 lg:px-8 lg:py-10">
                    <div class="max-w-lg rounded-2xl border border-slate-200/80 bg-white/95 p-6 shadow-2xl backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900/95 sm:p-8">
                        <span class="inline-block text-[11px] font-extrabold uppercase tracking-[0.16em] text-teal-800 dark:text-amber-400">
                            {{ __('Trust & Transparency') }}
                        </span>
                        <h2 class="mt-2 text-2xl font-black leading-snug text-slate-950 dark:text-white sm:text-3xl">
                            {{ __('Our approach to trust & ETB payments') }}
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                            {{ __('Every Telebirr and local bank payment screenshot is reviewed by HabeshaCart operations before seller payout—giving buyers confidence and verified stores predictable settlements.') }}
                        </p>
                        <div class="mt-5 flex flex-wrap items-center gap-3">
                            <a
                                href="{{ route('products.index') }}"
                                class="inline-flex items-center gap-2 rounded-full bg-teal-800 px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-teal-900 dark:bg-amber-300 dark:text-slate-950 dark:hover:bg-amber-400"
                            >
                                <span>{{ __('Shop verified stores') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <a
                                href="{{ route('help.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 px-4 py-2.5 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-800"
                            >
                                <span>{{ __('Help & support') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Marketplace Stories 4-Column Grid -->
        @php
            $stories = [
                [
                    'image' => '/images/about/city-skyline.jpg',
                    'category' => __('Verified Sellers'),
                    'title' => __('How verified Ethiopian merchants launch and grow storefronts on HabeshaCart'),
                    'url' => route('vendor.register'),
                ],
                [
                    'image' => '/images/about/fulfillment-hub.jpg',
                    'category' => __('ETB Payments'),
                    'title' => __('Inside our Telebirr and bank screenshot verification workflow for safer checkout'),
                    'url' => route('products.index'),
                ],
                [
                    'image' => '/images/about/express-delivery.jpg',
                    'category' => __('Order Tracking'),
                    'title' => __('Following every HC order from payment approval and packing to doorstep delivery'),
                    'url' => route('track-order.index'),
                ],
                [
                    'image' => '/images/about/ethiopia-trade-network.jpg',
                    'category' => __('Seller Support'),
                    'title' => __('30-day seller subscriptions with instant publishing and dedicated operations support'),
                    'url' => route('help.index'),
                ],
            ];
        @endphp

        <section aria-label="{{ __('Marketplace Stories') }}" class="mx-auto mt-12 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-700">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-teal-800 dark:text-amber-400">
                        {{ __('Life at HabeshaCart') }}
                    </p>
                    <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950 dark:text-white">
                        {{ __('Marketplace Stories') }}
                    </h2>
                </div>
                <a
                    href="{{ route('products.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-extrabold text-teal-800 transition hover:text-teal-950 hover:underline dark:text-amber-400 dark:hover:text-amber-300"
                >
                    <span>{{ __('More stories') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($stories as $story)
                    <a
                        href="{{ $story['url'] }}"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-700 dark:bg-slate-800"
                    >
                        <div class="aspect-[16/10] w-full overflow-hidden bg-slate-100 dark:bg-slate-900">
                            <img
                                src="{{ $story['image'] }}"
                                alt="{{ $story['title'] }}"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            >
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-teal-800 dark:text-amber-400">
                                {{ $story['category'] }}
                            </span>
                            <h3 class="mt-2 line-clamp-3 text-sm font-bold leading-snug text-slate-900 group-hover:text-teal-800 dark:text-slate-100 dark:group-hover:text-amber-300">
                                {{ $story['title'] }}
                            </h3>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Newsletter Subscribe Strip -->
        <section aria-label="{{ __('Newsletter') }}" class="mx-auto mt-12 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 rounded-2xl border border-teal-900/15 bg-gradient-to-r from-[#071f1a] via-[#0d3b32] to-[#134e44] p-6 text-white shadow-lg sm:p-8 lg:flex-row lg:items-center">
                <div class="max-w-xl">
                    <span class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-amber-300">
                        {{ __('Stay updated') }}
                    </span>
                    <h2 class="mt-1 text-xl font-black tracking-tight sm:text-2xl">
                        {{ __('Get HabeshaCart marketplace updates') }}
                    </h2>
                    <p class="mt-1.5 text-sm text-white/85">
                        {{ __('Receive news on verified Ethiopian stores, seasonal ETB deals, and seller announcements.') }}
                    </p>
                </div>

                <div class="flex w-full flex-col gap-2 lg:max-w-md">
                    <form id="about-newsletter-form" class="flex flex-col gap-2 sm:flex-row" novalidate>
                        <label for="about-newsletter-email" class="sr-only">{{ __('Email address') }}</label>
                        <input
                            id="about-newsletter-email"
                            type="email"
                            required
                            placeholder="{{ __('Enter your email address') }}"
                            class="w-full flex-1 rounded-full border border-white/25 bg-white/95 px-4 py-2.5 text-sm text-slate-950 placeholder-slate-500 focus:border-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-300"
                        >
                        <button
                            type="submit"
                            class="inline-flex shrink-0 items-center justify-center rounded-full bg-amber-300 px-5 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            {{ __('Subscribe') }}
                        </button>
                        <button
                            type="button"
                            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            aria-label="{{ __('Back to top') }}"
                            title="{{ __('Back to top') }}"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center self-end rounded-full border border-white/30 bg-white/10 text-sm font-black text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 sm:self-auto"
                        >
                            &uarr;
                        </button>
                    </form>
                    <p id="about-newsletter-feedback" role="status" aria-live="polite" class="hidden text-xs font-semibold"></p>
                </div>
            </div>
        </section>
    </main>

    @include('layouts.storefront-footer')

    <script>
        (function () {
            var spotlight = document.getElementById('about-spotlight');
            if (spotlight) {
                var slides = Array.from(spotlight.querySelectorAll('[data-spotlight-slide]'));
                var reelBgs = Array.from(spotlight.querySelectorAll('[data-reel-bg]'));
                var dots = Array.from(spotlight.querySelectorAll('[data-spotlight-dot]'));
                var prevBtn = spotlight.querySelector('[data-spotlight-prev]');
                var nextBtn = spotlight.querySelector('[data-spotlight-next]');
                var toggleBtn = spotlight.querySelector('[data-spotlight-toggle]');
                var toggleLabel = spotlight.querySelector('[data-spotlight-toggle-label]');
                var counter = spotlight.querySelector('[data-spotlight-counter]');
                var current = 0;
                var currentBg = 0;
                var AUTO_INTERVAL_MS = 3800;
                var BG_REEL_INTERVAL_MS = 2500;
                var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                var isPaused = reducedMotion;
                var timer = null;
                var bgTimer = null;

                function renderBg(idx) {
                    if (!reelBgs.length) return;
                    currentBg = (idx + reelBgs.length) % reelBgs.length;
                    reelBgs.forEach(function (el, i) {
                        var active = i === currentBg;
                        el.classList.toggle('opacity-100', active);
                        el.classList.toggle('opacity-0', !active);
                    });
                }

                function renderSlide(idx) {
                    current = (idx + slides.length) % slides.length;
                    slides.forEach(function (el, i) {
                        var active = i === current;
                        el.setAttribute('aria-hidden', active ? 'false' : 'true');
                        el.classList.toggle('opacity-100', active);
                        el.classList.toggle('translate-y-0', active);
                        el.classList.toggle('pointer-events-auto', active);
                        el.classList.toggle('opacity-0', !active);
                        el.classList.toggle('translate-y-2', !active);
                        el.classList.toggle('pointer-events-none', !active);
                    });
                    dots.forEach(function (dot, i) {
                        var active = i === current;
                        dot.setAttribute('aria-current', active ? 'true' : 'false');
                        dot.classList.toggle('w-6', active);
                        dot.classList.toggle('bg-amber-400', active);
                        dot.classList.toggle('w-2.5', !active);
                        dot.classList.toggle('bg-white/35', !active);
                    });
                    if (counter) {
                        counter.textContent = (current + 1) + ' / ' + slides.length;
                    }
                    if (reelBgs.length > 1) {
                        renderBg(current);
                    }
                }

                function stopAuto() {
                    if (timer) {
                        clearInterval(timer);
                        timer = null;
                    }
                    if (bgTimer) {
                        clearInterval(bgTimer);
                        bgTimer = null;
                    }
                }

                function startAuto() {
                    stopAuto();
                    if (isPaused) return;
                    if (slides.length > 1) {
                        timer = setInterval(function () {
                            renderSlide(current + 1);
                        }, AUTO_INTERVAL_MS);
                    }
                    if (reelBgs.length > 1) {
                        bgTimer = setInterval(function () {
                            renderBg(currentBg + 1);
                        }, BG_REEL_INTERVAL_MS);
                    }
                }

                function updateToggleUi() {
                    var heroVideos = Array.from(spotlight.querySelectorAll('[data-hero-video]'));
                    spotlight.classList.toggle('is-motion-paused', isPaused);
                    heroVideos.forEach(function (videoEl) {
                        if (isPaused) {
                            videoEl.pause();
                        } else {
                            videoEl.play().catch(function () {});
                        }
                    });
                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-pressed', String(isPaused));
                    }
                    if (toggleLabel) {
                        toggleLabel.textContent = isPaused ? @json(__('Play')) : @json(__('Pause'));
                    }
                }

                if (prevBtn) {
                    prevBtn.addEventListener('click', function () {
                        isPaused = true;
                        updateToggleUi();
                        stopAuto();
                        renderSlide(current - 1);
                    });
                }

                if (nextBtn) {
                    nextBtn.addEventListener('click', function () {
                        isPaused = true;
                        updateToggleUi();
                        stopAuto();
                        renderSlide(current + 1);
                    });
                }

                dots.forEach(function (dot, idx) {
                    dot.addEventListener('click', function () {
                        isPaused = true;
                        updateToggleUi();
                        stopAuto();
                        renderSlide(idx);
                    });
                });

                if (toggleBtn) {
                    toggleBtn.addEventListener('click', function () {
                        isPaused = !isPaused;
                        updateToggleUi();
                        if (isPaused) {
                            stopAuto();
                        } else {
                            startAuto();
                        }
                    });
                }

                spotlight.addEventListener('mouseenter', stopAuto);
                spotlight.addEventListener('mouseleave', startAuto);
                spotlight.addEventListener('focusin', stopAuto);
                spotlight.addEventListener('focusout', startAuto);

                updateToggleUi();
                startAuto();
            }

            // Desktop Mega-Dropdown Panels
            var megaNav = document.querySelector('[data-about-mega-nav]');
            if (megaNav) {
                var groups = Array.from(megaNav.querySelectorAll('[data-mega-group]'));

                function closeAllMega() {
                    groups.forEach(function (group) {
                        var trigger = group.querySelector('[data-mega-trigger]');
                        var panel = group.querySelector('[data-mega-panel]');
                        if (trigger) trigger.setAttribute('aria-expanded', 'false');
                        if (panel) panel.hidden = true;
                    });
                }

                groups.forEach(function (group) {
                    var trigger = group.querySelector('[data-mega-trigger]');
                    var panel = group.querySelector('[data-mega-panel]');
                    if (!trigger || !panel) return;

                    trigger.addEventListener('click', function (e) {
                        e.stopPropagation();
                        var willOpen = panel.hidden;
                        closeAllMega();
                        panel.hidden = !willOpen;
                        trigger.setAttribute('aria-expanded', String(willOpen));
                    });
                });

                document.addEventListener('click', function (e) {
                    if (!megaNav.contains(e.target)) {
                        closeAllMega();
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closeAllMega();
                    }
                });
            }

            // Newsletter Subscribe Strip
            var newsletterForm = document.getElementById('about-newsletter-form');
            var newsletterEmail = document.getElementById('about-newsletter-email');
            var newsletterFeedback = document.getElementById('about-newsletter-feedback');
            if (newsletterForm && newsletterEmail && newsletterFeedback) {
                newsletterForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var value = (newsletterEmail.value || '').trim();
                    var isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);

                    newsletterFeedback.classList.remove('hidden', 'text-amber-300', 'text-rose-300');
                    if (!isValid) {
                        newsletterFeedback.textContent = @json(__('Please enter a valid email address.'));
                        newsletterFeedback.classList.add('text-rose-300');
                        newsletterEmail.focus();
                        return;
                    }

                    newsletterFeedback.textContent = @json(__('Thank you! You are subscribed to HabeshaCart updates.'));
                    newsletterFeedback.classList.add('text-amber-300');
                    newsletterForm.reset();
                });
            }
        })();
    </script>
</body>
</html>
