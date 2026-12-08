<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Add product') }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <!-- Top Navigation Header -->
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <h1 class="flex items-center gap-2 text-xl font-black text-slate-950">
                <span>🛠️</span> <span>HABESHA<span class="text-amber-500">CART</span> <span class="font-semibold text-slate-500">Seller Center</span></span>
            </h1>
            <a href="{{ route('vendor.products') }}" class="flex items-center gap-1.5 rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">
                📦 Manage Products
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-10">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            
            <!-- Header Title -->
            <div class="mb-8 border-b pb-4">
                <h2 class="text-2xl font-extrabold text-gray-900">✨ አዲስ እቃ መመዝገቢያ (Add New Product)</h2>
                <p class="text-sm text-gray-500 mt-1">የእቃውን ዝርዝር መረጃዎች በማስገባት ወደ መደብርዎ ያክሉት</p>
            </div>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-xl shadow-sm text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('vendor.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Product Name -->
                <div>
                    <label for="name" class="block text-sm font-bold text-gray-700 mb-2">Product Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="255" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" 
                           placeholder="ለምሳሌ፡ HP EliteBook G6...">
                </div>

                <!-- Category -->
                <div>
                    <label for="category_id" class="block text-sm font-bold text-gray-700 mb-2">Category</label>
                    <select id="category_id" name="category_id" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Price and Stock Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="price" class="block text-sm font-bold text-gray-700 mb-2">Price (ETB)</label>
                        <input id="price" type="number" min="0" step="0.01" name="price" value="{{ old('price') }}" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" 
                               placeholder="0.00">
                    </div>
                    <div>
                        <label for="stock" class="block text-sm font-bold text-gray-700 mb-2">Stock Quantity</label>
                        <input id="stock" type="number" min="0" step="1" name="stock" value="{{ old('stock', 1) }}" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-bold text-gray-700 mb-2">Description</label>
                    <textarea id="description" name="description" rows="4"
                              class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" 
                              placeholder="ስለ እቃው ጥራት እና ሁኔታ በዝርዝር ይጻፉ...">{{ old('description') }}</textarea>
                </div>

                <!-- Product Image -->
                <div>
                    <label for="image" class="block text-sm font-bold text-gray-700 mb-2">Product Image</label>
                    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif"
                           class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition shadow-sm bg-gray-50 cursor-pointer">
                    <p class="mt-1 text-xs text-gray-500">JPG, PNG, or GIF; maximum 2 MB.</p>
                </div>
                <div>
                    <label for="images" class="block text-sm font-bold text-gray-700 mb-2">{{ __('Additional product images') }}</label>
                    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple
                           class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition shadow-sm bg-gray-50 cursor-pointer">
                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload up to :count additional images. JPG, PNG, or GIF; maximum 2 MB each.', ['count' => 5]) }}</p>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end space-x-4 pt-4 border-t">
                    <a href="{{ route('vendor.products') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-bold text-sm transition">Cancel</a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-xl font-bold text-sm shadow-lg hover:shadow-indigo-500/30 transition">Save Product 🚀</button>
                </div>
            </form>
        </div>
    </main>

</body>
</html>