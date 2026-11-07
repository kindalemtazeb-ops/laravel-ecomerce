<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>ያግኙን - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
    <div class="max-w-4xl mx-auto px-4 py-12">
        <a href="{{ route('home') }}" class="text-indigo-600 font-bold text-sm mb-6 inline-block">← ወደ ዋናው ገጽ ተመለስ</a>
        <h1 class="text-3xl font-black text-slate-900 mb-4">ያግኙን (Contact Us)</h1>
        <p class="text-gray-600 mb-4">ማንኛውም ጥያቄ ወይም አስተያየት ካለዎት ከታች ባሉት አድራሻዎች ሊያገኙን ይችላሉ፡</p>
        <ul class="space-y-2 text-gray-700">
            <li>📍 <strong>አድራሻ፡</strong> አዲስ አበባ፣ ኢትዮጵያ (ደባርቅ ዩኒቨርሲቲ)</li>
            <li>📧 <strong>ኢሜይል፡</strong> support@habeshacart.com</li>
            <li>📞 <strong>ስልክ፡</strong> +251 900 000 000</li>
        </ul>
    </div>
</body>
</html>