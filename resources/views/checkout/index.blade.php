<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen font-sans antialiased text-gray-800">

    <!-- Top Header -->
    <header class="bg-white border-b sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 h-16 flex justify-between items-center">
            <h1 class="text-xl font-extrabold text-gray-900">
                <a href="{{ route('products.index') }}" class="flex items-center gap-2">
                    🛒 <span class="bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">HABESHACART</span>
                </a>
            </h1>
            <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full">Secure Checkout</span>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6">
        
        <!-- Page Title -->
        <div class="text-center mb-6">
            <h2 class="text-2xl font-black text-gray-900">የትዕዛዝ ማረጋገጫ እና ክፍያ (Checkout)</h2>
            <p class="text-xs text-gray-500 mt-1">አድራሻዎን በመሙላት ክፍያውን ያጠናቅቁ</p>
        </div>

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-xl mb-4 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Form Layout -->
        <form action="{{ route('checkout.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @csrf

            <!-- LEFT SIDE: Address & Payment (7 Cols) -->
            <div class="lg:col-span-7 space-y-4">
                
                <!-- Shipping Address Box -->
                <div class="bg-white shadow-sm rounded-2xl p-5 border border-gray-100 space-y-4">
                    <h3 class="text-sm font-bold text-gray-800 border-b pb-2 flex items-center gap-2">
                        📦 የማድረሻ አድራሻ እና ስልክ
                    </h3>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Shipping Address</label>
                        <input type="text" name="shipping_address" required placeholder="e.g. Debark, University Road" 
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number</label>
                        <input type="text" name="phone" required placeholder="e.g. 0912345678" 
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Payment Method Box -->
                <div class="bg-white shadow-sm rounded-2xl p-5 border border-gray-100 space-y-4">
                    <h3 class="text-sm font-bold text-gray-800 border-b pb-2 flex items-center gap-2">
                        💳 የክፍያ አማራጭ (Payment Method)
                    </h3>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Payment Gateway</label>
                        <select id="payment_method" name="payment_method" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500" required>
                            <option value="chapa">Chapa Payment Gateway</option>
                            <option value="telebirr" selected>Telebirr (Mobile Payment)</option>
                        </select>
                    </div>

                    <!-- Telebirr Instruction Box -->
                    <div id="telebirr-info" class="bg-yellow-50/70 border border-yellow-200 rounded-xl p-4 space-y-2">
                        <div class="flex items-center space-x-2">
                            <span>📱</span>
                            <h4 class="text-xs font-bold text-yellow-900">የቴሌብር የክፍያ መመሪያ</h4>
                        </div>
                        <p class="text-xs text-yellow-800">ክፍያውን ከታች ባለው አካውንት ገቢ ያድርጉ፡</p>
                        <div class="bg-white p-3 rounded-lg border border-yellow-200 text-xs font-medium space-y-1">
                            <p>👤 <span class="text-gray-500">ስም:</span> <strong class="text-indigo-600">Kindalem Tazeb Belete</strong></p>
                            <p>📞 <span class="text-gray-500">ቁጥር:</span> <strong class="text-indigo-600">0919967772</strong></p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDE: Order Summary (5 Cols) -->
            <div class="lg:col-span-5">
                <div class="bg-white shadow-sm rounded-2xl p-5 border border-gray-100 sticky top-20 space-y-4">
                    <h3 class="text-sm font-bold text-gray-900 border-b pb-3">📋 Order Summary</h3>
                    
                    @php $total = 0; @endphp
                    <ul class="divide-y divide-gray-100 max-h-48 overflow-y-auto pr-1 space-y-2">
                        @foreach(session('cart', []) as $details)
                            @php 
                                $subtotal = $details['price'] * $details['quantity'];
                                $total += $subtotal; 
                            @endphp
                            <li class="py-2 flex justify-between items-center text-xs text-gray-700">
                                <div>
                                    <span class="font-bold text-gray-900 block">{{ $details['name'] }}</span>
                                    <!-- 💡 እዚህ ጋር የዕቃው ትክክለኛ ብዛት እና Subtotal በሰንጠረዡ ውስጥ በትክክል ይስተካከላል -->
                                    <span class="text-gray-400">Qty: x{{ $details['quantity'] }}</span>
                                </div>
                                <span class="font-bold text-gray-800">{{ number_format($subtotal, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t pt-3 space-y-1.5 text-xs">
                        <div class="flex justify-between text-gray-500">
                            <span>Subtotal</span>
                            <span>{{ number_format($total, 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>Shipping</span>
                            <span class="text-green-600 font-bold">Free</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-base text-gray-900 border-t pt-2">
                            <span>Total:</span>
                            <span class="text-indigo-600">{{ number_format($total, 2) }} ETB</span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-xl shadow-md transition text-sm text-center">
                        Place Order Now 🚀
                    </button>
                </div>
            </div>

        </form>
    </main>

    <!-- JavaScript - Toggle Telebirr Info -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const paymentSelect = document.getElementById('payment_method');
            const telebirrInfo = document.getElementById('telebirr-info');

            function toggleTelebirrInfo() {
                if (paymentSelect.value === 'telebirr') {
                    telebirrInfo.classList.remove('hidden');
                } else {
                    telebirrInfo.classList.add('hidden');
                }
            }

            toggleTelebirrInfo();
            paymentSelect.addEventListener('change', toggleTelebirrInfo);
        });
    </script>

</body>
</html>