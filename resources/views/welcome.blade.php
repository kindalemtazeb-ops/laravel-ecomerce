<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ __('Shop trusted local stores and find great products on HabeshaCart.') }}">
    <title>{{ request('search') ? __('Search results') : (request('category') ? __('Shop by category') : __('Shop online')) }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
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

    <main>
        <section class="relative overflow-hidden bg-slate-950 text-white">
            <div class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                <div class="overflow-hidden rounded-3xl border border-white/15 bg-slate-900 shadow-2xl">
                    <img src="{{ asset('images/hero-marketplace.png') }}"
                         alt="{{ __('HabeshaCart online marketplace and local shopping') }}"
                         onerror="this.style.display='none';"
                         class="h-auto w-full object-cover object-center">
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <a href="#products-section" class="rounded-2xl border border-amber-400/50 bg-slate-900/90 p-4 text-left backdrop-blur-sm transition hover:border-amber-400">
                        <p class="text-[11px] font-black tracking-wider text-amber-400">01 {{ __('VERIFIED SELLERS') }}</p>
                        <p class="mt-1 text-sm font-extrabold text-white">{{ __('Trusted Local Shops') }}</p>
                        <p class="mt-0.5 text-xs text-slate-300">{{ __('Quality goods from Ethiopian merchants') }}</p>
                    </a>

                    <a href="#categories-heading" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                        <p class="text-[11px] font-black tracking-wider text-sky-300">02 {{ __('CATEGORIES') }}</p>
                        <p class="mt-1 text-sm font-extrabold text-white">{{ __('Everyday Essentials') }}</p>
                        <p class="mt-0.5 text-xs text-slate-300">{{ __('Filter quickly by category or search') }}</p>
                    </a>

                    <a href="{{ route('cart.index') }}" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                        <p class="text-[11px] font-black tracking-wider text-emerald-300">03 {{ __('ETB CHECKOUT') }}</p>
                        <p class="mt-1 text-sm font-extrabold text-white">{{ __('Simple Shopping Cart') }}</p>
                        <p class="mt-0.5 text-xs text-slate-300">{{ __('Clear pricing in Ethiopian Birr') }}</p>
                    </a>

                    <a href="{{ route('vendor.register') }}" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                        <p class="text-[11px] font-black tracking-wider text-indigo-300">04 {{ __('MARKETPLACE') }}</p>
                        <p class="mt-1 text-sm font-extrabold text-white">{{ __('Open Your Storefront') }}</p>
                        <p class="mt-0.5 text-xs text-slate-300">{{ __('Reach customers across Ethiopia') }}</p>
                    </a>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="categories-heading">
            <div class="mb-4 flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Find what you need') }}</p>
                    <h2 id="categories-heading" class="mt-1 text-xl font-extrabold">{{ __('Shop by category') }}</h2>
                </div>
                <a href="{{ route('products.index') }}" class="text-sm font-bold text-indigo-700 hover:text-indigo-900">{{ __('Browse all') }}</a>
            </div>

            <div class="flex gap-3 overflow-x-auto pb-2">
                <a href="{{ route('home', array_filter(['search' => request('search')])) }}"
                   class="shrink-0 rounded-lg border px-4 py-2.5 text-sm font-bold transition {{ !request('category') ? 'border-indigo-700 bg-indigo-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-indigo-300' }}">
                    {{ __('All products') }}
                </a>

                @foreach ($categories as $category)
                    <a href="{{ route('home', array_filter(['category' => $category->slug, 'search' => request('search')])) }}"
                       class="shrink-0 rounded-lg border px-4 py-2.5 text-sm font-bold transition {{ request('category') === $category->slug ? 'border-indigo-700 bg-indigo-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-indigo-300' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>

        @if (isset($sponsoredProducts) && $sponsoredProducts->isNotEmpty())
            <section class="mx-auto max-w-7xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="sponsored-heading">
                <div class="rounded-2xl border border-amber-300/80 bg-gradient-to-r from-amber-50/90 via-white to-amber-50/70 p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="inline-flex items-center rounded-full bg-amber-300 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-slate-950">
                                {{ __('Sponsored') }}
                            </span>
                            <h2 id="sponsored-heading" class="mt-1 text-xl font-extrabold text-slate-950">{{ __('Featured & Sponsored Products') }}</h2>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-6">
                        @foreach ($sponsoredProducts as $adProduct)
                            <article class="group flex flex-col overflow-hidden rounded-xl border border-amber-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                <a href="{{ route('product.show', ['product' => $adProduct->slug]) }}"
                                   class="relative flex aspect-square items-center justify-center overflow-hidden bg-slate-50 p-3"
                                   aria-label="{{ __('View :product', ['product' => $adProduct->name]) }}">
                                    @if ($adProduct->image)
                                        <img src="{{ asset('storage/' . $adProduct->image) }}"
                                             alt="{{ $adProduct->name }}"
                                             loading="lazy"
                                             class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center rounded-lg bg-gradient-to-br from-amber-50 to-indigo-50 text-3xl font-black text-indigo-300" aria-hidden="true">
                                            {{ strtoupper(substr($adProduct->name, 0, 1)) ?: 'H' }}
                                        </div>
                                    @endif

                                    <span class="absolute right-2 top-2 rounded-full bg-amber-300 px-2 py-0.5 text-[10px] font-black uppercase text-slate-950 shadow-sm">
                                        {{ __('Ad') }}
                                    </span>
                                </a>

                                <div class="flex flex-1 flex-col p-3">
                                    <a href="{{ route('product.show', ['product' => $adProduct->slug]) }}"
                                       class="line-clamp-2 text-xs font-bold text-slate-800 transition hover:text-indigo-700 sm:text-sm">
                                        {{ $adProduct->name }}
                                    </a>

                                    <p class="mt-1 truncate text-[11px] text-slate-500">
                                        {{ $adProduct->vendor?->shop_name ?? __('HabeshaCart store') }}
                                    </p>

                                    <p class="mt-2 text-sm font-black text-slate-900">
                                        {{ number_format((float) $adProduct->price, 2) }}
                                        <span class="text-[11px] font-bold text-slate-500">ETB</span>
                                    </p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section id="products-section" class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8" aria-labelledby="products-heading">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-slate-500">
                        @if (request('search'))
                            {{ __('Search results') }}
                        @elseif (request('category'))
                            {{ __('Selected category') }}
                        @else
                            {{ __('Picked for you') }}
                        @endif
                    </p>
                    <h2 id="products-heading" class="mt-1 text-2xl font-extrabold">
                        @if (request('search'))
                            {{ __('Results for “:search”', ['search' => request('search')]) }}
                        @elseif (request('category'))
                            {{ $categories->firstWhere('slug', request('category'))?->name ?? __('Products') }}
                        @else
                            {{ __('Popular products') }}
                        @endif
                    </h2>
                </div>
                <p class="text-sm text-slate-500">{{ trans_choice(':count item|:count items', $products->total(), ['count' => $products->total()]) }}</p>
            </div>

            @if ($products->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
                    @foreach ($products as $product)
                        @php
                            $inStock = !isset($product->stock) || (int) $product->stock > 0;
                        @endphp
                        <article class="group flex flex-col overflow-hidden rounded-xl border {{ $product->is_ad ? 'border-amber-300 ring-1 ring-amber-200/70' : 'border-slate-200' }} bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                            <a href="{{ route('product.show', ['product' => $product->slug]) }}"
                               class="relative flex aspect-square items-center justify-center overflow-hidden bg-slate-50 p-4"
                               aria-label="{{ __('View :product', ['product' => $product->name]) }}">
                                @if ($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}"
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="flex h-full w-full items-center justify-center rounded-lg bg-gradient-to-br from-slate-100 to-indigo-50 text-5xl font-black text-indigo-300" aria-hidden="true">
                                        {{ strtoupper(substr($product->name, 0, 1)) ?: 'H' }}
                                    </div>
                                @endif

                                @if ($product->is_ad)
                                    <span class="absolute right-3 top-3 rounded-full bg-amber-300 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide text-slate-950 shadow-sm">
                                        {{ __('Sponsored') }}
                                    </span>
                                @endif

                                @if ($product->category)
                                    <span class="absolute bottom-3 left-3 max-w-[85%] truncate rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold text-slate-700 shadow-sm">
                                        {{ $product->category->name }}
                                    </span>
                                @endif
                            </a>

                            <div class="flex flex-1 flex-col p-3 sm:p-4">
                                <a href="{{ route('product.show', ['product' => $product->slug]) }}"
                                   class="line-clamp-2 min-h-10 text-sm font-semibold text-slate-800 transition hover:text-indigo-700 sm:text-base">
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

                <div class="mt-8">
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
