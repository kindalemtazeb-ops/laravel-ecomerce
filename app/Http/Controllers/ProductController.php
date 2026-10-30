<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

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
}