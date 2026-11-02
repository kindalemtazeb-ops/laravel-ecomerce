<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHOPPING CART - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen font-sans antialiased">

    <!-- Top Navigation Bar -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <h1 class="text-2xl font-black bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent tracking-wider">
                <a href="{{ url('/') }}">🛒 HABESHACART</a>
            </h1>
            
            <div class="flex items-center space-x-6">
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-2 bg-indigo-50 text-indigo-700 px-5 py-2.5 rounded-xl font-bold transition">
                    <span>🛍️ Cart</span>
                    @php
                        $cartCount = session('cart') ? count(session('cart')) : 0;
                    @endphp
                    @if($cartCount > 0)
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs w-6 h-6 rounded-full flex items-center justify-center font-extrabold shadow-md">
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('login') }}" class="text-gray-700 hover:text-indigo-600 font-bold tracking-wide transition">
                    🔑 LOGIN
                </a>
                <a href="{{ url('/vendor/register') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold px-4 py-2 rounded-md transition shadow-sm">
                    Register now
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-3xl font-black text-gray-900 tracking-tight">YOUR SHOPPING CART</h2>
            <a href="{{ url('/') }}" class="text-indigo-600 hover:text-indigo-800 font-bold text-sm transition">
                ← Continue Shopping
            </a>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl mb-6 font-bold text-sm shadow-sm flex items-center gap-3">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        @if(session('cart') && count(session('cart')) > 0)
            <div class="bg-white shadow-sm border border-gray-100 rounded-3xl overflow-hidden mb-8">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/75 text-gray-400 uppercase text-[11px] font-black tracking-widest border-b border-gray-100">
                            <th class="py-4 px-6">Product Item</th>
                            <th class="py-4 px-6">Price</th>
                            <th class="py-4 px-6">Quantity</th>
                            <th class="py-4 px-6">Total</th>
                            <th class="py-4 px-6 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $grandTotal = 0; @endphp
                        @foreach(session('cart') as $id => $details)
                            @php 
                                $subtotal = $details['price'] * $details['quantity'];
                                $grandTotal += $subtotal; 
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <!-- Product Info -->
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-4">
                                        @if(isset($details['image']) && $details['image'])
                                            <img src="{{ asset('storage/' . $details['image']) }}" alt="{{ $details['name'] }}" class="w-14 h-14 object-cover rounded-xl border border-gray-100 shadow-sm">
                                        @else
                                            <div class="w-14 h-14 bg-gray-100 rounded-xl flex items-center justify-center text-xs font-bold text-gray-400">IMG</div>
                                        @endif
                                        <div>
                                            <h4 class="font-black text-gray-900 text-base uppercase">{{ $details['name'] }}</h4>
                                            <span class="text-xs text-gray-400 font-medium">Verified Item</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Price -->
                                <td class="py-4 px-6 text-gray-600 font-bold text-sm">
                                    ${{ number_format($details['price'], 2) }}
                                </td>

                                <!-- Quantity Update Form -->
                                <td class="py-4 px-6">
                                    <form action="{{ route('cart.update', $id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $details['quantity'] }}" min="1" class="w-16 px-2 py-1.5 border border-gray-300 rounded-xl text-sm text-center font-bold">
                                        <button type="submit" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded-xl hover:bg-gray-800 font-bold transition">አድስ</button>
                                    </form>
                                </td>

                                <!-- Total -->
                                <td class="py-4 px-6 font-black text-indigo-600 text-base">
                                    ${{ number_format($subtotal, 2) }}
                                </td>

                                <!-- Remove Action -->
                                <td class="py-4 px-6 text-center">
                                    <form action="{{ route('cart.remove', $id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 flex items-center justify-center transition mx-auto shadow-sm font-bold" title="Remove Item">
                                            🗑️
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Cart Footer Summary -->
                <div class="p-8 bg-gray-50/75 flex flex-col sm:flex-row justify-between items-center gap-6 border-t border-gray-100">
                    <div>
                        <span class="text-xs font-bold text-gray-400 block uppercase tracking-wider">Total Cart Amount</span>
                        <span class="text-3xl font-black text-gray-900">
                            ${{ number_format($grandTotal, 2) }} <span class="text-indigo-600 text-xl">USD</span>
                        </span>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="w-full sm:w-auto bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white font-black px-8 py-4 rounded-2xl shadow-xl shadow-green-500/20 transition transform active:scale-95 text-center tracking-wide block">
    PROCEED TO CHECKOUT 🔒
</a>
                </div>
            </div>

        @else
            <div class="text-center bg-white p-16 rounded-3xl border border-gray-100 shadow-sm">
                <div class="text-6xl mb-4">🛒</div>
                <h3 class="text-2xl font-black text-gray-800 mb-2">YOUR CART IS EMPTY</h3>
                <p class="text-gray-500 text-sm mb-6 font-medium">YOU HAVEN'T ADDED ANY PRODUCTS TO YOUR CART YET.</p>
                <a href="{{ url('/') }}" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-8 py-3.5 rounded-2xl font-black shadow-lg shadow-indigo-500/30 transition">
                    START SHOPPING ✨
                </a>
            </div>
        @endif
    </main>

</body>
</html>