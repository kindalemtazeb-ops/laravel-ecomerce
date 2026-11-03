<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HABESHACART - Multi-Vendor E-Commerce Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 font-sans antialiased text-gray-800" x-data="{ wishlist: [] }">
<!-- 🌐 Top Navigation Bar -->
<nav class="bg-slate-900 text-white shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16 gap-4">
            
            <!-- 1. Logo -->
            <div class="flex items-center space-x-3 shrink-0">
                <a href="{{ url('/') }}" class="flex items-center gap-2">
                    <span class="font-black text-xl tracking-wider text-indigo-400">🛒 HABESHACART</span>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="hidden md:flex flex-1 max-w-md mx-4">
                <form action="{{ route('home') }}" method="GET" class="relative w-full">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ምርቶችን እዚህ ይፈልጉ (Search laptops, phones...)" 
                           class="w-full bg-slate-800 text-white text-xs px-4 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 placeholder-gray-400 border border-slate-700">
                    <button type="submit" class="absolute right-3 top-2 text-gray-400 text-xs hover:text-white">🔍</button>
                </form>
            </div>

            <!-- 3. Right Navigation Links & Language Switcher -->
            <div class="flex items-center justify-end gap-3 md:gap-4 ml-auto">
                
                <!-- 🌐 ቋንቋ መቀየሪያ (Language Switcher) -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" type="button" class="flex items-center gap-2 bg-white/10 hover:bg-white/20 px-3.5 py-2 rounded-xl text-xs font-bold text-white transition border border-white/10 shadow-sm">
                        <span class="text-base">🌐</span>
                        <span class="hidden sm:inline">Language:</span>
                        <span class="uppercase tracking-wider">{{ app()->getLocale() }}</span>
                        <svg class="w-3.5 h-3.5 ml-0.5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

                <!-- 🛒 Cart Link -->
                <a href="{{ route('cart.index') }}" class="relative flex items-center gap-1.5 text-gray-300 hover:text-white transition text-sm font-semibold whitespace-nowrap">
                    <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"></path>
                    </svg>
                    <span class="hidden sm:inline">{{ __('Cart') }}</span>

                    @php
                        $cartCount = session('cart') ? count(session('cart')) : 0;
                    @endphp
                    @if($cartCount > 0)
                        <span class="absolute -top-2 -right-3 bg-indigo-500 text-white text-[10px] font-black w-4 h-4 rounded-full flex items-center justify-center shadow">
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>

                <!-- Login -->
                <a href="{{ route('login') }}" class="text-gray-300 hover:text-white text-sm font-semibold transition whitespace-nowrap">
                    {{ __('Login') }}
                </a>

                <!-- Register now -->
                <a href="{{ url('/vendor/register') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition shadow-md whitespace-nowrap">
                    {{ __('Register now') }}
                </a>

            </div>
        </div>
    </div>
</nav>
    
