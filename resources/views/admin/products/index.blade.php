<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dashboard Management | HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 font-sans antialiased text-gray-800" x-data="{ currentTab: 'products', search: '' }">

    <div class="flex h-screen overflow-hidden">
        
        <!-- 🟣 Sidebar (የግራ ማውጫ) -->
        <aside class="w-64 bg-indigo-600 text-white flex flex-col shadow-lg hidden md:flex">
            <div class="h-16 flex items-center px-6 text-xl font-black bg-indigo-700 tracking-wider">
                🛒 HABESHACART
            </div>

            <nav class="flex-1 px-4 py-6 space-y-2 text-sm font-semibold">
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    📊 Dashboard
                </a>
                
                <!-- Products Tab Button -->
                <button @click.prevent="currentTab = 'products'" 
                        :class="currentTab === 'products' ? 'bg-indigo-700 text-white' : 'hover:bg-indigo-700/40 text-indigo-100'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    📦 Products
                </button>

                <!-- Orders Tab Button (በዚሁ ዳሽቦርድ ውስጥ በታብ መልክ እንዲከፈት) -->
<button @click.prevent="currentTab = 'orders'" 
        :class="currentTab === 'orders' ? 'bg-indigo-700 text-white' : 'hover:bg-indigo-700/40 text-indigo-100'"
        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
    📦 Orders
