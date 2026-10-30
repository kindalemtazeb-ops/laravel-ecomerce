<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str; // 👈 ፕሪፊክሱ ወይም Str ክላስ እዚህ አናት ላይ መቀመጥ አለበት!

class ProductController extends Controller
{
    // ሁሉንም ምርቶች እና ካቴጎሪዎች የሚያሳይ ዋና ገፅ
    public function index(Request $request)
    {
        $categories = Category::all();
        
        // በ Category Filter ማድረግ ከፈለጉ
        $query = Product::with('category');

        if ($request->has('category') && $request->category != '') {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        $products = $query->latest()->get();

        return view('products.index', compact('products', 'categories'));
    }

    // የአንዱን ምርት ዝርዝር (Single Product Details) የሚያሳይ
    public function show($slug)
    {
        $product = Product::with('category')->where('slug', $slug)->firstOrFail();
        return view('products.show', compact('product'));
    }

    // አዲስ ምርት የሚጨምርበትን ፎርም ማሳያ (Admin)
    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    // አዲስ ምርት ከፎቶ ጋር ተቀብሎ ዳታቤዝ ውስጥ ማስቀመጫ
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'category_id' => 'required',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name), // 👈 ከስሙ አውቶማቲክ slug ይፈጥራል
            'description' => $request->description,
            'price' => $request->price,
            'category_id' => $request->category_id,
            'image' => $imagePath,
        ]);

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }
}