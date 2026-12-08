<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ __('Shop trusted local stores and find great products on HabeshaCart.') }}">
    <title>{{ __('Shop') }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#eaeded] font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    @if ($errors->any())
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8" role="alert">
            <ul class="list-inside list-disc rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-800">{{ __('HabeshaCart marketplace') }}</p>
                <h1 class="mt-1 text-2xl font-black sm:text-3xl">{{ __('Shop') }}</h1>
                @if (request()->filled('search'))
                    <p class="mt-1 text-sm text-slate-600">{{ __('Results for “:search”', ['search' => request('search')]) }}</p>
                @endif
            </div>
            <p class="text-sm text-slate-600">
                {{ trans_choice(':count item|:count items', $products->total(), ['count' => $products->total()]) }}
            </p>
        </div>

        <div class="mb-4 lg:hidden">
            <button type="button"
                    data-shop-filter-toggle
                    aria-controls="shop-filter-panel"
                    aria-expanded="false"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 shadow-sm">
                <span aria-hidden="true">☷</span>
                {{ __('Filters') }}
            </button>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <aside aria-label="{{ __('Filters') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <form action="{{ route('products.index') }}" method="GET">
                    @if (request()->filled('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                    <div id="shop-filter-panel" data-shop-filter-panel class="hidden space-y-5 lg:block">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <h2 class="text-base font-extrabold">{{ __('Filters') }}</h2>
                            <a href="{{ route('products.index') }}" class="text-xs font-semibold text-teal-800 underline">{{ __('Clear filters') }}</a>
                        </div>

                        <div class="space-y-3">
                            <label for="shop-category" class="block text-sm font-bold">{{ __('Category') }}</label>
                            <select id="shop-category" name="category" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                                <option value="">{{ __('All categories') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                                        {{ __($category->name) }}
                                    </option>
                                    @foreach ($category->children as $subcategory)
                                        <option value="{{ $subcategory->slug }}" @selected(request('category') === $subcategory->slug)>
                                            — {{ __($subcategory->name) }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>

                            @php($selectedDepartment = $categories->firstWhere('slug', request('category')))
                            @if ($selectedDepartment?->children->isNotEmpty())
                                <label for="shop-subcategory" class="block text-sm font-bold">{{ __('Subcategory') }}</label>
                                <select id="shop-subcategory" name="subcategory" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                                    <option value="">{{ __('All subcategories') }}</option>
                                    @foreach ($selectedDepartment->children as $subcategory)
                                        <option value="{{ $subcategory->slug }}" @selected(request('subcategory') === $subcategory->slug)>
                                            {{ __($subcategory->name) }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="text-sm font-bold">{{ __('Price range') }} (ETB)</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="sr-only" for="shop-min-price">{{ __('Min price') }}</label>
                                <input id="shop-min-price" type="number" name="min_price" min="0" step="0.01" value="{{ request('min_price') }}" placeholder="{{ __('Min price') }}" class="min-w-0 rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                                <label class="sr-only" for="shop-max-price">{{ __('Max price') }}</label>
                                <input id="shop-max-price" type="number" name="max_price" min="0" step="0.01" value="{{ request('max_price') }}" placeholder="{{ __('Max price') }}" class="min-w-0 rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                            </div>
                        </fieldset>

                        @if ($vendors->isNotEmpty())
                            <div class="space-y-3">
                                <label for="shop-vendor" class="block text-sm font-bold">{{ __('Seller') }}</label>
                                <select id="shop-vendor" name="vendor" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                                    <option value="">{{ __('All sellers') }}</option>
                                    @foreach ($vendors as $vendor)
                                        <option value="{{ $vendor->id }}" @selected((string) request('vendor') === (string) $vendor->id)>
                                            {{ $vendor->shop_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="space-y-3">
                            <label for="shop-sort" class="block text-sm font-bold">{{ __('Sort by') }}</label>
                            <select id="shop-sort" name="sort" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                                <option value="featured" @selected(request('sort', 'featured') === 'featured')>{{ __('Featured') }}</option>
                                <option value="newest" @selected(request('sort') === 'newest')>{{ __('Newest') }}</option>
                                <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('Price: low to high') }}</option>
                                <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('Price: high to low') }}</option>
                                <option value="name_asc" @selected(request('sort') === 'name_asc')>{{ __('Name: A to Z') }}</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-teal-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-teal-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-800">
                            {{ __('Apply filters') }}
                        </button>
                    </div>
                </form>
            </aside>

            <section aria-label="{{ __('Products') }}" class="min-w-0">
                @if ($products->isNotEmpty())
                    <div class="space-y-4">
                        @foreach ($products as $product)
                            <article class="grid min-w-0 gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[10rem_minmax(0,1fr)_10rem] sm:items-center sm:gap-6">
                                <a href="{{ route('product.show', ['product' => $product->slug]) }}"
                                   class="flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-slate-50 p-3"
                                   aria-label="{{ __('View :product', ['product' => $product->name]) }}">
                                    <img src="{{ $product->imageUrl() }}"
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="h-full w-full object-contain transition duration-300 hover:scale-105">
                                </a>

                                <div class="flex min-w-0 flex-col gap-2">
                                    @if ($product->is_ad)
                                        <span class="w-fit rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-amber-900">{{ __('Sponsored') }}</span>
                                    @endif
                                    <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="line-clamp-2 text-base font-bold text-slate-900 hover:text-teal-800 sm:text-lg">
                                        {{ $product->name }}
                                    </a>
                                    <p class="line-clamp-2 text-sm leading-5 text-slate-600">
                                        {{ $product->description ?: __('No description available') }}
                                    </p>
                                    <p class="truncate text-xs text-slate-600">
                                        {{ __('Seller') }}:
                                        <span class="font-semibold text-slate-800">{{ $product->vendor?->shop_name ?? __('HabeshaCart store') }}</span>
                                    </p>
                                    <p class="flex flex-wrap items-center gap-x-2 text-xs text-slate-600">
                                        <span class="text-amber-500" aria-hidden="true">★★★★★</span>
                                        <span>{{ __('Not rated yet') }}</span>
                                    </p>
                                </div>

                                <div class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:border-t-0 sm:border-s sm:border-slate-200 sm:pt-0 sm:ps-4">
                                    <p class="text-xl font-black text-slate-950">
                                        {{ number_format((float) $product->price, 2) }}
                                        <span class="text-xs font-bold text-slate-500">ETB</span>
                                    </p>
                                    @if ($product->stock > 0)
                                        <p class="text-xs font-semibold text-emerald-700">{{ __('In stock') }}</p>
                                    @else
                                        <p class="text-xs font-semibold text-rose-700">{{ __('Out of stock') }}</p>
                                    @endif
                                    <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="rounded-full border border-slate-300 px-3 py-2 text-center text-xs font-bold text-slate-800 transition hover:bg-slate-50">
                                        {{ __('See options') }}
                                    </a>
                                    <form action="{{ route('cart.add', $product->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" @disabled($product->stock < 1) class="w-full rounded-full border border-amber-400 bg-amber-300 px-3 py-2 text-xs font-extrabold text-slate-900 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500">
                                            {{ $product->stock > 0 ? __('Add to cart') : __('Unavailable') }}
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-6 min-w-0 overflow-x-auto">
                        {{ $products->links() }}
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-2xl font-bold text-teal-800" aria-hidden="true">⌕</div>
                        <h2 class="mt-4 text-lg font-extrabold">{{ __('No products found') }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                            {{ __('Try another search or category. New products from our sellers will appear here as soon as they are approved.') }}
                        </p>
                        <a href="{{ route('products.index') }}" class="mt-5 inline-flex rounded-lg bg-teal-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal-900">
                            {{ __('Clear filters') }}
                        </a>
                    </div>
                @endif
            </section>
        </div>
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
