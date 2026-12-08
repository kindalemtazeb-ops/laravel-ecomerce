<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Add New Product') }} - HabeshaCart Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <!-- Header -->
    <header class="border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <h1 class="text-xl font-black text-slate-950">{{ __('Admin - Dashboard Management') }}</h1>
            <a href="{{ route('admin.products.index') }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ __('Manage Products') }}</a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="mb-6 text-2xl font-black text-slate-950">{{ __('Add New Product') }}</h2>

            @if ($errors->any())
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="grid gap-5">
                @csrf

                <!-- Product Name -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Product Name') }}</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Category') }}</label>
                    <select name="category_id" required class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">{{ __('Select Category') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Price -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Price') }} (ETB)</label>
                    <input type="number" min="0" step="0.01" name="price" value="{{ old('price') }}" required class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <!-- Stock -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Stock Quantity') }}</label>
                    <input type="number" min="0" name="stock" value="{{ old('stock', 1) }}" required class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Description') }}</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>
                </div>

                <!-- Sponsored / Ad Product -->
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <label class="inline-flex items-center gap-2.5 text-sm font-bold text-slate-800">
                        <input type="checkbox" name="is_ad" value="1" @checked(old('is_ad')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>{{ __('Sponsored / Ad Product') }}</span>
                    </label>
                </div>

                <!-- Product Image -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">{{ __('Product Image') }}</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/gif" class="w-full rounded-xl border border-slate-300 p-2 text-sm text-slate-500 file:mr-4 file:rounded-full file:border-0 file:bg-amber-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-amber-900 hover:file:bg-amber-200">
                </div>
                <div>
                    <label for="images" class="block text-gray-700 text-sm font-bold mb-2">{{ __('Additional product images') }}</label>
                    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple class="w-full rounded-xl border border-slate-300 p-2 text-sm text-slate-500">
                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload up to :count additional images. JPG, PNG, or GIF; maximum 2 MB each.', ['count' => 5]) }}</p>
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <a href="{{ route('admin.products.index') }}" class="rounded-full bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700">{{ __('Cancel') }}</a>
                    <button type="submit" class="rounded-full border border-amber-400 bg-amber-300 px-5 py-2.5 text-sm font-bold text-slate-950 hover:bg-amber-400">{{ __('Save Product') }}</button>
                </div>
            </form>
        </div>
    </main>

</body>
</html>