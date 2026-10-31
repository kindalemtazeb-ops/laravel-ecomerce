<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // የሁሉም ነጋዴዎች ዕቃዎች ዝርዝር ማሳያ (አድሚን የሚገመግምበት)
    public function index()
    {
        $products = Product::with(['vendor', 'category'])->latest()->get();
        return view('admin.products.index', compact('products'));
    }

    // ዕቃውን ማጽደቂያ (Approve) ሜቶድ
  public function approve($id)
{
    $product = Product::findOrFail($id);
    $product->status = 'approved';
    $product->save();

    return redirect()->back()->with('success', 'ዕቃው በተሳካ ሁኔታ ጸድቋል!');
}}