<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HabeshaCart | Vendor Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <!-- ሄደር ክፍል -->
        <div class="mb-6 flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">HABESHACART SELLER CENTER</p>
                <h1 class="mt-1 text-2xl font-black text-slate-950">የነጋዴ ዳሽቦርድ (Vendor Dashboard)</h1>
                <p class="mt-1 text-sm text-slate-500">እንኳን ደህና መጡ፣ <strong>{{ $vendor->shop_name }}</strong></p>
            </div>
            <div class="flex items-center gap-4">
                <span class="rounded-full px-3 py-1 text-sm font-semibold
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
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-indigo-500 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የሱቅዎ ስም</h3>
                <p class="text-xl font-bold text-gray-800 mt-2">{{ $vendor->shop_name }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-amber-400 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የክፍያ ትራንዛክሽን (Transaction ID)</h3>
                <p class="text-xl font-bold text-gray-800 mt-2 font-mono">{{ $vendor->transaction_id }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የተለጠፉ እቃዎች</h3>
                <p class="text-xl font-bold text-green-600 mt-2">{{ $products->count() }} እቃዎች</p>
            </div>
        </div>

        <!-- ዋና መቆጣጠሪያ ክፍል (የዕቃዎች ዝርዝር ማሳያ) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <h2 class="text-lg font-bold text-gray-800">📦 እቃዎችን ማስተዳደሪያ</h2>
                @if($vendor->status == 'approved')
                    <a href="{{ route('vendor.products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm transition">
                        + አዲስ እቃ ይጫኑ (Add Product)
                    </a>
                @endif
            </div>
            <p class="mb-4 text-sm text-slate-500">እዚህ ጋር አዳዲስ እቃዎችዎን ማስተዳደር እና የሸጡዋቸውን እቃዎች መከታተል ይችላሉ።</p>

            <!-- የዕቃዎች table ወይም ዝርዝር -->
            @if($products->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ምርት (Product)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ዋጋ (Price)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ስታተስ (Status)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">እርምጃዎች (Actions)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($products as $product)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-900">
                                        {{ $product->name }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ number_format($product->price, 2) }} ETB
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            {{ $product->status == 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($product->status) }}
                                        </span>
                                    </td>
                                    <td class="flex items-center gap-2 whitespace-nowrap px-6 py-4 text-sm font-medium">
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