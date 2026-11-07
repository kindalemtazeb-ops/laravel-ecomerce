<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Subscription Payment</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-lg">
        <h2 class="text-2xl font-bold mb-4 text-center text-gray-800">💳 የነጋዴነት ክፍያ መፈጸሚያ</h2>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded mb-4 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <p class="text-sm text-gray-600 mb-6 text-center">
            በዌብሳይቱ ላይ እቃ ለመለጠፍ የወር ክፍያ <strong>500 ETB</strong> በሚከተለው የቴሌብር አካውንት ይክፈሉ። የትራንዛክሽን ቁጥሩን ካስገቡ በኋላ አድሚኑ እስኪያጸድቅ በዳሽቦርዱ ላይ ይጠብቁ።
        </p>

        <div class="bg-blue-50 p-4 border border-blue-200 rounded mb-6 text-sm">
            <p class="font-bold text-blue-900 mb-1">📌 የቴሌብር ክፍያ መረጃ፦</p>
            <p>👤 <strong>ስም:</strong> Kindalem Tazeb Belete</p>
            <p>📞 <strong>ስልክ/ቴሌብር:</strong> 0919967772</p>
        </div>

        <form action="{{ route('vendor.payment.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700">የቴሌብር ትራንዛክሽን ቁጥር (Transaction ID)</label>
                <input type="text" name="transaction_id" required placeholder="e.g. TXN98765432" class="w-full border p-2 rounded border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded font-semibold hover:bg-green-700 transition">
                የክፍያ ማረጋገጫ ላክ (Submit for Approval)
            </button>
        </form>
    </div>

</body>
</html>