</div>
    <!-- 🟢 Flash Success Notification -->
    @if(session('success'))
        <div class="bg-emerald-500 text-white px-4 py-2.5 shadow-md flex justify-between items-center max-w-xl mx-auto mt-4 rounded-xl text-sm font-medium">
            <span>{{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="text-white hover:text-gray-200 text-lg font-bold ml-4 focus:outline-none">
                &times;
            </button>
        </div>
    @endif

    <!-- 🎨 STEP 1: Hero Banner (የማስታወቂያ ፕሮሞሽን ባነር) -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
        <div class="relative bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 text-white rounded-3xl p-8 sm:p-12 overflow-hidden shadow-xl border border-indigo-700/30">
            <div class="relative z-10 max-w-xl">
                <span class="bg-indigo-500/30 text-indigo-200 border border-indigo-400/30 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">🔥 Mega Ethiopian New Year Sale</span>
                <h1 class="text-3xl sm:text-5xl font-black mt-4 leading-tight">ምርጥ ምርቶችን በታላቅ ቅናሽ ይግዙ!</h1>
                <p class="text-indigo-200 text-sm mt-3 leading-relaxed">የሀገር ውስጥ እና የውጭ ምርቶችን በታማኝ ሱቆች በቅናሽ ዋጋ ያግኙ። ፈጣን ማድረስ እና ደህንነቱ የተጠበቀ የክፍያ አማራጭ።</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="#products-section" class="bg-white text-indigo-900 hover:bg-indigo-50 font-black text-xs px-6 py-3 rounded-xl transition shadow-lg">
                        Shop Now 🛒
                    </a>
                    <a href="{{ url('/vendor/products') }}" class="bg-indigo-600/50 hover:bg-indigo-600 text-white border border-indigo-400/40 font-bold text-xs px-6 py-3 rounded-xl transition">
                        Become a Vendor 🏪
                    </a>
                </div>
            </div>
            <!-- Background Decorative Element -->
            <div class="absolute -right-10 -bottom-10 opacity-20 text-[180px] select-none pointer-events-none">🛍️</div>
        </div>
    </div>

    <!-- 📂 Category Navigation (ከእርስዎ ዳታቤዝ ጋር የተስተካከለ) -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h3 class="text-xs font-black text-gray-400 uppercase tracking-wider mb-4">Browse Categories</h3>
    <div class="flex items-center gap-3 overflow-x-auto pb-2 scrollbar-none">
        
        <a href="{{ route('home') }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == '' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            ✨ All Products
        </a>

        <a href="{{ route('home', ['category' => 'Electronics']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Electronics' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            ⚡ Electronics
        </a>

        <a href="{{ route('home', ['category' => 'Electronics & Laptops']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Electronics & Laptops' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            💻 Electronics & Laptops
        </a>

        <a href="{{ route('home', ['category' => 'Mobile & Accessories']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Mobile & Accessories' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            📱 Mobile & Accessories
        </a>

        <a href="{{ route('home', ['category' => 'Clothing & Fashion']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Clothing & Fashion' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            👕 Clothing & Fashion
        </a>

        <a href="{{ route('home', ['category' => 'Shoes & Bags']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Shoes & Bags' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            👟 Shoes & Bags
        </a>

        <a href="{{ route('home', ['category' => 'Home & Kitchen']) }}" 
           class="px-5 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap {{ request('category') == 'Home & Kitchen' ? 'bg-indigo-600 text-white shadow-md' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            🏠 Home & Kitchen
        </a>

    </div>
</div>

           
    <!-- 📦 STEP 3: Products Grid with Wishlist & Rating -->
    <div id="products-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-black text-gray-900">Featured Products</h2>
                <p class="text-xs text-gray-500">በቅርቡ የተለጠፉ እና ተወዳጅ የሆኑ ምርቶች</p>
            </div>
            <a href="{{ url('/vendor/products') }}" class="text-xs bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-xl transition font-bold shadow-sm">
                🏪 Sell as Vendor
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse($products ?? [] as $product)
                <!-- 📦 ከዳታቤዝ የሚመጡ እውነተኛ ምርቶች -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-300 flex flex-col justify-between group relative">
                    
                    <!-- Wishlist Heart Button -->
                    <button @click="wishlist.includes({{ $product->id }}) ? wishlist = wishlist.filter(id => id !== {{ $product->id }}) : wishlist.push({{ $product->id }})"
                            class="absolute top-3 right-3 z-10 w-8 h-8 rounded-full bg-white/80 backdrop-blur border border-gray-100 flex items-center justify-center text-rose-500 shadow-sm hover:scale-110 transition">
                        <span x-text="wishlist.includes({{ $product->id }}) ? '❤️' : '🤍'"></span>
                    </button>

                    <div>
                        <div class="h-48 bg-gray-50 w-full overflow-hidden flex items-center justify-center relative">
                            @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            @else
                                <span class="text-gray-400 text-xs font-semibold">No Image</span>
                            @endif
                            <span class="absolute bottom-2 left-2 bg-slate-900/70 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur">
                                {{ $product->vendor?->shop_name ?? 'HabeshaCart' }}
                            </span>
                        </div>

                        <div class="p-5">
                            <!-- Rating Stars -->
                            <div class="flex items-center gap-1 mb-2 text-amber-400 text-xs">
                                <span>★★★★★</span>
                                <span class="text-gray-400 text-[10px] font-bold ml-1">(4.8)</span>
                            </div>

                            <h3 class="font-bold text-gray-900 text-sm mb-2 line-clamp-2 hover:text-indigo-600 transition">{{ $product->name }}</h3>
                            <p class="text-indigo-600 font-black text-lg">{{ number_format($product->price, 2) }} ETB</p>
                        </div>
                    </div>

                    <!-- Add to Cart Form -->
                    <div class="p-5 pt-0">
                        <form action="{{ route('cart.add', $product->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-md flex items-center justify-center gap-2">
                                🛒 Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <!-- 💻 ዳታቤዝ ውስጥ ዕቃ ከሌለ የሚታዩ ናሙና (Demo) ምርቶች -->
                
                <!-- Demo Product 1 -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between group hover:shadow-lg transition">
                    <div>
                        <div class="h-48 bg-gray-100 rounded-2xl mb-4 flex items-center justify-center text-4xl group-hover:scale-105 transition">💻</div>
                        <div class="flex items-center gap-1 mb-1 text-amber-400 text-xs">★★★★★ <span class="text-gray-400 text-[10px] ml-1">(4.9)</span></div>
                        <h3 class="font-bold text-gray-900 text-sm line-clamp-2">HP EliteBook G6 Intel Core i5 8GB RAM 512GB SSD</h3>
                        <p class="text-indigo-600 font-black text-lg mt-2">100,000.00 ETB</p>
                    </div>
                    <form action="{{ route('cart.add', 1) }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-xl text-xs transition">
                            🛒 Add to Cart
                        </button>
                    </form>
                </div>

                <!-- Demo Product 2 -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between group hover:shadow-lg transition">
                    <div>
                        <div class="h-48 bg-gray-100 rounded-2xl mb-4 flex items-center justify-center text-4xl group-hover:scale-105 transition">📱</div>
                        <div class="flex items-center gap-1 mb-1 text-amber-400 text-xs">★★★★☆ <span class="text-gray-400 text-[10px] ml-1">(4.5)</span></div>
                        <h3 class="font-bold text-gray-900 text-sm line-clamp-2">Tecno Spark 20 Pro 256GB Storage 8GB RAM</h3>
                        <p class="text-indigo-600 font-black text-lg mt-2">25,000.00 ETB</p>
                    </div>
                    <form action="{{ route('cart.add', 2) }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-xl text-xs transition">
                            🛒 Add to Cart
                        </button>
                    </form>
                </div>
<div class="relative" x-data="{ open: false }">
    <button @click="open = !open" class="flex items-center gap-1 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold text-gray-750 transition">
        🌐 {{ strtoupper(app()->getLocale()) }}
    </button>
    
    <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-36 bg-white border border-gray-200 rounded-2xl shadow-lg py-2 z-50">
        <a href="{{ route('change.lang', 'am') }}" class="block px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600">🇪🇹 አማርኛ</a>
        <a href="{{ route('change.lang', 'om') }}" class="block px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600">🇪🇹 Afaan Oromoo</a>
        <a href="{{ route('change.lang', 'ti') }}" class="block px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600">🇪🇹 ትግርኛ</a>
        <a href="{{ route('change.lang', 'ar') }}" class="block px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600">🇸🇦 العربية</a>
        <a href="{{ route('change.lang', 'en') }}" class="block px-4 py-2 text-xs font-bold text-gray-700 hover:bg-indigo-50 hover:text-indigo-600">🇬🇧 English</a>
    </div>
</div>
                <!-- Demo Product 3 -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between group hover:shadow-lg transition">
                    <div>
                        <div class="h-48 bg-gray-100 rounded-2xl mb-4 flex items-center justify-center text-4xl group-hover:scale-105 transition">🎧</div>
                        <div class="flex items-center gap-1 mb-1 text-amber-400 text-xs">★★★★★ <span class="text-gray-400 text-[10px] ml-1">(5.0)</span></div>
                        <h3 class="font-bold text-gray-900 text-sm line-clamp-2">Wireless Bluetooth Noise Cancelling Headset</h3>
                        <p class="text-indigo-600 font-black text-lg mt-2">3,500.00 ETB</p>
                    </div>
                    <form action="{{ route('cart.add', 3) }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-xl text-xs transition">
                            🛒 Add to Cart
                        </button>
                    </form>
                </div>

            @endforelse
        </div>
    </div>

    <!-- 🦶 STEP 4: Professional E-Commerce Footer -->
    <footer class="bg-slate-900 text-gray-400 pt-12 pb-8 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-4 gap-8 mb-8 text-xs">
            <div>
                <span class="font-black text-lg text-white">🛒 HABESHACART</span>
                <p class="mt-3 text-gray-400 leading-relaxed">የኢትዮጵያ አስተማማኝ መልቲ-ቬንደር ኢ-ኮሜርስ ፕላትፎርም። ምርቶችን በቅናሽ ይግዙ ወይም የራስዎን ሱቅ ከፍተው ይሽጡ።</p>
            </div>
            <div>
    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Quick Links</h4>
    <ul class="space-y-2">
        <li><a href="{{ route('about') }}" class="hover:text-white transition">About Us</a></li>
        <li><a href="{{ route('vendor.register') }}" class="hover:text-white transition">Become a Vendor</a></li>
        <li><a href="{{ route('privacy') }}" class="hover:text-white transition">Privacy Policy</a></li>
        <li><a href="{{ route('terms') }}" class="hover:text-white transition">Terms & Conditions</a></li>
    </ul>
</div>
<div>
    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Customer Care</h4>
    <ul class="space-y-2">
        <li><a href="{{ route('contact') }}" class="hover:text-white transition">Help Center</a></li>
        <li><a href="{{ route('contact') }}" class="hover:text-white transition">Track Order</a></li>
        <li><a href="{{ route('contact') }}" class="hover:text-white transition">Returns & Refunds</a></li>
        <li><a href="{{ route('contact') }}" class="hover:text-white transition">Contact Us</a></li>
    </ul>
</div>
<div>
    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Payment Methods</h4>
    <p class="text-gray-400 mb-3">በቴሌብር፣ በሲቢኢ ብር እና ባንክ ትራንስፈር በደህና ይክፈሉ፡</p>
    <div class="flex gap-2">
        <span class="bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-lg text-white font-bold text-[10px]">CBE Birr</span>
        <span class="bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-lg text-white font-bold text-[10px]">Telebirr</span>
        <span class="bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-lg text-white font-bold text-[10px]">BOA</span>
    </div>
</div>
           
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-slate-800 pt-6 text-center text-[11px] text-gray-500">
            © {{ date('Y') }} HabeshaCart. All rights reserved. Developed with ❤️ for Ethiopia.
        </div>
    </footer>

</body>
</html>