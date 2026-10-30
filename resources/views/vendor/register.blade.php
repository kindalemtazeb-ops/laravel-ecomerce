<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Register - Merchant Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <h2 class="text-2xl font-bold mb-6 text-center text-gray-800">🏪 የነጋዴ (Merchant) ምዝገባ</h2>

        <form action="{{ route('vendor.register.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700">ሙሉ ስም / የድርጅት ስም</label>
                <input type="text" name="name" required class="w-full border p-2 rounded border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">ኢሜይል (Email)</label>
                <input type="email" name="email" required class="w-full border p-2 rounded border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">የይለፍ ቃል (Password)</label>
                <input type="password" name="password" required class="w-full border p-2 rounded border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">የይለፍ ቃል ማረጋገጫ (Confirm Password)</label>
                <input type="password" name="password_confirmation" required class="w-full border p-2 rounded border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded font-semibold hover:bg-indigo-700 transition">
                ተመዝገብ እና ወደ ክፍያ ሂድ
            </button>
        </form>
    </div>

</body>
</html>