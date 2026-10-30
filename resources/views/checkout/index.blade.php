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

            <!-- የክፍያ አማራጭ (Payment Method Selection) -->
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Payment Method</label>
                <select id="payment_method" name="payment_method" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-3 border" required>
                    <option value="chapa">Chapa (Chapa Payment Gateway)</option>
                    <option value="telebirr">Telebirr (Mobile Payment)</option>
                </select>
            </div>

            <!-- Telebirr Manual Payment Box -->
            <div id="telebirr-info" class="hidden bg-yellow-50 border border-yellow-200 rounded-lg p-4 space-y-2">
                <div class="flex items-center space-x-2">
                    <span class="text-2xl">📱</span>
                    <h3 class="text-base font-bold text-yellow-800">የቴሌብር የክፍያ መመሪያ (Telebirr Payment)</h3>
                </div>
                <p class="text-sm text-yellow-700">
                    እባክዎ ጠቅላላ ክፍያውን ከታች ባለው የቴሌብር አካውንት ገቢ ያድርጉ፡
                </p>
                <div class="bg-white p-3 rounded border border-yellow-300 text-sm font-semibold text-gray-800 space-y-1">
                    <p>👤 <span class="text-gray-600">ስም (Account Name):</span> <span class="text-indigo-700 font-bold">Kindalem Tazeb Belete</span></p>
                    <p>📞 <span class="text-gray-600">የቴሌብር ቁጥር (Phone Number):</span> <span class="text-indigo-700 font-bold">0919967772</span></p>
                </div>
                <p class="text-xs text-yellow-600">
                    * ክፍያውን እንደፈጸሙ <strong>"Place Order Now"</strong> የሚለውን ይጫኑ። አድሚኑ ክፍያውን አረጋግጦ ትዕዛዝዎን ያጸድቃል።
                </p>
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

            // ገጹ ሲከፈት እና አማራጩ ሲቀየር ይፈትሻል
            toggleTelebirrInfo();
            paymentSelect.addEventListener('change', toggleTelebirrInfo);
        });
    </script>

</body>
</html>