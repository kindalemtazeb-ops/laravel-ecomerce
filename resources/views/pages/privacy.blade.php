<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>የግላዊነት ፖሊሲ - HabeshaCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans p-8">
    <div class="max-w-4xl mx-auto">
        <a href="{{ route('home') }}" class="text-indigo-600 font-bold mb-4 inline-block">← ወደ ዋናው ገጽ ተመለስ</a>
        <h1 class="text-3xl font-black mb-4">የግላዊነት ፖሊሲ (Privacy Policy)</h1>
        <p class="text-gray-600 leading-relaxed">HabeshaCart የተጠቃሚዎቻችንን መረጃ ደህንነት በከፍተኛ ሁኔታ ይጠብቃል። የግል መረጃዎችዎ ለሶስተኛ አካል አንዳንዴም አይተላለፉም።</p>
    </div>
</body>
</html>