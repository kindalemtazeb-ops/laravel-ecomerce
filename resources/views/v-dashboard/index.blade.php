<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>የነጋዴ ዳሽቦርድ - Vendor Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">

    <div class="container mx-auto p-6">
        <!-- ሄደር ክፍል -->
        <div class="flex justify-between items-center mb-6 bg-white p-4 rounded-lg shadow-md">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">🛒 የነጋዴ ዳሽቦርድ (Vendor Dashboard)</h1>
                <p class="text-sm text-gray-500 mt-1">እንኳን ደህና መጡ፣ <strong>{{ $vendor->shop_name }}</strong></p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-green-700 font-semibold bg-green-100 px-3 py-1 rounded-full text-sm">
                    ስታተስ: {{ ucfirst($vendor->status) }} ✅
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm transition">
                        ውጣ (Logout)
                    </button>
                </form>
            </div>
        </div>

        <!-- ስታቲስቲክስ ካርዶች -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                <h3 class="text-gray-500 text-sm font-medium">የሱቅዎ ስም</h3>
                <p class="text-xl font-bold text-gray-800 mt-2">{{ $vendor->shop_name }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-yellow-500">
                <h3 class="text-gray-500 text-sm font-medium">የክፍያ ትራንዛክሽን (Transaction ID)</h3>
                <p class="text-xl font-bold text-gray-800 mt-2 font-mono">{{ $vendor->transaction_id }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                <h3 class="text-gray-500 text-sm font-medium">የተለጠፉ እቃዎች</h3>
                <!-- 👇 እዚህ ጋር ከኮንትሮለር የሚመጣው $productsCount ተተክቷል -->
                <p class="text-xl font-bold text-green-600 mt-2">{{ $productsCount ?? 0 }} እቃዎች</p>
            </div>
        </div>

        <!-- ዋና መቆጣጠሪያ ክፍል -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-lg font-bold text-gray-800 mb-4">📦 እቃዎችን ማስተዳደሪያ</h2>
            <p class="text-gray-600 text-sm mb-4">እዚህ ጋር አዳዲስ እቃዎችን ወደ መደብርዎ ማከል እና የሸጡዋቸውን እቃዎች መከታተል ይችላሉ።</p>
            <a href="{{ route('vendor.products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm inline-block transition">
                + አዲስ እቃ ይጫኑ (Add Product)
            </a>
        </div>
    </div>

</body>
</html>