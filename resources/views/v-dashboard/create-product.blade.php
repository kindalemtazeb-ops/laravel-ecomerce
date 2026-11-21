<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>አዲስ እቃ መጫኛ - Add Product</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">

    <div class="container mx-auto p-6 max-w-2xl">
        <!-- ሄደር እና መመለሻ ሊንክ -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">📦 አዲስ እቃ ወደ መደብርዎ ይጫኑ</h1>
            <a href="/vendor/dashboard" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 text-sm transition">
                ← ወደ ዳሽቦርድ ተመለስ
            </a>
        </div>

        <!-- ስህተቶች ካሉ ማሳያ -->
        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                <strong class="font-bold">እባክዎ የሚከተሉትን ስህተቶች ያርሙ!</strong>
                <ul class="mt-2 list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- የዕቃ መጫኛ ፎርም -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <form action="{{ route('vendor.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- የዕቃው ስም -->
                <div class="mb-4">
                    <label for="name" class="block text-gray-700 font-medium mb-2">የዕቃው ስም (Product Name)</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- ዋጋ እና ብዛት (ጎን ለጎን) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="price" class="block text-gray-700 font-medium mb-2">ዋጋ በብር (Price)</label>
                        <input type="number" step="0.01" name="price" id="price" value="{{ old('price') }}" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="stock" class="block text-gray-700 font-medium mb-2">ቀሪ ብዛት (Stock Quantity)</label>
                        <input type="number" name="stock" id="stock" value="{{ old('stock', 1) }}" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- መግለጫ -->
                <div class="mb-4">
                    <label for="description" class="block text-gray-700 font-medium mb-2">ዕቃውን ማብራሪያ (Description)</label>
                    <textarea name="description" id="description" rows="4"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description') }}</textarea>
                </div>

                <!-- Sponsored / Ad Product -->
                <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                    <label for="is_ad" class="inline-flex items-center gap-2.5 text-sm font-medium text-gray-800">
                        <input type="checkbox" name="is_ad" id="is_ad" value="1" @checked(old('is_ad'))
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>Sponsored / Ad Product (ማስታወቂያ / ስፖንሰርድ ዕቃ)</span>
                    </label>
                </div>

                <!-- የዕቃው ፎቶ -->
                <div class="mb-6">
                    <label for="image" class="block text-gray-700 font-medium mb-2">የዕቃው ፎቶ (Product Image)</label>
                    <input type="file" name="image" id="image"
                        class="w-full px-3 py-2 border rounded-lg file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <!-- አስቀምጥ በተን -->
                <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg font-semibold hover:bg-blue-700 transition">
                    🚀 ዕቃውን ጫን (Save Product)
                </button>
            </form>
        </div>
    </div>

</body>
</html>