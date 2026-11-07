<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Status - Pending</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

    <div class="bg-white p-8 rounded-lg shadow-md max-w-md text-center">
        <div class="text-yellow-500 text-5xl mb-4">⏳</div>
        <h1 class="text-2xl font-bold text-gray-800 mb-2">ማረጋገጫ በመጠበቅ ላይ...</h1>
        <p class="text-gray-600 mb-6">
            የክፍያ መረጃዎ (Transaction ID) ደርሶናል። አድሚኑ ክፍያዎን አረጋግጦ አካውንትዎን እስኪያጸድቀው እባክዎ በትዕግስት ይጠብቁ።
        </p>
        <div class="bg-yellow-50 border border-yellow-200 p-3 rounded mb-6 text-sm text-yellow-700">
            አሁን ያለዎት ሁኔታ (Status): <strong>{{ ucfirst($vendor->status ?? 'Pending') }}</strong>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-red-600 hover:underline text-sm">ውጣ (Logout)</button>
        </form>
    </div>

</body>
</html>