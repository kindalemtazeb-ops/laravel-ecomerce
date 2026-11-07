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
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 px-5 py-2.5 rounded-xl font-bold transition">
                    <span>🛍️ Cart</span>
                    @php
                        $cartCount = count(session('cart', []));
                    @endphp
                    @if($cartCount > 0)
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
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse($products as $product)
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300 flex flex-col group">
                    
                    <!-- Product Image Box -->
                    <div class="relative h-56 bg-gray-100 overflow-hidden flex items-center justify-center">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        @else
                            <span class="text-gray-400 font-medium text-sm">No Image</span>
                        @endif

                        <span class="absolute top-3 left-3 bg-black/60 backdrop-blur-md text-white text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-widest">
                            {{ $product->category?->name ?? 'GENERAL' }}
                        </span>
                    </div>

                    <!-- Product Details -->
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <h2 class="text-lg font-black text-gray-900 mb-1 group-hover:text-indigo-600 transition">
                                {{ strtoupper($product->name) }}
                            </h2>
                            <p class="text-gray-500 text-xs font-medium line-clamp-2 mb-4">
                                {{ $product->description }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex items-center justify-between mt-auto">
                            <div>
                                <span class="text-[10px] text-gray-400 font-bold block uppercase">Price</span>
                                <span class="text-lg font-black text-indigo-600">
                                    {{ number_format($product->price, 2) }} ETB
                                </span>
                            </div>
                            <a href="{{ route('cart.add', $product->id) }}" 
                               class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2.5 rounded-xl text-xs font-black shadow-md shadow-blue-500/20 transition transform active:scale-95">
                                ADD TO CART 🛒
                            </a>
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