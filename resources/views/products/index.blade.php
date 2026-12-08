<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHOP - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 min-h-screen font-sans">

    <!-- Top Navigation Bar -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <h1 class="text-2xl font-black bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent tracking-wider">
                <a href="{{ route('products.index') }}">🛒 HABESHACART</a>
            </h1>
            
            <div class="flex items-center space-x-6">
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-5 py-2.5 font-bold text-indigo-700 transition hover:bg-indigo-100">
                    <span>🛍️ Cart</span>
                    @php
                        $cartCount = collect(session('cart', []))->sum('quantity');
                    @endphp
                    @if ($cartCount > 0)
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs w-6 h-6 rounded-full flex items-center justify-center font-extrabold shadow-md">
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('orders.index') }}" class="text-gray-700 hover:text-indigo-600 font-bold tracking-wide transition">
                    📦 MY ORDERS
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <!-- Category Filter Buttons -->
        <div class="flex space-x-3 mb-8 overflow-x-auto pb-2 scrollbar-none">
            <a href="{{ route('products.index') }}" 
               class="px-5 py-2.5 rounded-xl text-sm font-bold whitespace-nowrap transition shadow-sm {{ request('category') ? 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' : 'bg-indigo-600 text-white shadow-indigo-500/30' }}">
                📂 ALL PRODUCTS
            </a>
            @foreach($categories as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" 
                   class="px-5 py-2.5 rounded-xl text-sm font-bold whitespace-nowrap transition shadow-sm {{ request('category') == $category->slug ? 'bg-indigo-600 text-white shadow-indigo-500/30' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                    {{ strtoupper($category->name) }}
                </a>
            @endforeach
        </div>

        <!-- Products Grid -->
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 xl:grid-cols-4">
            @forelse($products as $product)
                <div class="group flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <!-- Product Image Box -->
                    <div class="relative flex aspect-square items-center justify-center overflow-hidden border-b border-slate-100 bg-white p-3 sm:p-4">
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}"
                             loading="lazy"
                             class="h-full w-full object-contain transition duration-300 group-hover:scale-105">

                        <span class="absolute left-3 top-3 rounded-full bg-black/60 px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest text-white backdrop-blur-md">
                            {{ $product->category?->name ?? 'GENERAL' }}
                        </span>
                    </div>

                    <!-- Product Details -->
                    <div class="flex flex-1 flex-col p-3 sm:p-4">
                        <div>
                            <h2 class="line-clamp-2 min-h-12 break-words text-sm font-semibold text-slate-800 transition group-hover:text-indigo-700 sm:text-base">
                                {{ strtoupper($product->name) }}
                            </h2>
                            <p class="mt-1 line-clamp-2 min-h-10 text-xs font-medium text-slate-500">
                                {{ $product->description }}
                            </p>
                        </div>

                        <div class="mt-auto border-t border-slate-100 pt-4">
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-slate-400">Price</span>
                                <span class="text-lg font-black text-indigo-700">
                                    {{ number_format($product->price, 2) }} ETB
                                </span>
                            </div>
                            <a href="{{ route('product.show', ['product' => $product->slug]) }}" class="mt-2 block text-center text-xs font-bold text-indigo-700 hover:underline">
                                {{ __('View details') }}
                            </a>
                            <form action="{{ route('cart.add', $product->id) }}" method="POST" class="mt-3">
                                @csrf
                                <button type="submit" class="w-full rounded-full bg-indigo-700 px-4 py-2.5 text-center text-xs font-black text-white shadow-sm transition hover:bg-indigo-800 active:scale-[0.98]">
                                    {{ __('Add to cart') }} 🛒
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-sm">
                    <div class="text-5xl mb-4">📭</div>
                    <h3 class="text-xl font-black text-gray-800 mb-2">NO PRODUCTS FOUND</h3>
                    <p class="text-gray-500 text-sm">THERE ARE NO PRODUCTS AVAILABLE IN THIS CATEGORY YET.</p>
                </div>
            @endforelse
        </div>
    </main>

</body>
</html>