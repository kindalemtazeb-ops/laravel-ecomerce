<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>እንኳን ወደ F-Commerce በደህና መጡ</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">

    <div class="bg-white p-8 rounded-lg shadow-xl text-center max-w-md w-full">
        <h1 class="text-2xl font-bold text-gray-800 mb-2">🛒 እንኳን ወደ F-Commerce በደህና መጡ!</h1>
        <p class="text-gray-600 mb-6">እባክዎ ሲስተሙን እንዴት መጠቀም እንደሚፈልጉ ይምረጡ፡</p>

        <div class="space-y-4">
            <!-- 1. የገዢ (Customer) አማራጭ ቁልፍ -->
            <a href="{{ route('products.index') }}" class="block w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                🛒 እቃዎችን መግዛት እፈልጋለሁ (Customer)
            </a>

            <!-- 2. የነጋዴ (Vendor) አማራጭ ቁልፍ -->
            <a href="{{ route('vendor.register') }}" class="block w-full bg-green-600 text-white py-3 rounded-lg font-semibold hover:bg-green-700 transition">
                🏪 እቃ መሸጥ እና መደብር መክፈት እፈልጋለሁ (Vendor)
            </a>
        </div>
    </div>

</body>
</html>