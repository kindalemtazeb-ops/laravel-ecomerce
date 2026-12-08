<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Edit Product') }} - Admin Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-800">

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            
            <!-- Header -->
            <div class="mb-6 flex flex-col justify-between gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center">
                <h2 class="text-2xl font-black text-slate-950">✏️ {{ __('Edit Product') }}: {{ $product->name }}</h2>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                    &larr; {{ __('Back to Dashboard') }}
                </a>
            </div>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl mb-6 text-xs font-semibold">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Edit Form -->
            <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Product Name -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Product Name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full px-4 py-2.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Category') }}</label>
                    <select name="category_id" required class="w-full px-4 py-2.5 text-xs border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ $product->category_id == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Price & Stock -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Price') }} (ETB)</label>
                        <input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required class="w-full px-4 py-2.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Stock') }}</label>
                        <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" required class="w-full px-4 py-2.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Description') }}</label>
                    <textarea name="description" rows="4" class="w-full px-4 py-2.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description', $product->description) }}</textarea>
                </div>

                <!-- Product Image -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Product Image') }}</label>
                    <div class="mb-3">
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-20 h-20 object-cover rounded-xl border border-gray-200">
                    </div>
                    <input type="file" name="image" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>
                <div>
                    <label for="images" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('Additional product images') }}</label>
                    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple class="w-full text-xs text-gray-500">
                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload up to :count additional images. JPG, PNG, or GIF; maximum 2 MB each.', ['count' => max(0, 5 - count($product->gallery_images ?? []))]) }}</p>
                </div>

                <!-- Submit Button -->
                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-4 sm:flex-row">
                    <a href="{{ route('admin.products.index') }}" class="px-5 py-2.5 text-xs font-bold text-gray-600 bg-gray-100 rounded-xl hover:bg-gray-200 transition">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit" class="rounded-full border border-amber-400 bg-amber-300 px-6 py-2.5 text-xs font-bold text-slate-950 shadow-sm transition hover:bg-amber-400">
                        {{ __('Update Product') }} 🚀
                    </button>
                </div>

            </form>
        </div>
    </div>

</body>
</html>