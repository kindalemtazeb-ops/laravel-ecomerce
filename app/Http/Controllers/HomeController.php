<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
            ->get()
            ->values();

        $products = (clone $baseQuery)
            ->orderByDesc('is_ad')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $spotlightProducts = $products->getCollection()->values();
        $productsByName = $spotlightProducts->groupBy(
            static fn (Product $product): string => Str::lower(trim($product->name)),
        );
        $orderedSpotlightProducts = collect();

        while ($productsByName->isNotEmpty()) {
            $remainingProductGroups = collect();

            foreach ($productsByName as $productGroup) {
                $orderedSpotlightProducts->push($productGroup->shift());

                if ($productGroup->isNotEmpty()) {
                    $remainingProductGroups->push($productGroup);
                }
            }

            $productsByName = $remainingProductGroups;
        }

        $spotlightProducts = $orderedSpotlightProducts->values();
        $showcaseProductGroups = $spotlightProducts->chunk(4)->values();
        $showcaseCategories = Category::query()
            ->with(['products' => static function (HasMany $query): void {
                $query->select(['id', 'category_id', 'name', 'slug', 'image'])
                    ->where('status', 'approved')
                    ->where('stock', '>', 0)
                    ->whereNotNull('image')
                    ->where('image', '!=', '')
                    ->latest()
                    ->limit(2);
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->filter(static fn (Category $category): bool => $category->products->isNotEmpty())
            ->values();

        $showcaseCards = [
            [
                'title' => __('Shop by category'),
                'categories' => $showcaseCategories,
            ],
            [
                'title' => __('Everyday Essentials'),
                'products' => $showcaseProductGroups->get(1, collect()),
            ],
            [
                'title' => __('Popular products'),
                'products' => $showcaseProductGroups->get(0, collect()),
            ],
            [
                'title' => __('Picked for you'),
                'products' => $showcaseProductGroups->get(2, collect()),
            ],
        ];
        $showcaseCards = array_values(array_filter(
            $showcaseCards,
            static fn (array $showcaseCard): bool => ! isset($showcaseCard['products'])
                || $showcaseCard['products']->isNotEmpty(),
        ));

        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $manualPaymentMethods = array_filter(
            config('payments.manual_methods', []),
            static fn (array $method): bool => $method['enabled'],
        );

        return view('welcome', compact(
            'products',
            'sponsoredProducts',
            'categories',
            'manualPaymentMethods',
            'spotlightProducts',
            'showcaseCards',
        ));
    }
}
