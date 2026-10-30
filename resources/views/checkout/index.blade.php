<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">
                <a href="{{ route('products.index') }}">🛒 My Shop</a>
            </h1>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold mb-6">Checkout & Shipping Details</h2>

        @if(session('error'))
            <div class="bg-red-100 text-red-700 p-4 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('checkout.store') }}" method="POST" class="bg-white shadow rounded-lg p-6 space-y-6">
            @csrf

            <div>
                <label class="block text-gray-700 font-semibold mb-2">Shipping Address</label>
                <input type="text" name="shipping_address" required placeholder="e.g. Debark, University Road" 
                       class="w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-3 border">
            </div>

            <div>
                <label class="block text-gray-700 font-semibold mb-2">Phone Number</label>
                <input type="text" name="phone" required placeholder="e.g. 0912345678" 
                       class="w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-3 border">
            </div>

            <div class="border-t pt-4">
                <h3 class="text-lg font-bold mb-2">Order Summary</h3>
                @php $total = 0; @endphp
                <ul class="divide-y divide-gray-200 mb-4">
                    @foreach(session('cart', []) as $details)
                        @php $total += $details['price'] * $details['quantity']; @endphp
                        <li class="py-2 flex justify-between text-gray-700">
                            <span>{{ $details['name'] }} (x{{ $details['quantity'] }})</span>
                            <span>{{ number_format($details['price'] * $details['quantity'], 2) }} ETB</span>
                        </li>
                    @endforeach
                </ul>
                <div class="flex justify-between font-bold text-xl text-gray-900 border-t pt-2">
                    <span>Total Amount:</span>
                    <span>{{ number_format($total, 2) }} ETB</span>
                </div>
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-lg transition">
                Place Order Now
            </button>
        </form>
    </main>

</body>
</html>