<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;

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
            \Illuminate\Support\Facades\Storage::disk('public')->delete($product->image);
        }
        
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'ዕቃው በተሳካ ሁኔታ ተሰርዟል!');
    }
}