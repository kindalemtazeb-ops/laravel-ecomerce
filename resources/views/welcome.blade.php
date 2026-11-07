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
        <section class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 px-6 py-10 text-white sm:px-10 sm:py-14">
                <div class="relative z-10 max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-amber-300">{{ __('HabeshaCart marketplace') }}</p>
                    <h1 class="mt-3 text-3xl font-black leading-tight sm:text-5xl">{{ __('Discover something great today.') }}</h1>
                    <p class="mt-4 max-w-xl text-sm leading-6 text-slate-200 sm:text-base">{{ __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers.') }}</p>
                    <a href="#products-section" class="mt-7 inline-flex items-center rounded-lg bg-amber-400 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-300">
                        {{ __('Shop products') }}
                        <span class="ml-2" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
                <div class="pointer-events-none absolute -right-10 -top-20 h-72 w-72 rounded-full border-[40px] border-white/5 sm:right-12 sm:top-1/2 sm:-translate-y-1/2"></div>
                <div class="pointer-events-none absolute -bottom-28 right-24 h-64 w-64 rounded-full bg-amber-400/10 blur-2xl"></div>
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
                <a href="{{ route('home', array_filter(['search' => request('search')])) }}" class="shrink-0 rounded-lg border px-4 py-3 text-sm font-bold transition {{ request('category') ? 'border-slate-200 bg-white text-slate-700 hover:border-indigo-300' : 'border-indigo-700 bg-indigo-700 text-white' }}">{{ __('All products') }}</a>
                @foreach ($categories as $category)
                    <a href="{{ route('home', array_filter(['category' => $category->slug, 'search' => request('search')])) }}" class="shrink-0 rounded-lg border px-4 py-3 text-sm font-bold transition {{ request('category') === $category->slug ? 'border-indigo-700 bg-indigo-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-indigo-300' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>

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
                        <article class="group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                            <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="relative flex aspect-square items-center justify-center overflow-hidden bg-slate-50 p-4" aria-label="{{ __('View :product', ['product' => $product->name]) }}">
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-slate-100 to-indigo-50 text-5xl font-black text-indigo-200" aria-hidden="true">H</div>
                                @endif
                                @if ($product->category)
                                    <span class="absolute bottom-3 left-3 max-w-[80%] truncate rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold text-slate-600 shadow-sm">{{ $product->category->name }}</span>
                                @endif
                            </a>
                            <div class="flex flex-1 flex-col p-3 sm:p-4">
                                <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="line-clamp-2 min-h-10 text-sm font-semibold text-slate-800 hover:text-indigo-700 sm:text-base">{{ $product->name }}</a>
                                <p class="mt-1 text-xs text-slate-500">{{ $product->vendor?->shop_name ?? __('HabeshaCart store') }}</p>
                                <p class="mt-3 text-lg font-black text-slate-900">{{ number_format((float) $product->price, 2) }} <span class="text-xs font-bold text-slate-500">ETB</span></p>
                                <p class="mt-1 text-xs font-medium text-emerald-700">{{ __('In stock') }}</p>
                                <form action="{{ route('cart.add', $product->id) }}" method="POST" class="mt-auto pt-4">
                                    @csrf
                                    <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 sm:text-sm">{{ __('Add to cart') }}</button>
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
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-2xl text-indigo-700" aria-hidden="true">⌕</div>
                    <h3 class="mt-4 text-lg font-extrabold">{{ __('No products found') }}</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Try another search or category. New products from our sellers will appear here as soon as they are approved.') }}</p>
                    <a href="{{ route('home') }}" class="mt-5 inline-flex rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">{{ __('Clear filters') }}</a>
                </div>
            @endif
        </section>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