</button>

                <!-- Vendors Tab Button -->
                <button @click.prevent="currentTab = 'vendors'" 
                        :class="currentTab === 'vendors' ? 'bg-indigo-700 text-white' : 'hover:bg-indigo-700/40 text-indigo-100'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    🛍️ Vendors
                </button>

                <!-- Users Tab Button -->
                <button @click.prevent="currentTab = 'users'" 
                        :class="currentTab === 'users' ? 'bg-indigo-700 text-white' : 'hover:bg-indigo-700/40 text-indigo-100'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    👥 Users
                </button>

                <!-- Reports Tab Button -->
                <button @click.prevent="currentTab = 'reports'" 
                        :class="currentTab === 'reports' ? 'bg-indigo-700 text-white' : 'hover:bg-indigo-700/40 text-indigo-100'"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-xl transition text-left">
                    📈 Reports
                </button>
            </nav>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col overflow-y-auto">
            
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-gray-200 flex justify-between items-center px-6 sticky top-0 z-30 shadow-sm">
                <div class="flex items-center gap-3">
                    <button class="text-gray-600 hover:text-gray-900 focus:outline-none text-xl font-bold p-1">
                        ☰
                    </button>
                    <h1 class="text-sm font-bold text-gray-700" x-text="currentTab === 'products' ? 'Products Management' : (currentTab === 'orders' ? 'Customer Orders List' : (currentTab === 'vendors' ? 'Vendor Approvals Management' : (currentTab === 'users' ? 'Users Management' : 'Platform Reports')))"></h1>
                </div>

                <!-- Admin Profile -->
                <div class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition">
                    <img src="{{ asset('images/admin-profile.jpg') }}" 
                         onerror="this.src='https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=100&h=100&fit=crop&crop=faces'"
                         alt="Admin" class="w-9 h-9 rounded-full object-cover border border-gray-200 shadow-sm">
                    <span class="text-xs font-bold text-gray-800">Admin</span>
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-8">

                <!-- 📦 PRODUCTS SECTION -->
                <div x-show="currentTab === 'products'">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">Products</h2>
                        <a href="{{ url('admin/products/create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-md transition">
                            + Add new Product
                        </a>
                    </div>

                    @if(session('success'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-2xl mb-6 text-sm font-semibold shadow-sm">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-600">
                            <span>Per Page</span>
                            <select class="border border-gray-200 rounded-lg px-2 py-1 bg-white focus:outline-none">
                                <option>10</option>
                                <option>25</option>
                            </select>
                            <span>Found {{ isset($products) ? $products->count() : 0 }} products</span>
                        </div>
                        <div>
                            <input type="text" x-model="search" placeholder="Type to Search products" class="w-full sm:w-64 px-3 py-1.5 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">ID</th>
                                    <th class="py-4 px-6">Image</th>
                                    <th class="py-4 px-6">Title</th>
                                    <th class="py-4 px-6">Price</th>
                                    <th class="py-4 px-6">Last Updated At</th>
                                    <th class="py-4 px-6 text-right">Actions</th>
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
                                                        <span class="text-[10px] text-gray-400">No</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 text-sm">
                                                {{ $product->name }}
                                                <span class="block text-[11px] font-normal text-indigo-600">Store: {{ $product->vendor?->shop_name ?? 'Unknown' }} | Status: {{ ucfirst($product->status) }}</span>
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
                                                            አጽድቅ ✅
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-emerald-600 font-bold text-xs">ተፈቅዷል ✓</span>
                                                @endif

                                                <div class="relative">
                                                    <button @click="openDropdown = !openDropdown" class="text-gray-400 hover:text-gray-600 font-bold px-2 py-1 text-base focus:outline-none" title="Options">
                                                        ⋮
                                                    </button>
                                                    <div x-show="openDropdown" @click.away="openDropdown = false" style="display: none;" class="absolute right-0 mt-2 w-36 bg-white border border-gray-200 rounded-xl shadow-lg py-1 z-50 text-left">
                                                        <a href="{{ url('admin/products/' . $product->id . '/edit') }}" class="block px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition">
                                                            ✏️ Edit
                                                        </a>
                                                        <form action="{{ url('admin/products/' . $product->id) }}" method="POST" onsubmit="return confirm('እርግጠኛ ነህ ይህንን ምርት ማጥፋት ትፈልጋለህ?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                                                🗑️ Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-10 text-center text-gray-400 text-sm font-medium">ምንም የተለጠፈ ዕቃ የለም።</td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
<!-- 📦 ORDERS SECTION (በዚሁ ዳሽቦርድ ውስጥ በታብ መልክ የሚከፈት) -->
<div x-show="currentTab === 'orders'" style="display: none;">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-black text-gray-900">Customer Orders List (Total: {{ isset($orders) ? count($orders) : 0 }})</h2>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                    <th class="py-4 px-6">ORDER ID</th>
                    <th class="py-4 px-6">PHONE / ADDRESS / ITEMS</th>
                    <th class="py-4 px-6">TOTAL PRICE</th>
                    <th class="py-4 px-6">STATUS</th>
                    <th class="py-4 px-6 text-right">ACTION</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                @if(isset($orders) && count($orders) > 0)
                    @foreach($orders as $order)
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-4 px-6 font-bold text-gray-900">#{{ $order->id }}</td>
                            <td class="py-4 px-6">
                                <div class="space-y-1">
                                    <p class="font-bold text-gray-800">ስልክ: <span class="font-normal">{{ $order->phone ?? 'N/A' }}</span></p>
                                    <p class="font-bold text-gray-800">አድራሻ: <span class="font-normal">{{ $order->shipping_address ?? 'Debark, University Road' }}</span></p>
                                    <div class="bg-gray-50 p-2 rounded-xl border border-gray-100 mt-2">
                                        <p class="font-bold text-gray-700 mb-1">የተገዙ ዕቃዎች:</p>
                                        @if(isset($order->items) && count($order->items) > 0)
                                            @foreach($order->items as $item)
                                                <p class="text-gray-600">• {{ $item->product->name ?? 'Product' }} (x{{ $item->quantity }})</p>
                                            @endforeach
                                        @else
                                            <p class="text-gray-400 italic">ምንም ዝርዝር የለም</p>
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
                                        <option value="Pending" {{ strtolower($order->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="Paid" {{ strtolower($order->status) == 'paid' ? 'selected' : '' }}>Paid</option>
                                        <option value="Completed" {{ strtolower($order->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="Cancelled" {{ strtolower($order->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded-lg text-xs font-bold transition shadow-sm">
                                        Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="5" class="py-12 text-center text-gray-400 text-sm font-medium">
                            🛒 እስካሁን ምንም የተመዘገበ ትዕዛዝ (Order) የለም።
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
                        <h2 class="text-2xl font-black text-gray-900">Admin - Vendor Approvals</h2>
                    </div>

                    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">#ID</th>
                                    <th class="py-4 px-6">የሱቅ ስም (SHOP NAME)</th>
                                    <th class="py-4 px-6">ኢሜይል</th>
                                    <th class="py-4 px-6">የክፍያ ትራንዛክሽን (TRANSACTION ID)</th>
                                    <th class="py-4 px-6">ሁኔታ (STATUS)</th>
                                    <th class="py-4 px-6 text-right">እርምጃ (ACTION)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs font-medium text-gray-700">
                                @if(isset($vendors) && count($vendors) > 0)
                                    @foreach($vendors as $vendor)
                                        <tr class="hover:bg-gray-50/60 transition">
                                            <td class="py-4 px-6 text-gray-500 font-bold">#{{ $vendor->id }}</td>
                                            <td class="py-4 px-6 font-bold text-gray-900 text-sm">{{ $vendor->shop_name }}</td>
                                            <td class="py-4 px-6 text-gray-600">{{ $vendor->email ?? 'kindalemtazeb@gmail.com' }}</td>
                                            <td class="py-4 px-6 font-bold text-gray-800">{{ $vendor->transaction_id ?? '2424' }}</td>
                                            <td class="py-4 px-6">
                                                <span class="text-emerald-600 font-bold">Approved</span>
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                <span class="text-emerald-600 font-bold text-xs">ጸድቋል ✓</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="6" class="py-10 text-center text-gray-400 text-sm font-medium">ምንም የተመዘገበ ቬንደር የለም።</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 👥 USERS SECTION -->
                <div x-show="currentTab === 'users'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">Users Management</h2>
                    </div>

                    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                    <th class="py-4 px-6">#ID</th>
                                    <th class="py-4 px-6">ስም (Name)</th>
                                    <th class="py-4 px-6">ኢሜይል (Email)</th>
                                    <th class="py-4 px-6">የተመዘገበበት ቀን</th>
                                    <th class="py-4 px-6 text-right">እርምጃ (Action)</th>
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
                                                <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-lg text-xs font-black">ንቁ (Active)</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-gray-400 text-sm font-medium">ምንም የተመዘገበ ዩዘር የለም።</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 📈 REPORTS SECTION -->
                <div x-show="currentTab === 'reports'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-black text-gray-900">Platform Reports & Analytics</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">ጠቅላላ ቬንደሮች</h3>
                            <p class="text-2xl font-black text-indigo-600 mt-2">{{ isset($vendors) ? $vendors->count() : 0 }}</p>
                        </div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">ጠቅላላ ምርቶች</h3>
                            <p class="text-2xl font-black text-emerald-600 mt-2">{{ isset($products) ? $products->count() : 0 }}</p>
                        </div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200">
                            <h3 class="text-xs font-bold text-gray-400 uppercase">የፕላትፎርም ሁኔታ</h3>
                            <p class="text-lg font-bold text-gray-800 mt-2">ንቁ (Active) ✅</p>
                        </div>
                    </div>
                </div>

            </main>

        </div>
    </div>

</body>
</html>