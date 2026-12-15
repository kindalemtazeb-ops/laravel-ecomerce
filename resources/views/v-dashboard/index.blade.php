<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Vendor Dashboard') }} | HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <x-back-button :fallback="route('home')" />
            @include('layouts.language-switcher')
        </div>
        @include('vendor.partials.onboarding-progress', [
            'currentStep' => 4,
            'isApproved' => $vendor->status === 'approved',
        ])

        @if (session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <!-- ሄደር ክፍል -->
        <div class="mb-6 flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-6">
            <div class="flex items-center gap-4">
                @if ($vendor->profile_photo)
                    <img src="{{ asset('storage/' . $vendor->profile_photo) }}"
                         alt="{{ $vendor->shop_name }}"
                         class="h-14 w-14 rounded-full border-2 border-amber-400 object-cover shadow-sm">
                @else
                    <div class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-amber-300 bg-amber-100 text-lg font-black text-amber-900">
                        {{ str($vendor->shop_name ?? auth()->user()->name ?? 'V')->substr(0, 1)->upper() }}
                    </div>
                @endif

                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('HabeshaCart Seller Center') }}</p>
                    <h1 class="mt-1 text-2xl font-black text-slate-950">{{ __('Vendor Dashboard') }}</h1>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Welcome back,') }} <strong>{{ $vendor->shop_name }}</strong></p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                @if ($vendor->status === 'approved')
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-800">{{ __('Approved') }}</span>
                    <a href="{{ route('vendor.orders.index') }}" class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-indigo-800">
                        {{ __('Manage orders') }}
                    </a>
                @else
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-900">{{ __('Pending approval') }}</span>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm transition">
                        {{ __('Log Out') }}
                    </button>
                </form>
            </div>
        </div>

        <!-- 🖼️ የነጋዴ ፕሮፋይል ፎቶ ማስገቢያ እና መቀየሪያ ክፍል -->
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-4">
                    @if ($vendor->profile_photo)
                        <img src="{{ asset('storage/' . $vendor->profile_photo) }}"
                             alt="{{ $vendor->shop_name }}"
                             class="h-16 w-16 rounded-full border-2 border-indigo-200 object-cover shadow-sm">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full border-2 border-indigo-200 bg-indigo-50 text-xl font-black text-indigo-700">
                            {{ str($vendor->shop_name ?? auth()->user()->name ?? 'V')->substr(0, 1)->upper() }}
                        </div>
                    @endif

                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">የነጋዴ ፕሮፋይል ፎቶ (Vendor Profile Photo)</h2>
                        <p class="text-xs text-slate-500">አዲስ ፎቶ ይምረጡ ወይም ያለውን ፎቶ ይቀይሩ (JPG, PNG, WEBP — እስከ 2MB)</p>
                    </div>
                </div>

                <form action="{{ route('vendor.profile-photo.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    @csrf
                    <input type="file"
                           name="profile_photo"
                           accept="image/jpeg,image/png,image/webp"
                           required
                           class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-bold file:text-slate-800 hover:file:bg-slate-200 sm:w-auto">

                    <button type="submit"
                            class="rounded-xl bg-indigo-700 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-indigo-800">
                        {{ $vendor->profile_photo ? 'ፎቶ ቀይር (Change Photo)' : 'ፎቶ አስገባ (Upload Photo)' }}
                    </button>
                </form>
            </div>

            @error('profile_photo')
                <p class="mt-2 text-xs font-bold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- 🚀 የፈቃድ እና የስታተስ ማሳወቂያ ክፍል (Approval Alert Box) -->
        @if($vendor->status == 'approved')
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <span class="font-bold text-lg">እንኳን ደስ አለዎት! 🎉</span>
                    <p class="text-sm mt-1">አካውንትዎ በአድሚን ጸድቋል። አሁን ምርቶችን መለጠፍ እና መሸጥ ይችላሉ።</p>
                </div>
                <a href="{{ route('vendor.products.create') }}" class="bg-green-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-green-700 shadow transition">
                    + አዲስ እቃ ይጫኑ (Add Product)
                </a>
            </div>
        @else
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-lg shadow-md">
                <span class="font-bold text-lg">⏳ የአድሚን ማጽደቅ በመጠባበቅ ላይ (Pending Approval):</span>
                @if($vendor->transaction_id)
                    <p class="text-sm mt-1">የክፍያ መረጃዎ ደርሰናል። እባክዎ አድሚኑ እስኪያጸድቅዎ ድረስ ይጠብቁ። እስከዚያ ድረስ ምርት መጫን አይችሉም።</p>
                @else
                    <p class="text-sm mt-1">እባክዎ የክፍያ መረጃዎን ያስገቡ። ከዚያ በኋላ አድሚኑ እስኪያጸድቅዎ ድረስ በዚህ ዳሽቦርድ ላይ ይቆዩ።</p>
                    <a href="{{ route('vendor.payment') }}" class="inline-block mt-3 bg-yellow-600 text-white px-4 py-2 rounded-lg">የክፍያ መረጃ ያስገቡ</a>
                @endif
            </div>
        @endif

        <!-- ስታቲስቲክስ ካርዶች -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-indigo-500 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የሱቅዎ ስም</h3>
                <p class="text-xl font-bold text-gray-800 mt-2">{{ $vendor->shop_name }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-amber-400 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የክፍያ ትራንዛክሽን (Transaction ID)</h3>
                <p class="text-xl font-bold text-gray-800 mt-2 font-mono">{{ $vendor->transaction_id }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-6 shadow-sm">
                <h3 class="text-gray-500 text-sm font-medium">የተለጠፉ እቃዎች</h3>
                <p class="text-xl font-bold text-green-600 mt-2">{{ $products->total() }} እቃዎች</p>
            </div>
        </div>

        <!-- ዋና መቆጣጠሪያ ክፍል (የዕቃዎች ዝርዝር ማሳያ) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <h2 class="text-lg font-bold text-gray-800">📦 እቃዎችን ማስተዳደሪያ</h2>
                @if($vendor->status == 'approved')
                    <a href="{{ route('vendor.products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm transition">
                        + አዲስ እቃ ይጫኑ (Add Product)
                    </a>
                @endif
            </div>
            <p class="mb-4 text-sm text-slate-500">እዚህ ጋር አዳዲስ እቃዎችዎን ማስተዳደር እና የሸጡዋቸውን እቃዎች መከታተል ይችላሉ።</p>

            <!-- የዕቃዎች table ወይም ዝርዝር -->
            @if($products->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ምርት (Product)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ዋጋ (Price)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ስታተስ (Status)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">እርምጃዎች (Actions)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($products as $product)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-900">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $product->imageUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover">
                                            <span>{{ $product->name }}</span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ $product->category?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ number_format($product->price, 2) }} ETB
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ $product->stock }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            {{ $product->status == 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($product->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                        @if($vendor->status === 'approved')
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('vendor.products.edit', $product->id) }}" class="rounded-md bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-600 transition hover:bg-blue-100">
                                                    አስተካክል (Edit)
                                                </a>
                                                <form action="{{ route('vendor.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Delete this product?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-md bg-red-50 px-3 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                        አጥፋ (Delete)
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-yellow-700">ከአድሚን ማጽደቅ በኋላ ይገኛል</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $products->links() }}
                </div>
            @else
                <p class="text-gray-500 text-sm bg-gray-50 p-4 rounded-lg text-center">እስካሁን የለጠፉት ምርት የለም።</p>
            @endif
        </div>
    </div>

</body>
</html>