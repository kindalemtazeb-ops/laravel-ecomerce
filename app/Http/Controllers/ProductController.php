<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::all();
        $products = Product::with('vendor')->latest()->get();
        
        return view('products.index', compact('products', 'categories'));
    }

    public function vendorIndex()
    {
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'Please register your shop first.');
        }
        $products = Product::where('vendor_id', $vendor->id)->latest()->get();

        return view('v-dashboard.index', compact('products', 'vendor'));
    }

    public function create()
    {
        $user = Auth::user();
        
        // ቬንዶሩን በ user_id መፈለግ
        $vendor = Vendor::where('user_id', $user->id)->first();

        // ቬንዶሩ ካልተመዘገበ ወደ ምዝገባ ገጽ መምራት
        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        // ቬንዶሩ አድሚን አፕሩቭ አድርጎታል ወይ? (ካልጸደቀ ወደ ክፍያ/መጠበቂያ ገጽ መመለስ)
        if ($vendor->status !== 'approved' && $user->status !== 'approved') {
            return redirect()->route('vendor.payment')
                ->with('error', 'የክፍያ ማረጋገጫዎ ደርሷል! አድሚኑ አካውንትዎን እስኪያጸድቅ (Approve እስኪያደርግ) ድረስ በትዕግስት ይጠብቁ።');
        }

        $categories = Category::all();
        return view('vendor.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        // የዚህን ዩዘር ቬንደር በግልጽ መፈለግ
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        // በፖስት ሰዓትም ድጋሚ የአድሚን ፈቃድ መኖሩን ማረጋገጥ (Security)
        if ($vendor->status !== 'approved' && $user->status !== 'approved') {
            return redirect()->route('vendor.payment')
                ->with('error', 'አድሚኑ አካውንትዎን ስላላጸደቀው ምርት መለጠፍ አይችሉም።');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'vendor_id' => $vendor->id, // 👈 የቬንደሩ ትክክለኛ ID
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name) . '-' . uniqid(),
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $imagePath,
            'status' => 'pending',
        ]);

        return redirect()->route('vendor.products')->with('success', 'ዕቃዎ ተጠይቆ ወደ አድሚን ፈቃድ ተልኳል!');
    }
}