<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Edit Product') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 sm:py-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="mb-6 flex flex-col justify-between gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center">
                <h1 class="text-2xl font-black text-slate-950">✏️ ምርቱን ማስተካከል (Edit Product)</h1>
                <a href="{{ route('vendor.products') }}" class="text-sm font-bold text-indigo-700 hover:underline">{{ __('Back to Dashboard') }}</a>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('vendor.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="name" class="mb-2 block font-medium text-gray-700">Product Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" maxlength="255" class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label for="category_id" class="mb-2 block font-medium text-gray-700">Category</label>
                    <select id="category_id" name="category_id" class="w-full rounded-lg border bg-white px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label for="price" class="mb-2 block font-medium text-gray-700">Price (ETB)</label>
                    <input id="price" type="number" min="0" step="0.01" name="price" value="{{ old('price', $product->price) }}" class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label for="stock" class="mb-2 block font-medium text-gray-700">Stock Quantity</label>
                    <input id="stock" type="number" min="0" step="1" name="stock" value="{{ old('stock', $product->stock) }}" class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label for="description" class="mb-2 block font-medium text-gray-700">Description</label>
                    <textarea id="description" name="description" rows="4" class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $product->description) }}</textarea>
                </div>

                <!-- Sponsored / Ad Product -->
                <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="is_ad" value="1" @checked(old('is_ad', $product->is_ad)) class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>Sponsored / Ad Product (ማስታወቂያ / ስፖንሰርድ ዕቃ)</span>
                    </label>
                </div>

                <div class="mb-4">
                    <label for="image" class="mb-2 block font-medium text-gray-700">Product Image</label>
                    <div class="mb-2">
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-20 h-20 object-cover rounded">
                    </div>
                    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif" class="w-full rounded-lg border bg-gray-50 px-4 py-2">
                    <p class="mt-1 text-xs text-gray-500">Optional. JPG, PNG, or GIF; maximum 2 MB.</p>
                </div>

                <div class="mb-4">
                    <label for="images" class="mb-2 block font-medium text-gray-700">{{ __('Additional product images') }}</label>
                    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple class="w-full rounded-lg border bg-gray-50 px-4 py-2">
                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload up to :count additional images. JPG, PNG, or GIF; maximum 2 MB each.', ['count' => max(0, 5 - count($product->gallery_images ?? []))]) }}</p>
                </div>

                <div class="mt-6 flex flex-col-reverse justify-between gap-3 border-t border-slate-100 pt-4 sm:flex-row">
                    <a href="{{ route('vendor.products') }}" class="rounded-full bg-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-200">
                        ይቅር (Cancel)
                    </a>
                    <button type="submit" class="rounded-full border border-amber-400 bg-amber-300 px-6 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-amber-400">
                        ለውጦችን አስቀምጥ (Update Product)
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>