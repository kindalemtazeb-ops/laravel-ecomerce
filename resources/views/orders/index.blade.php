<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - My Shop</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">
                <a href="{{ route('products.index') }}">🛒 My Shop</a>
            </h1>
            <a href="{{ route('products.index') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Back to Shop</a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">My Order History</h2>

        @forelse($orders as $order)
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <div class="flex justify-between items-center border-b pb-4 mb-4">
                    <div>
                        <span class="text-sm text-gray-500">Order ID:</span>
                        <span class="font-bold text-gray-800">#{{ $order->id }}</span>
                        <span class="ml-4 text-sm text-gray-500">Date:</span>
                        <span class="text-gray-700">{{ $order->created_at->format('M d, Y - H:i') }}</span>
                    </div>
                    <div>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full 
                            {{ $order->status == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <p class="text-sm text-gray-600"><strong>Shipping Address:</strong> {{ $order->shipping_address }}</p>
                    <p class="text-sm text-gray-600"><strong>Phone Number:</strong> {{ $order->phone }}</p>
                </div>

                <div class="border-t pt-4">
                    <h4 class="text-sm font-semibold text-gray-700 mb-2">Order Items:</h4>
                    <ul class="divide-y divide-gray-200">
                        @foreach($order->items as $item)
                            <li class="py-2 flex justify-between text-sm">
                                <span class="text-gray-800">Product ID: {{ $item->product_id }} (Qty: {{ $item->quantity }})</span>
                                <span class="font-medium text-gray-900">{{ number_format($item->price * $item->quantity, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="border-t mt-4 pt-4 flex justify-between items-center">
                    <span class="font-bold text-gray-800">Total Amount:</span>
                    <span class="text-xl font-bold text-indigo-600">{{ number_format($order->total_price, 2) }} ETB</span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg shadow-md p-12 text-center text-gray-500">
                <p class="text-lg mb-4">You have not placed any orders yet.</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2 rounded-lg">
                    Start Shopping
                </a>
            </div>
        @endforelse
    </main>

</body>
</html>