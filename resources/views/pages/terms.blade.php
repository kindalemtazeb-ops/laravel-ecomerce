<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>ደንቦች እና ሁኔታዎች - HabeshaCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans p-8">
    <div class="max-w-4xl mx-auto">
        <a href="{{ route('home') }}" class="text-indigo-600 font-bold mb-4 inline-block">← ወደ ዋናው ገጽ ተመለስ</a>
        <h1 class="text-3xl font-black mb-4">ደንቦች እና ሁኔታዎች (Terms & Conditions)</h1>
        <p class="text-gray-600 leading-relaxed">HabeshaCartን በመጠቀምዎ ስምምነቶቻችንን እና ህጎቻችንን ሙሉ በሙሉ ተቀብለዋል ማለት ነው።</p>
    </div>
</body>
</html>