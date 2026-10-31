<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Commerce Shop</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <!-- Header Navigation -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">
                <a href="{{ route('products.index') }}">🛒 My Shop</a>
            </h1>
            <div>
                <a href="{{ route('cart.index') }}" class="text-gray-600 hover:text-gray-900 font-medium mr-4">
                    🛒 Cart ({{ count(session('cart', [])) }})
                </a>
                <a href="{{ route('orders.index') }}" class="text-gray-600 hover:text-gray-900 font-medium">
                    📦 My Orders
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-8">
        
        <!-- Category Filter Buttons -->
        <div class="flex space-x-2 mb-6 overflow-x-auto pb-2">
            <a href="{{ route('products.index') }}" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-sm font-semibold whitespace-nowrap">All Products</a>
            @foreach($categories as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" 
                   class="px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg text-sm font-semibold whitespace-nowrap">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>

        <!-- Products Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse($products as $product)
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="h-48 bg-gray-200 flex items-center justify-center overflow-hidden">
                        @if($product->image)
                            <!-- ዳታቤዝ ላይ ፎቶ ካለ የሰቀለውን ፎቶ ማሳያ -->
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @else
                            <!-- ፎቶ ከሌለ -->
                            <span class="text-gray-500">No Image</span>
                        @endif
                    </div>
                    <div class="p-4">
                        <!-- እዚህ ጋር ኤረር እንዳያመጣ Optional Chaining ተጨምሯል -->
                        <span class="text-xs text-indigo-600 uppercase font-semibold">
                            {{ $product->category?->name ?? 'Uncategorized' }}
                        </span>
                        <h2 class="text-lg font-bold text-gray-800 mt-1">{{ $product->name }}</h2>
                        <p class="text-gray-600 text-sm mt-1 line-clamp-2">{{ $product->description }}</p>
                        <div class="mt-4 flex items-center justify-between">
                            <span class="text-xl font-bold text-gray-900">{{ number_format($product->price, 2) }} ETB</span>
                            <a href="{{ route('cart.add', $product->id) }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 text-sm">
                                Add to Cart
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center text-gray-500 py-12">
                    No products found in this category.
                </div>
            @endforelse
        </div>
    </main>

</body>
</html>