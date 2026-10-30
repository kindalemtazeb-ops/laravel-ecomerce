<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">
                <a href="{{ route('products.index') }}">🛒 My Shop</a>
            </h1>
            <a href="{{ route('cart.index') }}" class="text-indigo-600 font-medium">
                Cart ({{ count(session('cart', [])) }})
            </a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold mb-6">Your Shopping Cart</h2>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('cart') && count(session('cart')) > 0)
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-200 text-gray-700 uppercase text-sm">
                            <th class="py-3 px-4">Product</th>
                            <th class="py-3 px-4">Price</th>
                            <th class="py-3 px-4">Quantity</th>
                            <th class="py-3 px-4">Total</th>
                            <th class="py-3 px-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @php $total = 0 @endphp
                        @foreach(session('cart') as $id => $details)
                            @php $total += $details['price'] * $details['quantity'] @endphp
                            <tr>
                                <td class="py-4 px-4 font-semibold text-gray-800">{{ $details['name'] }}</td>
                                <td class="py-4 px-4 text-gray-600">{{ number_format($details['price'], 2) }} ETB</td>
                                <td class="py-4 px-4 text-gray-600">{{ $details['quantity'] }}</td>
                                <td class="py-4 px-4 font-bold text-gray-800">{{ number_format($details['price'] * $details['quantity'], 2) }} ETB</td>
                                <td class="py-4 px-4">
                                    <form action="{{ route('cart.remove') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $id }}">
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-semibold">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
        <div class="p-6 bg-gray-50 flex justify-between items-center border-t">
    <span class="text-xl font-bold text-gray-900">
        Total: {{ number_format($total, 2) }} ETB
    </span>

    <!-- እዚህ ቦታ ላይ ተካው 👇 -->
    <a href="{{ route('checkout.index') }}" class="bg-green-600 hover:bg-green-700 text-white font-bold px-6 py-3 rounded-lg">
        Proceed to Checkout
    </a>
</div>
            </div>
        @else
            <div class="text-center bg-white p-12 rounded-lg shadow">
                <p class="text-gray-500 text-lg mb-4">Your cart is empty!</p>
                <a href="{{ route('products.index') }}" class="bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold">Start Shopping</a>
            </div>
        @endif
    </main>

</body>
</html>