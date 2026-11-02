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
                <span class="font-semibold px-3 py-1 rounded-full text-sm 
                    {{ $vendor->status == 'approved' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                    ስታተስ: {{ ucfirst($vendor->status) }} {{ $vendor->status == 'approved' ? '✅' : '⏳' }}
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm transition">
                        ውጣ (Logout)
                    </button>
                </form>
            </div>
        </div>

        <!-- 🚀 የፈቃድ እና የስታተስ ማሳወቂያ ክፍል (Approval Alert Box) -->
        @if($vendor->status == 'approved')
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <span class="font-bold text-lg">እንኳን ደስ አለዎት! 🎉</span>
                    <p class="text-sm mt-1">አካውንትዎ በአድሚን ጸድቋል (Approved)! አሁን አዳዲስ ምርቶችን በመጫን መሸጥ መጀመር ይችላሉ።</p>
                </div>
                <a href="{{ route('vendor.products.create') }}" class="bg-green-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-green-700 shadow transition">
                    + አዲስ እቃ ይጫኑ (Add Product)
                </a>
            </div>
        @else
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-lg shadow-md">
                <span class="font-bold text-lg">⏳ በመጠባበቅ ላይ (Pending Approval):</span>
                <p class="text-sm mt-1">የክፍያ ማረጋገጫዎ ደርሷል። አድሚኑ አካውንትዎን እስኪያጸድቅ (Approve እስኪያደርግ) ድረስ በትዕግስት ይጠብቁ። ማጽደቁ ሲጠናቀቅ የምርት መጫኛ አዝራሩ በራሱ ይከፈታል!</p>
            </div>
        @endif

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
                <p class="text-xl font-bold text-green-600 mt-2">{{ $productsCount ?? 0 }} እቃዎች</p>
            </div>
        </div>

        <!-- ዋና መቆጣጠሪያ ክፍል (የታችኛው ክፍል) -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-lg font-bold text-gray-800 mb-4">📦 እቃዎችን ማስተዳደሪያ</h2>
            <p class="text-gray-600 text-sm mb-4">እዚህ ጋር አዳዲስ እቃዎችዎን ማስተዳደር እና የሸጡዋቸውን እቃዎች መከታተል ይችላሉ።</p>
            
            @if($vendor->status == 'approved')
                <a href="{{ route('vendor.products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm inline-block transition">
                    + አዲስ እቃ ይጫኑ (Add Product)
                </a>
            @else
                <button disabled class="bg-gray-300 text-gray-500 px-4 py-2 rounded-lg text-sm cursor-not-allowed">
                    🔒 እቃ ለመጫን የአድሚን ፈቃድ ይጠብቁ
                </button>
            @endif
        </div>
    </div>

</body>
</html>