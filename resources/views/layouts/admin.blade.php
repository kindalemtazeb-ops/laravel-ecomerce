<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Admin Dashboard') }} - HABESHACART</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('habeshacart_theme');
                var isDark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">
    <div class="flex min-h-screen">
        
        <!-- 🟣 Sidebar (የግራ ንዑስ ማውጫ) -->
        <aside class="hidden w-64 shrink-0 flex-col bg-slate-950 text-white shadow-lg md:flex">
            <!-- Logo / Brand -->
            <div class="flex h-16 items-center bg-slate-900 px-6 text-lg font-black tracking-tight">
                HABESHA<span class="text-amber-400">CART</span>
            </div>

            <!-- Navigation Links -->
            <nav class="grid flex-1 content-start gap-2 px-4 py-6 text-sm font-semibold">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-200 transition hover:bg-slate-800">
                    {{ __('Dashboard') }}
                </a>
                <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-200 transition hover:bg-slate-800">
                    {{ __('Products') }}
                </a>
                <!-- 📦 የ Orders ሊንክ -->
                <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-200 transition hover:bg-slate-800">
                    {{ __('Orders') }}
                </a>
                
                <!-- 🛡️ ትክክለኛው የ Vendors ሊንክ -->
                <a href="{{ route('admin.vendors.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-200 transition hover:bg-slate-800">
                    {{ __('Vendors') }}
                </a>
            </nav>

            <!-- Sidebar Logout -->
            <div class="border-t border-slate-800 p-4">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600/90 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-600">
                        {{ __('Log Out') }}
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex min-w-0 flex-1 flex-col">
            
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
                <button class="text-gray-600 focus:outline-none md:hidden">
                    ☰
                </button>

                <!-- 🌐 እዚህ ጋር የቋንቋ መቀየሪያውን (Language Switcher) አቀናጅተነዋል -->
                <div class="ml-auto flex items-center gap-3 sm:gap-4">
                    
                    @include('layouts.language-switcher')

                    <!-- Admin Profile Info -->
                    <div class="flex items-center gap-2 text-sm font-bold text-slate-700">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100 font-black text-amber-900">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                        <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                    </div>

                    <!-- Topbar Log Out Button -->
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-extrabold text-rose-700 transition hover:bg-rose-600 hover:text-white">
                            {{ __('Log Out') }}
                        </button>
                    </form>

                </div>
            </header>

            <!-- Page Content -->
            <main class="w-full flex-1 p-4 sm:p-6">
                @yield('content')
            </main>

        </div>
    </div>

</body>
</html>