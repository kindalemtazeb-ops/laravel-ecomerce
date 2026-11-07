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

    <div class="max-w-7xl mx-auto px-4 py-10">
        <h1 class="text-2xl font-black text-gray-900 mb-6">❤️ {{ __('My wishlist') }}</h1>

        @if(session('success'))
            <div class="bg-emerald-500 text-white p-3 rounded-xl text-xs mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($wishlists->isEmpty())
            <div class="bg-white rounded-3xl p-8 text-center shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">{{ __('Your wishlist is empty.') }}</p>
                <a href="{{ url('/') }}" class="inline-block mt-4 bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow">{{ __('Browse products') }}</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
                @foreach($wishlists as $item)
                    <div class="bg-white rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
                        <div>
                            <a href="{{ route('product.show', ['product' => $item->product->slug]) }}" class="mb-3 flex h-44 items-center justify-center overflow-hidden rounded-xl bg-slate-50">
                                @if($item->product->image)
                                    <img src="{{ asset('storage/' . $item->product->image) }}" alt="{{ $item->product->name }}" loading="lazy" class="h-full w-full object-contain">
                                @else
                                    <span class="text-2xl" aria-hidden="true">🛍️</span>
                                @endif
                            </a>
                            <h3 class="font-bold text-sm text-gray-900 line-clamp-1">{{ $item->product->name }}</h3>
                            <p class="text-indigo-600 font-black text-base mt-1">{{ number_format($item->product->price, 2) }} ETB</p>
                        </div>
                        <div class="mt-4 flex gap-2">
                            <form action="{{ route('cart.add', $item->product->id) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full bg-indigo-600 text-white text-xs font-bold py-2 rounded-xl">🛒 {{ __('Add to cart') }}</button>
                            </form>
                            <form action="{{ route('wishlist.toggle', $item->product->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-rose-50 text-rose-600 text-xs font-bold p-2 rounded-xl hover:bg-rose-100">🗑️</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @include('layouts.storefront-footer')
</body>
</html>