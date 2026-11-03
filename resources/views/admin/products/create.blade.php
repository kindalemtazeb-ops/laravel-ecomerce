<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Vendor - Add New Product') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">🛠️ {{ __('Vendor Dashboard') }}</h1>
            <a href="{{ route('vendor.products') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">{{ __('Manage Products') }}</a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-3xl mx-auto px-4 py-8">
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">{{ __('Add New Product') }}</h2>

            @if ($errors->any())
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('vendor.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Product Name -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Product Name') }}</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                </div>

                <!-- Category -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Category') }}</label>
                    <select name="category_id" required class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                        <option value="">{{ __('Select Category') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Price -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Price') }} (ETB)</label>
                    <input type="number" step="0.01" name="price" value="{{ old('price') }}" required class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                </div>

                <!-- Stock -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Stock Quantity') }}</label>
                    <input type="number" name="stock" value="{{ old('stock', 1) }}" required class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Description') }}</label>
                    <textarea name="description" rows="4" class="w-full border-gray-300 rounded-md shadow-sm p-2 border">{{ old('description') }}</textarea>
                </div>

                <!-- Product Image -->
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Product Image') }}</label>
                    <input type="file" name="image" class="w-full border-gray-300 rounded-md text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div class="flex justify-end space-x-4">
                    <a href="{{ route('vendor.products') }}" class="bg-gray-300 text-gray-700 px-4 py-2 rounded font-semibold text-sm">{{ __('Cancel') }}</a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded font-semibold text-sm">{{ __('Save Product') }}</button>
                </div>
            </form>
        </div>
    </main>

</body>
</html>