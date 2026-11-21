<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $baseQuery = Product::query()
            ->with(['category:id,name,slug', 'vendor:id,shop_name'])
            ->where('status', 'approved')
            ->where('stock', '>', 0)
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category'), function (Builder $query) use ($request): void {
                $query->whereHas('category', function (Builder $query) use ($request): void {
                    $query->where('slug', $request->string('category')->toString());
                });
            });

        $sponsoredProducts = (clone $baseQuery)
            ->where('is_ad', true)
            ->latest()
            ->take(6)
            ->get();

        $products = (clone $baseQuery)
            ->orderByDesc('is_ad')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'slug']);

        return view('welcome', compact('products', 'sponsoredProducts', 'categories'));
    }
}