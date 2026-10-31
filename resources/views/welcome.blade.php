<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WELCOME TO HABESHACART - MULTI-VENDOR E-COMMERCE</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-tr from-indigo-900 via-purple-900 to-blue-900 h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Background Decorative Glowing Circles (Modern UI effect) -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse"></div>

    <!-- Main Card -->
    <div class="relative bg-white/95 backdrop-blur-xl p-8 md:p-10 rounded-3xl shadow-2xl text-center max-w-lg w-full border border-white/20 transform transition duration-500 hover:scale-[1.01]">
        
        <!-- Icon / Logo Badge -->
        <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-indigo-500 to-blue-600 text-white rounded-2xl text-3xl mb-6 shadow-lg shadow-indigo-500/30">
            🛒
        </div>

        <!-- Heading -->
        <h1 class="text-3xl font-extrabold text-gray-900 mb-3 tracking-tight">
            WELCOME TO <span class="bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">HABESHACART</span>!
        </h1>
        <p class="text-gray-600 text-sm md:text-base mb-8 font-medium">
            PLEASE CHOOSE YOUR ROLE BELOW TO CONTINUE EXPLORING OUR PLATFORM:
        </p>

        <!-- Role Selection Buttons -->
        <div class="space-y-4">
            
            <!-- Customer Button -->
            <a href="{{ route('products.index') }}" 
               class="group relative flex items-center justify-center gap-3 w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white py-4 px-6 rounded-2xl font-bold shadow-lg shadow-blue-500/25 transition-all duration-300 transform hover:-translate-y-0.5 tracking-wide">
                <span class="text-xl">🛍️</span>
                <span class="text-sm md:text-base">I WANT TO BUY ITEMS (CUSTOMER)</span>
                <svg class="w-5 h-5 ml-auto transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>

            <!-- Vendor Button -->
            <a href="{{ route('vendor.register') }}" 
               class="group relative flex items-center justify-center gap-3 w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white py-4 px-6 rounded-2xl font-bold shadow-lg shadow-emerald-500/25 transition-all duration-300 transform hover:-translate-y-0.5 tracking-wide">
                <span class="text-xl">🏪</span>
                <span class="text-sm md:text-base">I WANT TO SELL & OPEN A STORE (VENDOR)</span>
                <svg class="w-5 h-5 ml-auto transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>

        </div>

        <!-- Footer Note -->
        <div class="mt-8 pt-6 border-t border-gray-100 text-xs text-gray-400 tracking-widest font-semibold">
            HABESHACART &bull; MULTI-VENDOR E-COMMERCE PLATFORM
        </div>

    </div>

</body>
</html>