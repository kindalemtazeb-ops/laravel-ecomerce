<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Admin - Dashboard Management') }} | HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800" x-data="{ currentTab: 'products', search: '' }">

    <div class="flex h-screen overflow-hidden">
        
        <!-- 🟣 Sidebar (የግራ ማውጫ) -->
        <aside class="hidden w-64 shrink-0 flex-col bg-slate-950 text-white shadow-lg md:flex">
            <div class="flex h-16 items-center bg-slate-900 px-6 text-lg font-black tracking-tight">
                HABESHA<span class="text-amber-400">CART</span>
            </div>

            <nav class="grid flex-1 content-start gap-2 px-4 py-6 text-sm font-semibold">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-200 transition hover:bg-slate-800">
                    📊 {{ __('Dashboard') }}
                </a>
                
                <!-- Products Tab Button -->
                <button @click.prevent="currentTab = 'products'" 
                        :class="currentTab === 'products' ? 'bg-slate-800 text-white' : 'text-slate-200 hover:bg-slate-800'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    📦 {{ __('Products') }}
                </button>

                <!-- Orders Tab Button -->
                <button @click.prevent="currentTab = 'orders'" 
                        :class="currentTab === 'orders' ? 'bg-slate-800 text-white' : 'text-slate-200 hover:bg-slate-800'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    📦 {{ __('Orders') }}
                </button>

                <!-- Vendors Tab Button -->
                <button @click.prevent="currentTab = 'vendors'" 
                        :class="currentTab === 'vendors' ? 'bg-slate-800 text-white' : 'text-slate-200 hover:bg-slate-800'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    🛍️ {{ __('Vendors') }}
                </button>

                <!-- Users Tab Button -->
                <button @click.prevent="currentTab = 'users'" 
                        :class="currentTab === 'users' ? 'bg-slate-800 text-white' : 'text-slate-200 hover:bg-slate-800'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    👥 {{ __('Users') }}
                </button>

                <!-- Reports Tab Button -->
                <button @click.prevent="currentTab = 'reports'" 
                        :class="currentTab === 'reports' ? 'bg-slate-800 text-white' : 'text-slate-200 hover:bg-slate-800'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    📈 {{ __('Reports') }}
                </button>
            </nav>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col overflow-y-auto">
            
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
                <div class="flex items-center gap-3">
                    <button class="text-gray-600 hover:text-gray-900 focus:outline-none text-xl font-bold p-1">
                        ☰
                    </button>
                    <h1 class="text-sm font-bold text-gray-700" x-text="currentTab === 'products' ? '{{ __('Products Management') }}' : (currentTab === 'orders' ? '{{ __('Customer Orders List') }}' : (currentTab === 'vendors' ? '{{ __('Vendor Approvals Management') }}' : (currentTab === 'users' ? '{{ __('Users Management') }}' : '{{ __('Platform Reports') }}')))"></h1>
                </div>

                <!-- Right Header Items (Language Switcher & Admin Profile) -->
                <div class="flex items-center gap-4">
                    
                    <!-- 🌐 ቋንቋ መቀየሪያ (Language Switcher) -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button" class="flex items-center gap-2 bg-gray-100 hover:bg-gray-200 px-3.5 py-2 rounded-xl text-xs font-bold text-gray-700 transition border border-gray-200 shadow-sm">
                            <span class="text-base">🌐</span>
                            <span class="hidden sm:inline">{{ __('Language') }}:</span>
                            <span class="uppercase tracking-wider">{{ app()->getLocale() }}</span>
                            <svg class="w-3.5 h-3.5 ml-0.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        
                        <div x-show="open" @click.away="open = false" style="display: none;" class="absolute right-0 mt-2 w-44 bg-white border border-gray-100 rounded-2xl shadow-xl py-2 z-50">
                            <a href="{{ route('change.lang', 'am') }}" class="flex items-center px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">🇪🇹 አማርኛ</a>
                            <a href="{{ route('change.lang', 'om') }}" class="flex items-center px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">🇪🇹 Afaan Oromoo</a>
                            <a href="{{ route('change.lang', 'ti') }}" class="flex items-center px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">🇪🇹 ትግርኛ</a>
                            <a href="{{ route('change.lang', 'ar') }}" class="flex items-center px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">🇸🇦 العربية</a>
                            <a href="{{ route('change.lang', 'en') }}" class="flex items-center px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">🇬🇧 English</a>
                        </div>
                    </div>

                    <!-- Admin Profile -->
                    <div class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-100 font-black text-amber-900">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                        <span class="text-xs font-bold text-slate-800">{{ auth()->user()->name }}</span>
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>

                </div>
            
                <form method="POST" action="{{ route('logout') }}" class="ml-2">
                    @csrf
                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-extrabold text-rose-700 hover:bg-rose-600 hover:text-white transition">
                        {{ __('Log Out') }}
                    </button>
                </form>
            </header>

            <!-- Page Content -->
            <main class="p-4 sm:p-6 lg:p-8">

                <!-- 📦 PRODUCTS SECTION -->
                <div x-show="currentTab === 'products'">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">{{ __('Products') }}</h2>
                        <a href="{{ route('admin.products.create') }}" class="rounded-full border border-amber-400 bg-amber-300 px-4 py-2.5 text-xs font-bold text-slate-950 shadow-sm transition hover:bg-amber-400">
                            + {{ __('Add new Product') }}
                        </a>
                    </div>

                    @if(session('success'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-2xl mb-6 text-sm font-semibold shadow-sm">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-600">
                            <span>{{ __('Per Page') }}</span>
                            <select class="border border-gray-200 rounded-lg px-2 py-1 bg-white focus:outline-none">
                                <option>10</option>
                                <option>25</option>
                            </select>
                            <span>{{ __('Found') }} {{ isset($products) ? $products->count() : 0 }} {{ __('products') }}</span>
                        </div>
                        <div>
                            <input type="text" x-model="search" placeholder="{{ __('Type to Search products') }}" class="w-full sm:w-64 px-3 py-1.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">ID</th>
                                    <th class="py-4 px-6">{{ __('Image') }}</th>
                                    <th class="py-4 px-6">{{ __('Title') }}</th>
                                    <th class="py-4 px-6">{{ __('Price') }}</th>
                                    <th class="py-4 px-6">{{ __('Last Updated At') }}</th>
                                    <th class="py-4 px-6 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                                @if(isset($products))
                                    @forelse($products as $product)
                                        <tr class="hover:bg-gray-50/60 transition relative" x-data="{ openDropdown: false }" x-show="search === '' || '{{ strtolower($product->name) }}'.includes(search.toLowerCase())">
                                            <td class="py-4 px-6 text-gray-500 font-bold">{{ $product->id }}</td>
                                            <td class="py-4 px-6">
                                                <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 flex items-center justify-center">
                                                    @if($product->image)
                                                        <img src="{{ asset('storage/' . $product->image) }}" class="w-full h-full object-cover">
                                                    @else
                                                        <span class="text-[10px] text-gray-400">{{ __('No') }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 text-sm">
                                                {{ $product->name }}
                                                <span class="block text-[11px] font-normal text-indigo-600">{{ __('Store') }}: {{ $product->vendor?->shop_name ?? __('Unknown') }} | {{ __('Status') }}: {{ ucfirst($product->status) }}</span>
                                            </td>
                                            <td class="py-4 px-6 text-gray-900 font-black text-sm">
                                                {{ number_format($product->price, 2) }} ETB
                                            </td>
                                            <td class="py-4 px-6 text-gray-400">
                                                {{ $product->updated_at->format('Y-m-d H:i:s') }}
                                            </td>
                                            <td class="py-4 px-6 text-right space-x-2 flex items-center justify-end gap-2 relative">
                                                @if($product->status !== 'approved')
                                                    <form action="{{ route('admin.products.approve', $product->id) }}" method="POST" class="inline-block">
                                                        @csrf
                                                        @method('PUT')
                                                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-black shadow transition">
                                                            {{ __('Approve') }} ✅
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-emerald-600 font-bold text-xs">{{ __('Approved') }} ✓</span>
                                                @endif

                                                <div class="relative">
                                                    <button @click="openDropdown = !openDropdown" class="text-gray-400 hover:text-gray-600 font-bold px-2 py-1 text-base focus:outline-none" title="{{ __('Options') }}">
                                                        ⋮
                                                    </button>
                                                    <div x-show="openDropdown" @click.away="openDropdown = false" style="display: none;" class="absolute right-0 mt-2 w-36 bg-white border border-gray-200 rounded-xl shadow-lg py-1 z-50 text-left">
                                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="block px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition">
                                                            ✏️ {{ __('Edit') }}
                                                        </a>
                                                        <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this product?') }}');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                                                🗑️ {{ __('Delete') }}
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-10 text-center text-gray-400 text-sm font-medium">{{ __('No products posted yet.') }}</td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 📦 ORDERS SECTION -->
                <div x-show="currentTab === 'orders'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">{{ __('Customer Orders List') }} ({{ __('Total') }}: {{ isset($orders) ? count($orders) : 0 }})</h2>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">{{ __('ORDER ID') }}</th>
                                    <th class="py-4 px-6">{{ __('PHONE / ADDRESS / ITEMS') }}</th>
                                    <th class="py-4 px-6">{{ __('TOTAL PRICE') }}</th>
                                    <th class="py-4 px-6">{{ __('STATUS') }}</th>
                                    <th class="py-4 px-6 text-right">{{ __('ACTION') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                                @if(isset($orders) && count($orders) > 0)
                                    @foreach($orders as $order)
                                        <tr class="hover:bg-gray-50/60 transition">
                                            <td class="py-4 px-6 font-bold text-gray-900">#{{ $order->id }}</td>
                                            <td class="py-4 px-6">
                                                <div class="space-y-1">
                                                    <p class="font-bold text-gray-800">{{ __('Phone') }}: <span class="font-normal">{{ $order->phone ?? 'N/A' }}</span></p>
                                                    <p class="font-bold text-gray-800">{{ __('Address') }}: <span class="font-normal">{{ $order->shipping_address ?? 'Debark, University Road' }}</span></p>
                                                    <div class="bg-gray-50 p-2 rounded-xl border border-gray-100 mt-2">
                                                        <p class="font-bold text-gray-700 mb-1">{{ __('Ordered Items') }}:</p>
                                                        @if(isset($order->items) && count($order->items) > 0)
                                                            @foreach($order->items as $item)
                                                                <p class="text-gray-600">- {{ $item->product->name ?? __('Product') }} (x{{ $item->quantity }})</p>
                                                            @endforeach
                                                        @else
                                                            <p class="text-gray-400 italic">{{ __('No details available') }}</p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6 font-black text-gray-900 text-sm">
                                                {{ number_format((float)$order->total_price, 2) }} ETB
                                            </td>
                                            <td class="py-4 px-6">
                                                <span class="px-3 py-1 rounded-full text-[11px] font-bold 
                                                    @if(strtolower($order->status ?? '') == 'paid' || strtolower($order->status ?? '') == 'completed') bg-emerald-100 text-emerald-700 
                                                    @elseif(strtolower($order->status ?? '') == 'cancelled') bg-rose-100 text-rose-700 
                                                    @else bg-amber-100 text-amber-700 @endif">
                                                    {{ ucfirst($order->status ?? 'Pending') }}
                                                </span>
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="flex items-center justify-end gap-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <select name="status" class="border border-gray-300 rounded-lg px-2 py-1 text-xs focus:outline-none bg-white font-semibold">
                                                        <option value="Pending" {{ strtolower($order->status) == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                                                        <option value="Paid" {{ strtolower($order->status) == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                                        <option value="Completed" {{ strtolower($order->status) == 'completed' ? 'selected' : '' }}>{{ __('Completed') }}</option>
                                                        <option value="Cancelled" {{ strtolower($order->status) == 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
                                                    </select>
                                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded-lg text-xs font-bold transition shadow-sm">
                                                        {{ __('Update') }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="py-12 text-center text-gray-400 text-sm font-medium">
                                            🛒 {{ __('No registered orders found.') }}
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 🛍️ VENDORS SECTION -->
                <div x-show="currentTab === 'vendors'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">{{ __('Admin - Vendor Approvals') }}</h2>
                    </div>

                    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">#ID</th>
                                    <th class="py-4 px-6">{{ __('Shop Name') }}</th>
                                    <th class="py-4 px-6">{{ __('Email') }}</th>
                                    <th class="py-4 px-6">{{ __('Transaction ID') }}</th>
                                    <th class="py-4 px-6">{{ __('Status') }}</th>
                                    <th class="py-4 px-6 text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                                @if(isset($vendors) && count($vendors) > 0)
                                    @foreach($vendors as $vendor)
                                        <tr class="hover:bg-gray-50/60 transition">
                                            <td class="py-4 px-6 text-gray-500 font-bold">#{{ $vendor->id }}</td>
                                            <td class="py-4 px-6 font-bold text-gray-900 text-sm">{{ $vendor->shop_name }}</td>
                                            <td class="py-4 px-6 text-gray-600">{{ $vendor->user?->email ?? 'N/A' }}</td>
                                            <td class="py-4 px-6 font-bold text-gray-800">{{ $vendor->transaction_id ?? __('Payment not sent') }}</td>
                                            <td class="py-4 px-6">
                                                <span class="{{ $vendor->status === 'approved' ? 'text-emerald-600' : 'text-amber-600' }} font-bold">
                                                    {{ ucfirst($vendor->status) }}
                                                </span>
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                @if ($vendor->status !== 'approved')
                                                    <form action="{{ route('admin.vendors.approve', $vendor->id) }}" method="POST" class="inline-block">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-black text-white transition hover:bg-emerald-700">
                                                            {{ __('Approve') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-emerald-600 font-bold text-xs">{{ __('Approved') }} ✓</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="6" class="py-10 text-center text-gray-400 text-sm font-medium">{{ __('No registered vendors found.') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 👥 USERS SECTION -->
                <div x-show="currentTab === 'users'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">{{ __('Users Management') }}</h2>
                    </div>

                    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">#ID</th>
                                    <th class="py-4 px-6">{{ __('Name') }}</th>
                                    <th class="py-4 px-6">{{ __('Email') }}</th>
                                    <th class="py-4 px-6">{{ __('Registration Date') }}</th>
                                    <th class="py-4 px-6 text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                                @if(isset($users) && count($users) > 0)
                                    @foreach($users as $user)
                                        <tr class="hover:bg-gray-50/60 transition">
                                            <td class="py-4 px-6 text-gray-500 font-bold">#{{ $user->id }}</td>
                                            <td class="py-4 px-6 font-bold text-gray-900 text-sm">{{ $user->name }}</td>
                                            <td class="py-4 px-6 text-gray-600">{{ $user->email }}</td>
                                            <td class="py-4 px-6 text-gray-400">{{ $user->created_at ? $user->created_at->format('Y-m-d') : 'N/A' }}</td>
                                            <td class="py-4 px-6 text-right">
                                                <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-lg text-xs font-black">{{ __('Active') }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-gray-400 text-sm font-medium">{{ __('No registered users found.') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 📈 REPORTS SECTION -->
                <div x-show="currentTab === 'reports'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">{{ __('Platform Reports & Analytics') }}</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">{{ __('Total Vendors') }}</h3>
                            <p class="text-2xl font-black text-indigo-600 mt-2">{{ isset($vendors) ? $vendors->count() : 0 }}</p>
                        </div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">{{ __('Total Products') }}</h3>
                            <p class="text-2xl font-black text-emerald-600 mt-2">{{ isset($products) ? $products->count() : 0 }}</p>
                        </div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">{{ __('Platform Status') }}</h3>
                            <p class="text-lg font-bold text-gray-800 mt-2">{{ __('Active') }} ✅</p>
                        </div>
                    </div>
                </div>

            </main>

        </div>
    </div>

</body>
</html>
