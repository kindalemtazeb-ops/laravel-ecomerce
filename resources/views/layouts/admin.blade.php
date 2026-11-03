<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Admin Dashboard') }} - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js ለቋንቋ ድሮፕዳውን (Language Dropdown Toggle) ያስፈልጋል -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 font-sans antialiased">

    <div class="flex h-screen overflow-hidden">
        
        <!-- 🟣 Sidebar (የግራ ንዑስ ማውጫ) -->
        <aside class="w-64 bg-indigo-600 text-white flex flex-col shadow-lg hidden md:flex">
            <!-- Logo / Brand -->
            <div class="h-16 flex items-center px-6 text-xl font-black bg-indigo-700 tracking-wider">
                🛒 HABESHACART
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-6 space-y-2 text-sm font-semibold">
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    📊 {{ __('Dashboard') }}
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    📦 {{ __('Products') }}
                </a>
                <!-- 📦 የ Orders ሊንክ -->
                <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    📦 {{ __('Orders') }}
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    👥 {{ __('Users') }}
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    ⭐ {{ __('Customers') }}
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-700/40 text-indigo-100 transition">
                    📈 {{ __('Reports') }}
                </a>
            </nav>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col overflow-y-auto">
            
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-gray-200 flex justify-between items-center px-6 sticky top-0 z-30 shadow-sm">
                <button class="text-gray-600 focus:outline-none md:hidden">
                    ☰
                </button>

                <!-- 🌐 እዚህ ጋር የቋንቋ መቀየሪያውን (Language Switcher) አቀናጅተነዋል -->
                <div class="ml-auto flex items-center gap-4">
                    
                    <!-- 🌐 ቋንቋ መቀየሪያ (Language Switcher) -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button" class="flex items-center gap-2 bg-gray-100 hover:bg-gray-200 px-3.5 py-2 rounded-xl text-xs font-bold text-gray-700 transition border border-gray-200 shadow-sm">
                            <span class="text-base">🌐</span>
                            <span class="hidden sm:inline">Language:</span>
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

                    <!-- Admin Profile Info -->
                    <div class="text-sm font-bold text-gray-700 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-black">A</span>
                        Admin
                    </div>

                </div>
            </header>

            <!-- Page Content -->
            <main class="p-6">
                @yield('content')
            </main>

        </div>
    </div>

</body>
</html>