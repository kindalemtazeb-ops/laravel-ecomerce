<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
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
                    <p class="text-sm mt-1">አካውንትዎ በአድሚን ጸድቋል። አሁን ምርቶችን መለጠፍ እና መሸጥ ይችላሉ።</p>
                </div>
                <a href="{{ route('vendor.products.create') }}" class="bg-green-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-green-700 shadow transition">
                    + አዲስ እቃ ይጫኑ (Add Product)
                </a>
            </div>
        @else
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-lg shadow-md">
                <span class="font-bold text-lg">⏳ የአድሚን ማጽደቅ በመጠባበቅ ላይ (Pending Approval):</span>
                @if($vendor->transaction_id)
                    <p class="text-sm mt-1">የክፍያ መረጃዎ ደርሰናል። እባክዎ አድሚኑ እስኪያጸድቅዎ ድረስ ይጠብቁ። እስከዚያ ድረስ ምርት መጫን አይችሉም።</p>
                @else
                    <p class="text-sm mt-1">እባክዎ የክፍያ መረጃዎን ያስገቡ። ከዚያ በኋላ አድሚኑ እስኪያጸድቅዎ ድረስ በዚህ ዳሽቦርድ ላይ ይቆዩ።</p>
                    <a href="{{ route('vendor.payment') }}" class="inline-block mt-3 bg-yellow-600 text-white px-4 py-2 rounded-lg">የክፍያ መረጃ ያስገቡ</a>
                @endif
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
                <p class="text-xl font-bold text-green-600 mt-2">{{ $products->count() }} እቃዎች</p>
            </div>
        </div>

        <!-- ዋና መቆጣጠሪያ ክፍል (የዕቃዎች ዝርዝር ማሳያ) -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-gray-800">📦 እቃዎችን ማስተዳደሪያ</h2>
                @if($vendor->status == 'approved')
                    <a href="{{ route('vendor.products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm transition">
                        + አዲስ እቃ ይጫኑ (Add Product)
                    </a>
                @endif
            </div>
            <p class="text-gray-600 text-sm mb-4">እዚህ ጋር አዳዲስ እቃዎችዎን ማስተዳደር እና የሸጡዋቸውን እቃዎች መከታተል ይችላሉ።</p>

            <!-- የዕቃዎች table ወይም ዝርዝር -->
            @if($products->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ምርት (Product)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ዋጋ (Price)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ስታተስ (Status)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">እርምጃዎች (Actions)</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($products as $product)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ $product->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ number_format($product->price, 2) }} ETB
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            {{ $product->status == 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($product->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex items-center gap-2">
                                        @if($vendor->status === 'approved')
                                            <a href="{{ route('vendor.products.edit', $product->id) }}" class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1 rounded-md text-xs font-semibold transition">
                                                አስተካክል (Edit)
                                            </a>

                                            <form action="{{ route('vendor.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('እርግጠኛ ኖት ይህንን ምርት ማጥፋት ይፈልጋሉ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1 rounded-md text-xs font-semibold transition">
                                                    አጥፋ (Delete)
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-yellow-700">ከአድሚን ማጽደቅ በኋላ ይገኛል</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-gray-500 text-sm bg-gray-50 p-4 rounded-lg text-center">እስካሁን የለጠፉት ምርት የለም።</p>
            @endif
        </div>
    </div>

</body>
</html>