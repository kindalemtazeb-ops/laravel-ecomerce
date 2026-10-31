<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    // አዲስ እቃ የሚጨምርበትን ፎርም ማሳያ (Vendor)
    public function create()
    {
        return view('v-dashboard.create-product');
    }

    // አዲስ እቃ ከፎቶ ጋር ተቀብሎ ዳታቤዝ ውስጥ ማስቀመጫ
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // የገባውን ዩዘር ቪንዶር መፈለግ
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->back()->with('error', 'እባክዎ መጀመሪያ ሱቅዎን ይመዝገቡ።');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'vendor_id' => $vendor->id, // 👈 የነጋዴው ID በትክክል እንዲያዝ
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $imagePath,
        ]);

        return redirect('/vendor/dashboard')->with('success', 'እቃው በሰላም ተጭኗል!');
    }
}