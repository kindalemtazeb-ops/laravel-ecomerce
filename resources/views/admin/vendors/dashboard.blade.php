<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Vendor Dashboard') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">

    <div class="container mx-auto p-6">
        <div class="flex justify-between items-center mb-6 bg-white p-4 rounded-lg shadow">
            <h1 class="text-2xl font-bold text-gray-800">🛒 {{ __('Vendor Dashboard') }}</h1>
            <div class="flex items-center gap-4">
                <span class="text-green-600 font-semibold bg-green-50 px-3 py-1 rounded-full text-sm">
                    {{ __('Status') }}: {{ ucfirst($vendor->status) }} ✅
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 text-sm">
                        {{ __('Logout') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">{{ __('Shop Name') }}</h3>
                <p class="text-xl font-bold text-gray-800 mt-2">{{ $vendor->shop_name }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">{{ __('Transaction ID') }}</h3>
                <p class="text-xl font-bold text-gray-800 mt-2 font-mono">{{ $vendor->transaction_id }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">{{ __('Posted Products') }}</h3>
                <p class="text-xl font-bold text-blue-600 mt-2">0 {{ __('Products') }}</p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-lg font-bold text-gray-800 mb-4">📦 {{ __('Add New Product') }}</h2>
            <p class="text-gray-600 text-sm mb-4">{{ __('Here you can add and manage new products for your store.') }}</p>
            <a href="#" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 text-sm inline-block">
                + {{ __('Add Product') }}
            </a>
        </div>
    </div>

</body>
</html>