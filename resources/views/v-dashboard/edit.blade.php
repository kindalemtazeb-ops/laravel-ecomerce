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
                <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded">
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
                    <label class="block text-gray-700 font-medium mb-2">የምርቱ ስም (Product Name)</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">ካቴጎሪ (Category)</label>
                    <select name="category_id" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ $product->category_id == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">ዋጋ በብር (Price)</label>
                    <input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">ብዛት / ስታክ (Stock)</label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">መግለጫ (Description)</label>
                    <textarea name="description" rows="4" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $product->description) }}</textarea>
                </div>

                <!-- Sponsored / Ad Product -->
                <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="is_ad" value="1" @checked(old('is_ad', $product->is_ad)) class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>Sponsored / Ad Product (ማስታወቂያ / ስፖንሰርድ ዕቃ)</span>
                    </label>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">የምርቱ ፎቶ (Image)</label>
                    @if($product->image)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $product->image) }}" alt="Product Image" class="w-20 h-20 object-cover rounded">
                        </div>
                    @endif
                    <input type="file" name="image" class="w-full px-4 py-2 border rounded-lg bg-gray-50">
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