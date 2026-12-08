<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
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
            ->select(['id', 'category_id', 'vendor_id', 'name', 'slug', 'price', 'stock', 'is_ad', 'image', 'created_at'])
            ->with('vendor:id,shop_name')
            ->where('status', 'approved')
            ->where('stock', '>', 0)
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('subcategory'), function (Builder $query) use ($request): void {
                $subcategorySlug = $request->string('subcategory')->toString();
                $departmentSlug = $request->string('category')->toString();

                $query->whereHas('category', function (Builder $query) use ($subcategorySlug, $departmentSlug): void {
                    $query->where('slug', $subcategorySlug)
                        ->when($departmentSlug !== '', function (Builder $query) use ($departmentSlug): void {
                            $query->whereHas('parent', function (Builder $query) use ($departmentSlug): void {
                                $query->where('slug', $departmentSlug);
                            });
                        });
                });
            })
            ->when($request->filled('category') && ! $request->filled('subcategory'), function (Builder $query) use ($request): void {
                $departmentSlug = $request->string('category')->toString();

                $query->whereHas('category', function (Builder $query) use ($departmentSlug): void {
                    $query->where('slug', $departmentSlug)
                        ->orWhereHas('parent', function (Builder $query) use ($departmentSlug): void {
                            $query->where('slug', $departmentSlug);
                        });
                });
            });

        if ($request->routeIs('products.index')) {
            $filters = $request->validate([
                'category' => ['nullable', 'string', 'exists:categories,slug'],
                'subcategory' => ['nullable', 'string', 'exists:categories,slug'],
                'min_price' => ['nullable', 'numeric', 'min:0'],
                'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
                'vendor' => ['nullable', 'integer', 'exists:vendors,id'],
                'sort' => ['nullable', 'in:featured,newest,price_asc,price_desc,name_asc'],
                'search' => ['nullable', 'string', 'max:255'],
            ]);

            $shopQuery = (clone $baseQuery)
                ->addSelect('description')
                ->when(isset($filters['min_price']), function (Builder $query) use ($filters): void {
                    $query->where('price', '>=', $filters['min_price']);
                })
                ->when(isset($filters['max_price']), function (Builder $query) use ($filters): void {
                    $query->where('price', '<=', $filters['max_price']);
                })
                ->when(isset($filters['vendor']), function (Builder $query) use ($filters): void {
                    $query->where('vendor_id', $filters['vendor']);
                });

            $sort = $filters['sort'] ?? 'featured';

            if ($sort === 'price_asc') {
                $shopQuery->orderBy('price')->latest();
            } elseif ($sort === 'price_desc') {
                $shopQuery->orderByDesc('price')->latest();
            } elseif ($sort === 'name_asc') {
                $shopQuery->orderBy('name');
            } elseif ($sort === 'newest') {
                $shopQuery->latest();
            } else {
                $shopQuery->orderByDesc('is_ad')->latest();
            }

            $products = $shopQuery->paginate(12)->withQueryString();
            $categories = Category::storefrontTree()
                ->whereNull('parent_id')
                ->values();
            $vendors = Vendor::query()
                ->whereHas('products', static function (Builder $query): void {
                    $query->where('status', 'approved')->where('stock', '>', 0);
                })
                ->orderBy('shop_name')
                ->get(['id', 'shop_name']);

            return view('products.index', compact('products', 'categories', 'vendors'));
        }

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

        $categories = Category::storefrontTree();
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
