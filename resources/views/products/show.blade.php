<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.storefront-header')

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <x-back-button :fallback="route('home')" />
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-indigo-700">{{ __('Home') }}</a>
                <span class="mx-2" aria-hidden="true">/</span>
                @if ($product->category)
                    <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-indigo-700">{{ __($product->category->name) }}</a>
                    <span class="mx-2" aria-hidden="true">/</span>
                @endif
                <span class="text-slate-700">{{ $product->name }}</span>
            </nav>
        </div>

        <article class="grid gap-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)]">
            @php($productImages = $product->imageUrls())
            <div>
                <div class="flex min-h-72 items-center justify-center rounded-xl bg-slate-50 p-5 sm:min-h-[34rem]">
                    <img id="product-gallery-main-image" src="{{ $productImages[0] }}" alt="{{ $product->name }}" class="max-h-[32rem] w-full object-contain">
                </div>
                @if (count($productImages) > 1)
                    <div class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Product images') }}">
                        @foreach ($productImages as $imageIndex => $imageUrl)
                            <button type="button"
                                    data-product-gallery-image="{{ $imageUrl }}"
                                    aria-label="{{ __('View image :number', ['number' => $imageIndex + 1]) }}"
                                    class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white p-1 transition hover:border-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600">
                                <img src="{{ $imageUrl }}" alt="" class="h-full w-full object-contain">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex flex-col">
                @if ($product->category)
                    <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="text-xs font-bold uppercase tracking-widest text-indigo-700 hover:underline">{{ $product->category->name }}</a>
                @endif
                <h1 class="mt-2 text-2xl font-extrabold leading-tight sm:text-3xl">{{ $product->name }}</h1>
                <p class="mt-3 text-sm text-slate-600">{{ __('Sold by') }} <span class="font-semibold text-slate-800">{{ $product->vendor?->shop_name ?? __('HabeshaCart store') }}</span></p>
                <div class="my-6 border-y border-slate-200 py-5">
                    <p class="text-3xl font-black">{{ number_format((float) $product->price, 2) }} <span class="text-base font-bold text-slate-500">ETB</span></p>
                    @if ($product->stock > 0)
                        <p class="mt-2 text-sm font-semibold text-emerald-700">{{ __('In stock — :count available', ['count' => $product->stock]) }}</p>
                    @else
                        <p class="mt-2 text-sm font-semibold text-rose-700">{{ __('This product is no longer available.') }}</p>
                    @endif
                </div>

                @if ($product->description)
                    <h2 class="text-sm font-extrabold">{{ __('About this item') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $product->description }}</p>
                @endif

                <div class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                    <p class="flex items-start gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span><span>{{ __('Available from a trusted local seller') }}</span></p>
                    <p class="flex items-start gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span><span>{{ __('Secure checkout with local payment options') }}</span></p>
                </div>

                <div class="mt-auto flex flex-col gap-3 pt-6 sm:flex-row">
                    @if ($product->stock > 0)
                        <form action="{{ route('cart.add', $product->id) }}" method="POST" class="flex flex-1 items-center gap-3">
                            @csrf
                            <label for="quantity" class="sr-only">{{ __('Quantity') }}</label>
                            <input id="quantity" type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="{{ $product->stock }}" step="1" required class="w-20 rounded-full border border-slate-300 px-3 py-3 text-center text-sm font-bold">
                            <button type="submit" class="flex-1 rounded-full border border-amber-400 bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">{{ __('Add to cart') }}</button>
                        </form>
                    @endif
                    @auth
                        <form action="{{ route('wishlist.toggle', $product->id) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-800 transition hover:bg-slate-50">{{ __('Add to wishlist') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="flex-1 rounded-full border border-slate-300 bg-white px-5 py-3 text-center text-sm font-bold text-slate-800 transition hover:bg-slate-50">{{ __('Sign in to save') }}</a>
                    @endauth
                </div>
            </div>
        </article>

        @if ($relatedProducts->isNotEmpty())
            <section class="mt-10" aria-labelledby="related-products-heading">
                <h2 id="related-products-heading" class="mb-4 text-xl font-black text-slate-950">{{ __('Related products') }}</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
                    @foreach ($relatedProducts as $relatedProduct)
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <a href="{{ route('product.show', ['product' => $relatedProduct->slug]) }}"
                               class="flex aspect-square items-center justify-center bg-slate-50 p-3"
                               aria-label="{{ __('View :product', ['product' => $relatedProduct->name]) }}">
                                <img src="{{ $relatedProduct->imageUrl() }}" alt="{{ $relatedProduct->name }}" loading="lazy" class="h-full w-full object-contain">
                            </a>
                            <div class="flex flex-1 flex-col gap-2 p-3">
                                <a href="{{ route('product.show', ['product' => $relatedProduct->slug]) }}" class="line-clamp-2 text-sm font-bold text-slate-800 hover:text-indigo-700">
                                    {{ $relatedProduct->name }}
                                </a>
                                <p class="truncate text-xs text-slate-500">{{ $relatedProduct->vendor?->shop_name ?? __('HabeshaCart store') }}</p>
                                <p class="text-sm font-black text-slate-900">{{ number_format((float) $relatedProduct->price, 2) }} ETB</p>
                                <a href="{{ route('product.show', ['product' => $relatedProduct->slug]) }}" class="mt-auto text-sm font-bold text-indigo-700 hover:underline">
                                    {{ __('View details') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    @include('layouts.storefront-footer')
    <script>
        document.querySelectorAll('[data-product-gallery-image]').forEach(function (thumbnail) {
            thumbnail.addEventListener('click', function () {
                const mainImage = document.getElementById('product-gallery-main-image');

                if (mainImage instanceof HTMLImageElement) {
                    mainImage.src = thumbnail.dataset.productGalleryImage;
                }
            });
        });
    </script>
</body>
</html>
