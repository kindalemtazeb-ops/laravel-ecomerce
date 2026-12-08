<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Manage Orders') }} - Admin Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <header class="border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('Admin Dashboard') }}</p>
                <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">{{ __('Admin - Manage Orders') }}</h1>
            </div>
            <a href="{{ route('admin.products.index') }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ __('Manage Products') }}</a>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <h2 class="mb-6 text-2xl font-black text-slate-950">{{ __('Customer Orders List') }}</h2>

        <form action="{{ route('admin.orders.index') }}" method="GET" class="mb-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row">
            <label for="tracking_number" class="sr-only">{{ __('Search tracking number') }}</label>
            <input id="tracking_number" name="tracking_number" type="search" value="{{ request('tracking_number') }}" maxlength="14" placeholder="{{ __('Search tracking number') }}" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-indigo-700 focus:ring-indigo-700">
            <button type="submit" class="rounded-lg bg-indigo-700 px-5 py-2 text-sm font-bold text-white transition hover:bg-indigo-800">{{ __('Search') }}</button>
            @if (request()->filled('tracking_number'))
                <a href="{{ route('admin.orders.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-center text-sm font-bold text-slate-700 transition hover:bg-slate-50">{{ __('Clear') }}</a>
            @endif
        </form>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Order ID') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Delivery tracking') }}</th>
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
                            <td class="px-6 py-4 align-top text-sm">
                                <p class="font-mono font-bold text-slate-900">{{ $order->tracking_number }}</p>
                                <p class="mt-1 font-semibold text-indigo-800">{{ __($order->delivery_status) }}</p>
                                <p class="mt-1 text-xs text-slate-600">{{ $order->current_location }}</p>
                                <form action="{{ route('admin.orders.tracking.update', $order) }}" method="POST" class="mt-3 grid min-w-56 gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label for="delivery_status_{{ $order->id }}" class="sr-only">{{ __('Delivery status') }}</label>
                                    <select id="delivery_status_{{ $order->id }}" name="delivery_status" required class="rounded-md border-gray-300 text-xs">
                                        @foreach ($deliveryStatuses as $deliveryStatus)
                                            <option value="{{ $deliveryStatus }}" @selected($order->delivery_status === $deliveryStatus)>{{ __($deliveryStatus) }}</option>
                                        @endforeach
                                    </select>
                                    <label for="location_{{ $order->id }}" class="sr-only">{{ __('Current location') }}</label>
                                    <input id="location_{{ $order->id }}" name="location" type="text" value="{{ $order->current_location }}" maxlength="255" required placeholder="{{ __('Current location') }}" class="rounded-md border-gray-300 text-xs">
                                    <label for="description_{{ $order->id }}" class="sr-only">{{ __('Update note') }}</label>
                                    <textarea id="description_{{ $order->id }}" name="description" rows="2" maxlength="1000" placeholder="{{ __('Update note') }}" class="rounded-md border-gray-300 text-xs"></textarea>
                                    <button type="submit" class="rounded bg-teal-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-800">{{ __('Save tracking update') }}</button>
                                </form>
                                @if ($order->trackingEvents->isNotEmpty())
                                    <details class="mt-3">
                                        <summary class="cursor-pointer text-xs font-semibold text-slate-700">{{ __('Tracking history') }}</summary>
                                        <ol class="mt-2 flex min-w-56 flex-col gap-2">
                                            @foreach ($order->trackingEvents as $event)
                                                <li class="text-xs text-slate-600">
                                                    <strong class="text-slate-800">{{ __($event->status) }}</strong> · {{ $event->location }} · {{ $event->created_at->format('M d, Y H:i') }}
                                                    @if ($event->description)
                                                        <p class="mt-1">{{ $event->description }}</p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ol>
                                    </details>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <span class="font-semibold">{{ __('Phone') }}:</span> {{ $order->phone }} <br>
                                <span class="font-semibold">{{ __('Address') }}:</span> {{ $order->shipping_address }} <br>
                                @if ($order->payment_method)
                                    <span class="font-semibold">{{ __('Payment method') }}:</span>
                                    @if ($order->payment_method === 'cbe_birr')
                                        {{ __('CBE Birr') }}
                                    @elseif ($order->payment_method === 'bank_transfer')
                                        {{ __('Bank transfer') }}
                                    @elseif ($order->payment_method === 'telebirr')
                                        Telebirr
                                    @elseif ($order->payment_method === 'chapa')
                                        Chapa
                                    @endif
                                    <br>
                                @endif
                                @if ($order->transaction_id)
                                    <span class="font-semibold">{{ __('Transaction ID') }}:</span> {{ $order->transaction_id }} <br>
                                @endif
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
        <div class="mt-5">{{ $orders->links() }}</div>
    </main>

</body>
</html>