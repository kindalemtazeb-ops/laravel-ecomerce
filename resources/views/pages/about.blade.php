<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>ስለ እኛ - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
    <div class="max-w-4xl mx-auto px-4 py-12">
        <a href="{{ route('home') }}" class="text-indigo-600 font-bold text-sm mb-6 inline-block">← ወደ ዋናው ገጽ ተመለስ</a>
        <h1 class="text-3xl font-black text-slate-900 mb-4">ስለ HabeshaCart</h1>
        <p class="text-gray-600 leading-relaxed">HabeshaCart በኢትዮጵያ ውስጥ የተዘጋጀ አስተማማኝ መልቲ-ቬንደር (Multi-Vendor) ኢ-ኮሜርስ ፕላትፎርም ነው። ዓላማችን ሻጮች ሱቆቻቸውን በኦንላይን ከፍተው ምርቶቻቸውን ለሰፊው ህብረተሰብ እንዲያቀርቡ እና ገዢዎች ደግሞ ጥራት ያላቸውን እቃዎች በአስተማማኝ ሁኔታ እንዲገዙ ማድረግ ነው።</p>
    </div>
</body>
</html>