<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Products</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans">

    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">🛠️ Admin - የነጋዴዎች ዕቃዎች ማስተዳደሪያ</h1>
            <a href="{{ route('admin.vendors.index') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">← ወደ ቬንደሮች ገጽ ተመለስ</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">የተለጠፉ ዕቃዎች ዝርዝር</h2>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">እቃው</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ቬንደር (ስታር)</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ዋጋ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ሁኔታ (Status)</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">እርምጃ (Action)</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($products as $product)
                        <tr>
                            <!-- 1. እቃው እና ፎቶው (መጠኑ እንዲስተካከል ተደርጓል) -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-4">
                                    <div style="width: 75px; height: 75px;" class="flex-shrink-0 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shadow-sm">
                                        @if($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                        @else
                                            <span class="text-xs text-gray-400 flex items-center justify-center h-full">No</span>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="text-base font-bold text-gray-900">{{ $product->name }}</div>
                                        <div class="text-xs text-indigo-600 font-medium">{{ $product->category?->name ?? 'Uncategorized' }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. ቬንደር -->
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                {{ $product->vendor?->store_name ?? 'Unknown Store' }}
                            </td>

                            <!-- 3. ዋጋ -->
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                {{ number_format($product->price, 2) }} ETB
                            </td>

                            <!-- 4. ሁኔታ (Status) - በአግባቡ እንዲሞላ ተደርጓል -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ $product->status == 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ ucfirst($product->status) }}
                                </span>
                            </td>

                            <!-- 5. እርምጃ (Action) -->
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                @if($product->status !== 'approved')
                                    <form action="{{ route('admin.products.approve', $product->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded text-xs font-bold shadow">
                                            አጽድቅ ✅
                                        </button>
                                    </form>
                                @else
                                    <span class="text-green-600 font-semibold text-xs">ተፈቅዷል</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-6 text-center text-gray-500">ምንም የተለጠፈ ዕቃ የለም።</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>