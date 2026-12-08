<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ __('Shop trusted local stores and find great products on HabeshaCart.') }}">
    <title>{{ request('search') ? __('Search results') : (request('category') ? __('Shop by category') : __('Shop online')) }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#eaeded] font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    @if (session('success'))
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8" role="status">
            <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8" role="alert">
            <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</p>
        </div>
    @endif
    @if ($errors->any())
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8" role="alert">
            <ul class="list-inside list-disc rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main>
        <section class="bg-[#e3e6e6]">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-7 lg:px-8">
                <div class="grid overflow-hidden rounded-2xl bg-[#131921] shadow-xl lg:grid-cols-2">
                    <div class="flex flex-col items-start justify-center p-6 text-white sm:p-10">
                        <p class="text-xs font-black uppercase tracking-[0.2em] text-amber-300">{{ __('Trusted Local Shops') }}</p>
                        <h1 class="mt-3 max-w-xl text-3xl font-black leading-tight sm:text-5xl">{{ __('Discover something great today.') }}</h1>
                        <p class="mt-4 max-w-lg text-sm leading-6 text-slate-200 sm:text-base">{{ __('Quality goods from Ethiopian merchants') }}</p>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-amber-400 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-300">
                                {{ __('Browse all') }} <span aria-hidden="true">&rarr;</span>
                            </a>
                            <span class="rounded-lg border border-white/20 px-3 py-2 text-xs font-bold text-slate-100">ETB</span>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('Local payment methods') }}">
                            <span class="rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-bold text-white">Telebirr</span>
                            <span class="rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-bold text-white">Chapa</span>
                            @if (isset($manualPaymentMethods['cbe_birr']))
                                <span class="rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-bold text-white">{{ __('CBE Birr') }}</span>
                            @endif
                            @if (isset($manualPaymentMethods['bank_transfer']))
                                <span class="rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-bold text-white">{{ __('Bank transfer') }}</span>
                            @endif
                        </div>
                    </div>

                    <div data-carousel data-carousel-autoplay="6500" class="flex min-h-64 min-w-0 flex-col bg-[#d8dfdf] p-4 sm:min-h-80 sm:p-6">
                        <div class="relative min-w-0 flex-1">
                            <div data-carousel-controls class="storefront-carousel-controls absolute inset-y-0 left-0 right-0 z-20 hidden items-center justify-between" dir="ltr" role="group" aria-label="{{ __('Product navigation') }}">
                                <button type="button"
                                        data-carousel-prev
                                        aria-controls="hero-showcase-track"
                                        aria-label="{{ __('Previous products') }}"
                                        class="storefront-carousel-control">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </button>
                                <button type="button"
                                        data-carousel-next
                                        aria-controls="hero-showcase-track"
                                        aria-label="{{ __('Next products') }}"
                                        class="storefront-carousel-control">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </button>
                            </div>

                            <div id="hero-showcase-track" data-carousel-track data-carousel-layout="pages" dir="ltr" role="list" tabindex="0" aria-label="{{ __('Products') }}" class="grid gap-3 sm:gap-4">
                                @forelse ($spotlightProducts->chunk(4) as $spotlightGroup)
                                    <div data-carousel-item role="listitem" class="grid grid-cols-2 gap-3 sm:gap-4">
                                        @foreach ($spotlightGroup as $featuredProduct)
                                            <a href="{{ route('product.show', ['product' => $featuredProduct->slug]) }}"
                                               class="group relative flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-white p-2 shadow-sm sm:p-3"
                                               aria-label="{{ __('View :product', ['product' => $featuredProduct->name]) }}">
                                                <img src="{{ $featuredProduct->imageUrl() }}"
                                                     alt="{{ $featuredProduct->name }}"
                                                     class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                                <span class="absolute inset-x-0 bottom-0 truncate bg-white/95 px-2 py-2 text-center text-xs font-bold text-slate-800">{{ $featuredProduct->name }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @empty
                                    <div data-carousel-item role="listitem" class="grid grid-cols-2 gap-3 sm:gap-4">
                                        <div class="col-span-2 flex min-h-64 items-center justify-center rounded-xl bg-white text-5xl font-black tracking-tight text-teal-800 sm:min-h-80">H<span class="text-amber-500">C</span></div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        @if ($spotlightProducts->count() > 4)
                            <div data-carousel-indicators class="mt-4 flex items-center justify-center gap-2" role="group" aria-label="{{ __('Slide navigation') }}">
                                @foreach ($spotlightProducts->chunk(4) as $spotlightGroup)
                                    <button type="button"
                                            data-carousel-indicator="{{ $loop->index }}"
                                            aria-label="{{ __('Go to slide :number', ['number' => $loop->iteration]) }}"
                                            aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                            class="storefront-carousel-indicator">
                                        <span class="sr-only">{{ __('Go to slide :number', ['number' => $loop->iteration]) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section data-carousel data-carousel-always-controls class="bg-[#eaeded] pb-3" aria-label="{{ __('Shop by category') }}">
            <div class="mx-auto max-w-7xl px-4 pb-5 sm:px-6 lg:px-8">
                <div class="relative">
                    <div data-carousel-controls class="storefront-carousel-controls absolute inset-y-0 left-0 right-0 z-20 hidden items-center justify-between" dir="ltr" role="group" aria-label="{{ __('Product navigation') }}">
                        <button type="button"
                                data-carousel-prev
                                aria-controls="showcase-cards-track"
                                aria-label="{{ __('Previous products') }}"
                                class="storefront-carousel-control">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                        <button type="button"
                                data-carousel-next
                                aria-controls="showcase-cards-track"
                                aria-label="{{ __('Next products') }}"
                                class="storefront-carousel-control">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                    </div>

                    <div id="showcase-cards-track" data-carousel-track data-carousel-layout="showcase" dir="ltr" role="list" tabindex="0" aria-label="{{ __('Shop by category') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($showcaseCards as $showcaseCard)
                            <article data-carousel-item role="listitem" dir="auto" class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                <div class="mb-4">
                                    <a href="{{ route('products.index', request()->only(['search', 'category'])) }}" class="group flex min-w-0 items-center justify-between gap-3 text-slate-900 transition hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                                        <h2 class="text-lg font-extrabold leading-tight">{{ $showcaseCard['title'] }}</h2>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                                        </svg>
                                    </a>
                                </div>

                                <div class="grid flex-1 content-center grid-cols-2 gap-3">
                                    @foreach ($showcaseCard['categories'] ?? [] as $showcaseCategory)
                                        @foreach ($showcaseCategory->products as $showcaseProduct)
                                            <a href="{{ route('products.index', request()->only('search') + ['category' => $showcaseCategory->slug]) }}"
                                               class="group min-w-0"
                                               aria-label="{{ __('Shop :category', ['category' => __($showcaseCategory->name)]) }}: {{ $showcaseProduct->name }}">
                                                <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-white p-2">
                                                    <img src="{{ $showcaseProduct->imageUrl() }}"
                                                         alt="{{ $showcaseProduct->name }}"
                                                         loading="lazy"
                                                         class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                                </div>
                                                <p class="mt-2 line-clamp-2 text-xs font-semibold leading-4 text-slate-700 group-hover:text-teal-800">{{ $showcaseProduct->name }}</p>
                                            </a>
                                        @endforeach
                                    @endforeach

                                    @foreach ($showcaseCard['products'] ?? [] as $showcaseProduct)
                                        <a href="{{ route('product.show', ['product' => $showcaseProduct->slug]) }}"
                                           class="group min-w-0"
                                           aria-label="{{ __('View :product', ['product' => $showcaseProduct->name]) }}">
                                            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-white p-2">
                                                <img src="{{ $showcaseProduct->imageUrl() }}"
                                                     alt="{{ $showcaseProduct->name }}"
                                                     loading="lazy"
                                                     class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                            </div>
                                            <p class="mt-2 line-clamp-2 text-xs font-semibold leading-4 text-slate-700 group-hover:text-teal-800">{{ $showcaseProduct->name }}</p>
                                        </a>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        @if (isset($sponsoredProducts) && $sponsoredProducts->isNotEmpty())
            <section data-carousel class="mx-auto max-w-7xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="sponsored-heading">
                <div class="rounded-2xl border border-amber-300/80 bg-gradient-to-r from-amber-50/90 via-white to-amber-50/70 p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="inline-flex items-center rounded-full bg-amber-300 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-slate-950">
                                {{ __('Sponsored') }}
                            </span>
                            <a href="{{ route('products.index', request()->only(['search', 'category'])) }}" class="group inline-flex items-center gap-2 text-slate-950 transition hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                                <h2 id="sponsored-heading" class="mt-1 text-xl font-extrabold">{{ __('Featured & Sponsored Products') }}</h2>
                                <svg class="mt-1 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="relative">
                        <div data-carousel-controls class="storefront-carousel-controls absolute inset-y-0 left-0 right-0 z-20 hidden items-center justify-between" dir="ltr" role="group" aria-label="{{ __('Product navigation') }}">
                            <button type="button"
                                    data-carousel-prev
                                    aria-controls="sponsored-products-track"
                                    aria-label="{{ __('Previous products') }}"
                                    class="storefront-carousel-control">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </button>
                            <button type="button"
                                    data-carousel-next
                                    aria-controls="sponsored-products-track"
                                    aria-label="{{ __('Next products') }}"
                                    class="storefront-carousel-control">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </button>
                        </div>

                        <div id="sponsored-products-track" data-carousel-track dir="ltr" role="list" tabindex="0" aria-label="{{ __('Products') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
                            @foreach ($sponsoredProducts as $adProduct)
                                <article data-carousel-item role="listitem" dir="auto" class="group flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-amber-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                    <a href="{{ route('product.show', ['product' => $adProduct->slug]) }}"
                                       class="relative flex aspect-square items-center justify-center overflow-hidden border-b border-slate-100 bg-white p-3 sm:p-4"
                                       aria-label="{{ __('View :product', ['product' => $adProduct->name]) }}">
                                        <img src="{{ $adProduct->imageUrl() }}"
                                             alt="{{ $adProduct->name }}"
                                             loading="lazy"
                                             class="h-full w-full object-contain transition duration-300 group-hover:scale-105">

                                        <span class="absolute right-2 top-2 rounded-full bg-amber-300 px-2 py-0.5 text-[10px] font-black uppercase text-slate-950 shadow-sm">
                                            {{ __('Ad') }}
                                        </span>
                                    </a>

                                    <div class="flex flex-1 flex-col p-3">
                                        <a href="{{ route('product.show', ['product' => $adProduct->slug]) }}"
                                           class="line-clamp-2 min-h-10 break-words text-xs font-bold text-slate-800 transition hover:text-indigo-700 sm:text-sm">
                                            {{ $adProduct->name }}
                                        </a>

                                        <p class="mt-1 truncate text-[11px] text-slate-500">
                                            {{ $adProduct->vendor?->shop_name ?? __('HabeshaCart store') }}
                                        </p>

                                        <p class="mt-2 text-sm font-black text-slate-900">
                                            {{ number_format((float) $adProduct->price, 2) }}
                                            <span class="text-[11px] font-bold text-slate-500">ETB</span>
                                        </p>

                                        <p class="mt-1 text-[11px] font-semibold text-emerald-700">{{ __('In stock') }}</p>

                                        <a href="{{ route('product.show', ['product' => $adProduct->slug]) }}" class="mt-2 text-center text-xs font-bold text-indigo-700 hover:underline">
                                            {{ __('View details') }}
                                        </a>

                                        <form action="{{ route('cart.add', $adProduct->id) }}" method="POST" class="mt-auto pt-3">
                                            @csrf
                                            <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 sm:text-sm">
                                                {{ __('Add to cart') }}
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section id="products-section" data-carousel class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8" aria-labelledby="products-heading">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <a href="{{ route('products.index', request()->only(['search', 'category'])) }}" class="group inline-flex items-center gap-2 text-slate-900 transition hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                        <h2 id="products-heading" class="mt-1 text-2xl font-extrabold">
                            @if (request('search'))
                                {{ __('Results for “:search”', ['search' => request('search')]) }}
                            @elseif (request('category'))
                                {{ $categories->firstWhere('slug', request('category'))?->name ?? __('Products') }}
                            @else
                                {{ __('Popular products') }}
                            @endif
                        </h2>
                        <svg class="mt-1 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                        </svg>
                    </a>
                </div>
                <div class="flex items-center gap-3">
                    <p class="text-sm text-slate-500">{{ trans_choice(':count item|:count items', $products->total(), ['count' => $products->total()]) }}</p>
                </div>
            </div>

            @if ($products->isNotEmpty())
                <div class="relative">
                    <div data-carousel-controls class="storefront-carousel-controls absolute inset-y-0 left-0 right-0 z-20 hidden items-center justify-between" dir="ltr" role="group" aria-label="{{ __('Product navigation') }}">
                        <button type="button"
                                data-carousel-prev
                                aria-controls="storefront-products-track"
                                aria-label="{{ __('Previous products') }}"
                                class="storefront-carousel-control">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                        <button type="button"
                                data-carousel-next
                                aria-controls="storefront-products-track"
                                aria-label="{{ __('Next products') }}"
                                class="storefront-carousel-control">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                    </div>

                    <div id="storefront-products-track" data-carousel-track dir="ltr" role="list" tabindex="0" aria-label="{{ __('Products') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
                        @foreach ($products as $product)
                            @php
                                $inStock = !isset($product->stock) || (int) $product->stock > 0;
                            @endphp
                            <article data-carousel-item role="listitem" dir="auto" class="group flex h-full min-w-0 flex-col overflow-hidden rounded-xl border {{ $product->is_ad ? 'border-amber-300 ring-1 ring-amber-200/70' : 'border-slate-200' }} bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                                <a href="{{ route('product.show', ['product' => $product->slug]) }}"
                                   class="relative flex aspect-square items-center justify-center overflow-hidden border-b border-slate-100 bg-white p-3 sm:p-4"
                                   aria-label="{{ __('View :product', ['product' => $product->name]) }}">
                                    <img src="{{ $product->imageUrl() }}"
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="h-full w-full object-contain transition duration-300 group-hover:scale-105">

                                    @if ($product->is_ad)
                                        <span class="absolute right-3 top-3 rounded-full bg-amber-300 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide text-slate-950 shadow-sm">
                                            {{ __('Sponsored') }}
                                        </span>
                                    @endif

                                </a>

                                <div class="flex flex-1 flex-col p-3 sm:p-4">
                                    <a href="{{ route('product.show', ['product' => $product->slug]) }}"
                                       class="line-clamp-2 min-h-12 break-words text-sm font-semibold text-slate-800 transition hover:text-indigo-700 sm:text-base">
                                        {{ $product->name }}
                                    </a>

                                    <p class="mt-1 truncate text-xs text-slate-500">
                                        {{ $product->vendor?->shop_name ?? __('HabeshaCart store') }}
                                    </p>

                                    <p class="mt-3 text-lg font-black text-slate-900">
                                        {{ number_format((float) $product->price, 2) }}
                                        <span class="text-xs font-bold text-slate-500">ETB</span>
                                    </p>

                                    @if ($inStock)
                                        <p class="mt-1 text-xs font-semibold text-emerald-700">{{ __('In stock') }}</p>
                                    @else
                                        <p class="mt-1 text-xs font-semibold text-rose-600">{{ __('Out of stock') }}</p>
                                    @endif

                                    <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="mt-2 text-center text-xs font-bold text-indigo-700 hover:underline">
                                        {{ __('View details') }}
                                    </a>

                                    <form action="{{ route('cart.add', $product->id) }}" method="POST" class="mt-auto pt-4">
                                        @csrf
                                        <button type="submit"
                                                @disabled(!$inStock)
                                                class="w-full rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500 sm:text-sm">
                                            {{ $inStock ? __('Add to cart') : __('Unavailable') }}
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div class="mt-8 min-w-0 overflow-x-auto">
                    {{ $products->links() }}
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-2xl font-bold text-indigo-700" aria-hidden="true">⌕</div>
                    <h3 class="mt-4 text-lg font-extrabold">{{ __('No products found') }}</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                        {{ __('Try another search or category. New products from our sellers will appear here as soon as they are approved.') }}
                    </p>
                    <a href="{{ route('home') }}" class="mt-5 inline-flex rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800">
                        {{ __('Clear filters') }}
                    </a>
                </div>
            @endif
        </section>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
