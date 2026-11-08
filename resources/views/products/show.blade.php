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
        <nav class="mb-5 text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-indigo-700">{{ __('Home') }}</a>
            <span class="mx-2" aria-hidden="true">/</span>
            @if ($product->category)
                <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-indigo-700">{{ $product->category->name }}</a>
                <span class="mx-2" aria-hidden="true">/</span>
            @endif
            <span class="text-slate-700">{{ $product->name }}</span>
        </nav>

        <article class="grid gap-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)]">
            <div class="flex min-h-72 items-center justify-center rounded-xl bg-slate-50 p-5 sm:min-h-[34rem]">
                @if ($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="max-h-[32rem] w-full object-contain">
                @else
                    <div class="flex h-64 w-full items-center justify-center rounded-lg bg-gradient-to-br from-slate-100 to-amber-50 text-7xl font-black text-amber-200" aria-hidden="true">H</div>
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
                    <p class="mt-2 text-sm font-semibold text-emerald-700">{{ __('In stock — :count available', ['count' => $product->stock]) }}</p>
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
                    <form action="{{ route('cart.add', $product->id) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-5 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">{{ __('Add to cart') }}</button>
                    </form>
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
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
