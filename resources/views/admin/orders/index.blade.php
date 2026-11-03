<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Manage Orders') }} - Admin Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">🛠️ {{ __('Admin - Manage Orders') }}</h1>
            <a href="{{ route('admin.products.index') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">{{ __('Manage Products') }}</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">{{ __('Customer Orders List') }}</h2>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Order ID') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Phone / Address / Items') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Total Amount') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($orders as $order)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900">#{{ $order->id }}</td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <span class="font-semibold">{{ __('Phone') }}:</span> {{ $order->phone }} <br>
                                <span class="font-semibold">{{ __('Address') }}:</span> {{ $order->shipping_address }} <br>
                                <div class="mt-2 text-xs text-gray-600 bg-gray-50 p-2 rounded border">
                                    <span class="font-bold text-gray-800">{{ __('Purchased Items') }}:</span>
                                    <ul class="list-disc list-inside mt-1 space-y-1">
                                        @foreach($order->items as $item)
                                            <li>
                                                <span class="font-medium text-indigo-600">{{ $item->product->name ?? __('Product') }}</span> 
                                                ({{ __('Quantity') }}: {{ $item->quantity }}) - 
                                                {{ number_format($item->price, 2) }} ETB
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                {{ number_format($order->total_price, 2) }} ETB
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ strtolower($order->status) == 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="flex items-center space-x-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="border-gray-300 rounded-md text-sm p-1">
                                        <option value="Pending" {{ $order->status == 'Pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                                        <option value="Paid" {{ $order->status == 'Paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                        <option value="Completed" {{ $order->status == 'Completed' ? 'selected' : '' }}>{{ __('Completed') }}</option>
                                        <option value="Cancelled" {{ $order->status == 'Cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
                                    </select>
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded text-xs">
                                        {{ __('Update') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>