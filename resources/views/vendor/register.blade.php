<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Register - Merchant Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-white to-blue-100 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white shadow-2xl rounded-2xl max-w-lg w-full p-8 border border-gray-100">
        
        <!-- Header / Logo Area -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-indigo-100 text-indigo-600 rounded-full text-2xl mb-4 shadow-inner">
                🏪
            </div>
            <h2 class="text-2xl font-extrabold text-gray-900">የነጋዴ (Merchant) ምዝገባ</h2>
            <p class="text-sm text-gray-500 mt-1">መደብርዎን በመክፈት እቃዎችን መሸጥ ይጀምሩ</p>
        </div>

        <!-- Validation Errors Display -->
        @if ($errors->any())
            <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg text-sm">
                <p class="font-bold">እባክዎ የሚከተሉትን ስህተቶች ያርሙ፦</p>
                <ul class="mt-1 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('vendor.register.submit') }}" method="POST" class="space-y-5">
            @csrf
            
            <!-- Full Name / Store Name -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">ሙሉ ስም / የድርጅት ስም</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="እባክዎ ስምዎን ያስገቡ">
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">ኢሜይል (Email)</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="name@example.com">
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">የይለፍ ቃል (Password)</label>
                <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="••••••••">
            </div>

            <!-- Confirm Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">የይለፍ ቃል ማረጋገጫ (Confirm Password)</label>
                <input type="password" name="password_confirmation" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="••••••••">
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full mt-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg hover:shadow-indigo-500/30 transition duration-300">
                ተመዝገብ እና ወደ ክፍያ ሂድ 🚀
            </button>
        </form>

        <!-- Footer link -->
        <div class="text-center mt-6">
            <p class="text-sm text-gray-600">አካውንት አለዎት?[cite: 7]
                <a href="{{ route('login') }}" class="text-indigo-600 font-semibold hover:underline">ግባ (Login)</a>[cite: 7]
            </p>
        </div>

    </div>

</body>
</html>