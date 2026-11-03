<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // 🌐 የአድሚን የምርቶች ዝርዝር
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::all(); 
        $users = \App\Models\User::all(); 

        return view('admin.products.index', compact('products', 'vendors', 'users'));
    }

public function vendorIndex()
{
    $user = Auth::user();
    $vendor = Vendor::where('user_id', $user->id)->first();

    if (!$vendor) {
        return redirect()->route('vendor.register')->with('error', 'Please register your shop first.');
    }

    // የዚህን ቬንደር ሁሉም ምርቶች በሙሉ ያመጣል
    $products = Product::where('vendor_id', $vendor->id)->latest()->get();

    return view('v-dashboard.index', compact('products', 'vendor'));
}
    // ➕ አዲስ ዕቃ መጫኛ ፎርም ማሳያ
    public function create()
    {
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        if ($vendor->status !== 'approved' && $user->status !== 'approved') {
            return redirect()->route('vendor.payment')
                ->with('error', 'የክፍያ ማረጋገጫዎ ደርሷል! አድሚኑ አካውንትዎን እስኪያጸድቅ (Approve እስኪያደርግ) ድረስ በትዕግስት ይጠብቁ።');
        }

        $categories = Category::all();
        return view('vendor.products.create', compact('categories'));
    }

    // 💾 አዲስ ዕቃ ዳታቤዝ ውስጥ ማስቀመጫ
    public function store(Request $request)
    {
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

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
            'vendor_id' => $vendor->id,
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name) . '-' . uniqid(),
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $imagePath,
            'status' => 'pending', // አድሚን እስኪያጸድቀው በ pending መልክ ይቀመጣል
        ]);

        // 💡 እዚህ ጋር ተስተካክሏል: ቬንደሩ እቃ ሲለጥፍ ወደ ራሱ የቬንደር ፕሮዳክቶች ገጽ ይመለሳል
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
    // ቬንደሩ የራሱን እቃ ብቻ ከዳታቤዝ ለማጥፋት
public function vendorDestroy($id)
{
    $user = Auth::user();
    $vendor = Vendor::where('user_id', $user->id)->first();
    
    // ቬንደሩ የራሱን እቃ ብቻ ማጥፋት እንዲችል በ vendor_id ማረጋገጥ
    $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();
    
    if ($product->image) {
        Storage::disk('public')->delete($product->image);
    }

    $product->delete();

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