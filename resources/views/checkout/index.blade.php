<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - F-Commerce</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-indigo-50 min-h-screen font-sans">

    <!-- Header -->
    <header class="bg-white shadow-sm border-b sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-extrabold text-gray-900">
                <a href="{{ route('products.index') }}" class="flex items-center gap-2 hover:text-indigo-600 transition">
                    🛒 <span class="bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">F-Commerce Shop</span>
                </a>
            </h1>
            <span class="text-sm font-medium text-gray-500 bg-gray-100 px-3 py-1 rounded-full">Secure Checkout</span>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-10">
        
        <!-- Page Title -->
        <div class="text-center mb-10">
            <h2 class="text-3xl font-extrabold text-gray-900">የትዕዛዝ ማረጋገጫ እና ክፍያ (Checkout)</h2>
            <p class="text-sm text-gray-500 mt-1">እቃው የሚደርስበትን አድራሻ በመሙላት ክፍያዎን ያጠናቅቁ</p>
        </div>

        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-xl shadow-sm mb-6 max-w-2xl mx-auto">
                {{ session('error') }}
            </div>
        @endif

        <!-- Two Column Grid Layout (Shopify / Amazon Style) -->
        <form action="{{ route('checkout.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            @csrf

            <!-- LEFT SIDE: Shipping & Payment Details (7 Cols) -->
            <div class="lg:col-span-7 space-y-6">
                
                <div class="bg-white shadow-xl rounded-2xl p-6 md:p-8 border border-gray-100 space-y-6">
                    <h3 class="text-lg font-bold text-gray-800 border-b pb-3 flex items-center gap-2">
                        📦 የማድረሻ አድራሻ እና ስልክ
                    </h3>

                    <!-- Shipping Address -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Shipping Address</label>
                        <input type="text" name="shipping_address" required placeholder="e.g. Debark, University Road" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                        <input type="text" name="phone" required placeholder="e.g. 0912345678" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>
                </div>

                <div class="bg-white shadow-xl rounded-2xl p-6 md:p-8 border border-gray-100 space-y-6">
                    <h3 class="text-lg font-bold text-gray-800 border-b pb-3 flex items-center gap-2">
                        💳 የክፍያ አማራጭ (Payment Method)
                    </h3>

                    <!-- Payment Method Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Gateway</label>
                        <select id="payment_method" name="payment_method" class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" required>
                            <option value="chapa">Chapa (Chapa Payment Gateway)</option>
                            <option value="telebirr">Telebirr (Mobile Payment)</option>
                        </select>
                    </div>

                    <!-- Telebirr Manual Payment Box -->
                    <div id="telebirr-info" class="hidden bg-yellow-50 border border-yellow-200 rounded-2xl p-5 space-y-3 transition-all duration-300">
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl">📱</span>
                            <h4 class="text-base font-bold text-yellow-900">የቴሌብር የክፍያ መመሪያ (Telebirr Payment)</h4>
                        </div>
                        <p class="text-sm text-yellow-800">
                            እባክዎ ጠቅላላ ክፍያውን ከታች ባለው የቴሌብር አካውንት ገቢ ያድርጉ፡
                        </p>
                        <div class="bg-white p-4 rounded-xl border border-yellow-300 text-sm font-semibold text-gray-800 space-y-1.5 shadow-inner">
                            <p>👤 <span class="text-gray-500 font-normal">ስም (Account Name):</span> <span class="text-indigo-700 font-bold">Kindalem Tazeb Belete</span></p>
                            <p>📞 <span class="text-gray-500 font-normal">የቴሌብር ቁጥር (Phone Number):</span> <span class="text-indigo-700 font-bold">0919967772</span></p>
                        </div>
                        <p class="text-xs text-yellow-700">
                            * ክፍያውን እንደፈጸሙ <strong>"Place Order Now"</strong> የሚለውን ይጫኑ። አድሚኑ ክፍያውን አረጋግጦ ትዕዛዝዎን ያጸድቃል።
                        </p>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDE: Order Summary Card (5 Cols) -->
            <div class="lg:col-span-5">
                <div class="bg-white shadow-xl rounded-2xl p-6 md:p-8 border border-gray-100 sticky top-24 space-y-6">
                    <h3 class="text-xl font-bold text-gray-900 border-b pb-4">📋 Order Summary</h3>
                    
                    @php $total = 0; @endphp
                    <ul class="divide-y divide-gray-200 max-h-60 overflow-y-auto pr-1 space-y-3">
                        @foreach(session('cart', []) as $details)
                            @php $total += $details['price'] * $details['quantity']; @endphp
                            <li class="py-2.5 flex justify-between items-center text-sm text-gray-700">
                                <div>
                                    <span class="font-semibold text-gray-900 block">{{ $details['name'] }}</span>
                                    <span class="text-xs text-gray-500">Qty: x{{ $details['quantity'] }}</span>
                                </div>
                                <span class="font-bold text-gray-800">{{ number_format($details['price'] * $details['quantity'], 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t pt-4 space-y-2">
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Subtotal</span>
                            <span>{{ number_format($total, 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Shipping</span>
                            <span class="text-green-600 font-semibold">Free</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-xl text-gray-900 border-t pt-3">
                            <span>Total Amount:</span>
                            <span class="text-indigo-600">{{ number_format($total, 2) }} ETB</span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 px-6 rounded-xl shadow-lg hover:shadow-indigo-500/30 transition duration-300 text-center text-base">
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

            // ገጹ ሲከፈት እና አማራጩ ሲቀየር ይፈትሻል
            toggleTelebirrInfo();
            paymentSelect.addEventListener('change', toggleTelebirrInfo);
        });
    </script>

</body>
</html>