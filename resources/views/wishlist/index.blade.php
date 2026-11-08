<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Wishlist') }} - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    @include('layouts.storefront-header')

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('Account') }}</p>
        <h1 class="mb-6 mt-1 text-2xl font-black text-slate-950 sm:text-3xl">❤️ {{ __('My wishlist') }}</h1>

        @if(session('success'))
            <div class="bg-emerald-500 text-white p-3 rounded-xl text-xs mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($wishlists->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <p class="text-gray-500 text-sm">{{ __('Your wishlist is empty.') }}</p>
                <a href="{{ url('/') }}" class="inline-block mt-4 bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow">{{ __('Browse products') }}</a>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach($wishlists as $item)
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md sm:p-5">
                        <div>
                            <a href="{{ route('product.show', ['product' => $item->product->slug]) }}" class="mb-3 flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-slate-50 p-3">
                                @if($item->product->image)
                                    <img src="{{ asset('storage/' . $item->product->image) }}" alt="{{ $item->product->name }}" loading="lazy" class="h-full w-full object-contain">
                                @else
                                    <span class="text-2xl" aria-hidden="true">🛍️</span>
                                @endif
                            </a>
                            <h3 class="font-bold text-sm text-gray-900 line-clamp-1">{{ $item->product->name }}</h3>
                            <p class="mt-1 text-base font-black text-slate-950">{{ number_format($item->product->price, 2) }} ETB</p>
                        </div>
                        <div class="mt-4 flex gap-2">
                            <form action="{{ route('cart.add', $item->product->id) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400">🛒 {{ __('Add to cart') }}</button>
                            </form>
                            <form action="{{ route('wishlist.toggle', $item->product->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-rose-50 text-rose-600 text-xs font-bold p-2 rounded-xl hover:bg-rose-100">🗑️</button>
                            </form>
                        </main>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @include('layouts.storefront-footer')
</body>
</html>