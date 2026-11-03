<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::all();
        $users = User::all();
        $orders = Order::with(['user', 'items.product'])->latest()->get();

        return view('admin.products.index', compact('products', 'vendors', 'users', 'orders'));
    }

  public function create()
    {
        $vendors = Vendor::all();
        
        // ካቴጎሪዎችን እንደ ઑብጀክት (id እና name ባላቸው) መልክ እናዘጋጃለን
        $categories = collect([
            (object)['id' => 'Electronics', 'name' => 'Electronics'],
            (object)['id' => 'Electronics & Laptops', 'name' => 'Electronics & Laptops'],
            (object)['id' => 'Mobile & Accessories', 'name' => 'Mobile & Accessories'],
            (object)['id' => 'Clothing & Fashion', 'name' => 'Clothing & Fashion'],
            (object)['id' => 'Shoes & Bags', 'name' => 'Shoes & Bags'],
            (object)['id' => 'Home & Kitchen', 'name' => 'Home & Kitchen'],
        ]);

        return view('admin.products.create', compact('vendors', 'categories'));
    }
    /**
     * አዲሱን ምርት ወደ ዳታቤዝ ለመመዝገብ
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'category' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'name' => $request->name,
            'price' => $request->price,
            'category' => $request->category ?? 'Electronics',
            'vendor_id' => $request->vendor_id ?? null,
            'image' => $imagePath,
            'status' => 'approved',
        ]);

        return redirect()->route('admin.products.index')->with('success', 'ዕቃው በተሳካ ሁኔታ ተፈጥሯል!');
    }

    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->status = 'approved';
        $product->save();

        return redirect()->back()->with('success', 'ዕቃው በተሳካ ሁኔታ ጸድቋል!');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'ዕቃው በተሳካ ሁኔታ ተሰርዟል!');
    }
}