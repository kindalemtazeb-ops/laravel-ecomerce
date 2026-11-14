<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        abort_unless($product->status === 'approved' && $product->stock > 0, 404);

        $product->load(['category:id,name,slug', 'vendor:id,shop_name']);

        return view('products.show', compact('product'));
    }

    // 🌐 የአድሚን የምርቶች ዝርዝር
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::all();
        $users = User::all();

        return view('admin.products.index', compact('products', 'vendors', 'users'));
    }

    public function vendorIndex(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.payment')->with('error', 'Please submit your vendor payment details.');
        }

        // የዚህን ቬንደር ሁሉም ምርቶች በሙሉ ያመጣል
        $products = Product::where('vendor_id', $vendor->id)->latest()->get();

        return view('v-dashboard.index', compact('products', 'vendor'));
    }

    // ➕ አዲስ ዕቃ መጫኛ ፎርም ማሳያ
    public function create()
    {
        $user = Auth::user();

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'አድሚኑ አካውንትዎን እስኪያጸድቅ ድረስ ምርት መጫን አይችሉም።');
        }

        $categories = Category::all();

        return view('vendor.products.create', compact('categories'));
    }

    // 💾 አዲስ ዕቃ ዳታቤዝ ውስጥ ማስቀመጫ
    public function store(Request $request)
    {
        $user = Auth::user();

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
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
            'vendor_id' => $vendor->id,
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name).'-'.uniqid(),
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $imagePath,
            'status' => 'pending', // አድሚን እስኪያጸድቀው በ pending መልክ ይቀመጣል
        ]);

        return redirect()->route('vendor.products')->with('success', 'ዕቃዎ ተጠይቆ ወደ አድሚን ፈቃድ ተልኳል! ✅');
    }

    // ✏️ 1. አድሚን የምርት ማስተካከያ (Edit) ፎርም
    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::all();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    // 🔄 2. አድሚን የምርት መረጃ ማስተካከያ (Update)
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $product->image,
        ]);

        return redirect()->route('admin.products.index')->with('success', 'ምርቱ በተሳካ ሁኔታ ተስተካክሏል!');
    }

    // ==========================================
    // 🏪 የነጋዴ (Vendor) የራሱ እቃዎች Edit እና Update ፈንክሽኖች
    // ==========================================

    // ቬንደሩ የራሱን እቃ ለማስተካከል የሚያስችለው Edit ፎርም
    public function vendorEdit($id)
    {
        $user = Auth::user();

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        // ቬንደሩ የራሱን እቃ ብቻ ማስተካከል እንዲችል ማረጋገጥ
        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();
        $categories = Category::all();

        return view('v-dashboard.edit', compact('product', 'categories'));
    }

    // ቬንደሩ የራሱን እቃ Update የሚያደርግበት
    public function vendorUpdate(Request $request, $id)
    {
        $user = Auth::user();

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $product->image,
            'status' => 'pending', // እቃው ከተስተካከለ እንደገና በአድሚን እንዲጸድቅ status ወደ pending ይቀየራል
        ]);

        return redirect()->route('vendor.products')->with('success', 'ምርቱ ተስተካክሎ ለዕድሳት ወደ አድሚን ተልኳል!');
    }

    // 🗑️ 3. ምርቱን ከዳታቤዝ ለማጥፋት (Destroy / Delete)
    public function vendorDestroy($id)
    {
        $user = Auth::user();

        // 🔒 የደህንነት ማረጋገጫ (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        // አድሚን ከሆነ ማንኛውንም እቃ ማጥፋት ይችላል፣ ቬንደር ከሆነ ግን የራሱን ብቻ ነው
        if ($user->isAdmin()) {
            $product = Product::findOrFail($id);
        } else {
            $vendor = Vendor::where('user_id', $user->id)->first();

            if (! $vendor) {
                return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
            }

            // ቬንደሩ የራሱን እቃ ብቻ ማጥፋት እንዲችል በ vendor_id ማረጋገጥ
            $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        // እንደ ሮሉ ሁኔታ ወዴት መመለስ እንዳለበት ማስተካከል
        if ($user->isAdmin()) {
            return redirect()->route('admin.products.index')->with('success', 'ምርቱ በአድሚን በተሳካ ሁኔታ ጠፍቷል! 🗑️');
        }

        return redirect()->route('vendor.products')->with('success', 'ምርቱ በተሳካ ሁኔታ ጠፍቷል! 🗑️');
    }

    // 🗑️ የአድሚን ምርት ማጥፊያ (Destroy) ፈንክሽን
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'ምርቱ በአድሚኑ በተሳካ ሁኔታ ጠፍቷል! 🗑️');
    }

    // ✅ የአድሚን የምርት ማጽደቂያ (Approve) ፈንክሽን
    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->status = 'approved';
        $product->save();

        return redirect()->back()->with('success', 'ምርቱ በተሳካ ሁኔታ ጸድቋል! ✅');
    }
}
