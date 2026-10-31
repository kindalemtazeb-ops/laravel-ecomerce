<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - F-Commerce</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-indigo-50 min-h-screen font-sans">

    <!-- Header -->
    <header class="bg-white shadow-sm border-b sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-extrabold text-gray-900">
                <a href="{{ route('products.index') }}" class="flex items-center gap-2 hover:text-indigo-600 transition">
                    🛒 <span class="bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">E-Commerce</span>
                </a>
            </h1>
            <a href="{{ route('products.index') }}" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5">
                ← Back to Shop
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 py-10">
        
        <!-- Page Title Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-extrabold text-gray-900">📦 የትዕዛዝ ታሪክዎ (My Order History)</h2>
            <p class="text-sm text-gray-500 mt-1">ያዘዟቸውን እቃዎች ሁኔታ እና ዝርዝር በእውነተኛ ሰዓት ይከታተሉ</p>
        </div>

        @forelse($orders as $order)
            <div class="bg-white shadow-xl rounded-2xl p-6 md:p-8 mb-6 border border-gray-100 transition duration-300 hover:shadow-2xl">
                
                <!-- Order Top Bar -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b pb-4 mb-5 gap-3">
                    <div>
                        <span class="text-xs uppercase tracking-wider text-gray-400 font-semibold block">Order ID</span>
                        <span class="text-lg font-extrabold text-gray-900">#{{ $order->id }}</span>
                        <span class="text-xs text-gray-500 ml-0 sm:ml-4 block sm:inline mt-1 sm:mt-0">📅 {{ $order->created_at->format('M d, Y - H:i') }}</span>
                    </div>
                    <div>
                        <span class="px-4 py-1.5 text-xs font-bold rounded-full uppercase tracking-wider border shadow-sm
                            {{ strtolower($order->status) == 'pending' ? 'bg-yellow-50 text-yellow-800 border-yellow-200' : 'bg-green-50 text-green-800 border-green-200' }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </div>
                </div>

                <!-- Shipping Details Box -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl mb-6 text-sm border border-gray-100">
                    <div>
                        <span class="text-gray-400 block text-xs font-bold uppercase tracking-wider">Shipping Address:</span>
                        <span class="font-bold text-gray-800 text-base">{{ $order->shipping_address }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-xs font-bold uppercase tracking-wider">Phone Number:</span>
                        <span class="font-bold text-gray-800 text-base">{{ $order->phone }}</span>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="mb-6">
                    <h4 class="text-xs font-extrabold text-gray-400 uppercase tracking-wider mb-3">Order Items:</h4>
                    <ul class="divide-y divide-gray-100 bg-white rounded-xl border border-gray-100 px-4">
                        @foreach($order->items as $item)
                            <li class="py-3.5 flex justify-between items-center text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                    <span class="font-semibold text-gray-800">Product ID: {{ $item->product_id }}</span>
                                    <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-medium">Qty: {{ $item->quantity }}</span>
                                </div>
                                <span class="font-extrabold text-gray-900">{{ number_format($item->price * $item->quantity, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Total Amount Footer -->
                <div class="border-t pt-4 flex justify-between items-center">
                    <span class="font-bold text-gray-700 text-base">Total Amount:</span>
                    <span class="text-2xl font-extrabold text-indigo-600">{{ number_format($order->total_price, 2) }} ETB</span>
                </div>

            </div>
        @empty
            <!-- Empty State -->
            <div class="bg-white shadow-xl rounded-3xl p-12 text-center border border-gray-100 max-w-lg mx-auto">
                <div class="w-20 h-20 bg-indigo-50 text-indigo-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 shadow-inner">
                    🛒
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">ምንም ትዕዛዝ የለም</h3>
                <p class="text-sm text-gray-500 mb-6">እስካሁን ምንም አይነት እቃ አልገዙም ወይም ትዕዛዝ አልሰጡም።</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-8 rounded-xl shadow-lg hover:shadow-indigo-500/30 transition duration-300">
                    ሸቀጣሸቀጦችን መመልከት ጀምር 🚀
                </a>
            </div>
        @endforelse

    </main>

</body>
</html>