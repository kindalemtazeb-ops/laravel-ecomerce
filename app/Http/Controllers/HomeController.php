<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class HomeController extends Controller
{
    public function index(Request $request): View|InertiaResponse
    {
        $baseQuery = Product::query()
            ->select(['id', 'category_id', 'vendor_id', 'name', 'slug', 'price', 'stock', 'is_ad', 'image', 'created_at'])
            ->with([
                'vendor:id,shop_name',
                'category:id,parent_id,name,slug',
                'category.parent:id,name,slug',
            ])
            ->where('status', 'approved')
            ->where('stock', '>', 0)
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $normalizedSlug = Str::slug($search);

                $query->where(function (Builder $query) use ($search, $normalizedSlug): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', function (Builder $categoryQuery) use ($search, $normalizedSlug): void {
                            $categoryQuery->where('name', 'like', "%{$search}%")
                                ->when($normalizedSlug !== '', function (Builder $slugQuery) use ($normalizedSlug): void {
                                    $slugQuery->orWhere('slug', 'like', "%{$normalizedSlug}%");
                                });
                        });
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
                $categorySlug = $request->string('category')->toString();
                $matchedCategory = Category::query()->where('slug', $categorySlug)->first(['id', 'parent_id']);

                if ($matchedCategory && $matchedCategory->parent_id === null) {
                    $query->whereHas('category', function (Builder $query) use ($matchedCategory): void {
                        $query->where('id', $matchedCategory->id)
                            ->orWhere('parent_id', $matchedCategory->id);
                    });
                } else {
                    $query->whereHas('category', function (Builder $query) use ($categorySlug): void {
                        $query->where('slug', $categorySlug);
                    });
                }
            });

        if ($request->routeIs('products.index')) {
            $filters = $request->validate([
                'category' => ['nullable', 'string', 'exists:categories,slug'],
                'subcategory' => ['nullable', 'string', 'exists:categories,slug'],
                'size' => ['nullable', 'string', 'max:40'],
                'min_price' => ['nullable', 'numeric', 'min:0'],
                'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
                'vendor' => ['nullable', 'integer', 'exists:vendors,id'],
                'sort' => ['nullable', 'in:featured,popular,newest,price_asc,price_desc,name_asc'],
                'search' => ['nullable', 'string', 'max:255'],
            ]);

            $shopQuery = (clone $baseQuery)
                ->addSelect(['description', 'sizes'])
                ->when(isset($filters['size']) && trim((string) $filters['size']) !== '', function (Builder $query) use ($filters): void {
                    $query->whereJsonContains('sizes', trim((string) $filters['size']));
                })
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
            } elseif ($sort === 'popular') {
                $shopQuery->orderByDesc(DB::raw('(SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_items.product_id = products.id)'))
                    ->orderByDesc('is_ad')
                    ->latest();
            } else {
                $shopQuery->orderByDesc('is_ad')->latest();
            }

            $products = $shopQuery->paginate(12)
                ->withQueryString()
                ->through(static fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'description' => $product->description ?: __('No description available'),
                    'image' => $product->imageUrl(),
                    'vendor' => $product->vendor?->shop_name ?? __('HabeshaCart store'),
                    'category' => $product->category?->name,
                    'category_slug' => $product->category?->slug,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'sizes' => $product->normalizedSizes(),
                    'isSponsored' => $product->is_ad,
                    'href' => route('product.show', ['product' => $product->slug]),
                    'addToCartUrl' => route('cart.add', ['id' => $product->id]),
                ]);

            $searchSummary = filled($filters['search'] ?? null)
                ? __('Results for “:search”', ['search' => $filters['search']])
                : null;
            $resultsCount = trans_choice(
                ':count item|:count items',
                $products->total(),
                ['count' => $products->total()],
            );
            $resolvedFilters = [
                'category' => $filters['category'] ?? '',
                'subcategory' => $filters['subcategory'] ?? '',
                'size' => $filters['size'] ?? '',
                'min_price' => $filters['min_price'] ?? '',
                'max_price' => $filters['max_price'] ?? '',
                'vendor' => $filters['vendor'] ?? '',
                'sort' => $sort,
                'search' => $filters['search'] ?? '',
            ];

            if ($request->expectsJson() && $request->boolean('ajax')) {
                return response()->json([
                    'products' => $products,
                    'filters' => $resolvedFilters,
                    'searchSummary' => $searchSummary,
                    'resultsCount' => $resultsCount,
                ]);
            }
            $categories = Category::storefrontTree()
                ->whereNull('parent_id')
                ->values();
            $allShowcaseProducts = Product::query()
                ->select(['id', 'category_id', 'name', 'slug', 'price', 'image', 'is_ad'])
                ->where('status', 'approved')
                ->where('stock', '>', 0)
                ->whereNotNull('image')
                ->where('image', '!=', '')
                ->orderByDesc('is_ad')
                ->latest()
                ->get()
                ->filter(static fn (Product $product): bool => filled($product->imageUrl()))
                ->values();
            $vendors = Vendor::query()
                ->whereHas('products', static function (Builder $query): void {
                    $query->where('status', 'approved')->where('stock', '>', 0);
                })
                ->orderBy('shop_name')
                ->get(['id', 'shop_name']);

            return Inertia::render('Shop', [
                'products' => $products,
                'categories' => $categories->map(static function (Category $category) use ($allShowcaseProducts): array {
                    $childById = $category->children->keyBy('id');
                    $catIds = array_merge([$category->id], $childById->keys()->all());
                    $catProducts = $allShowcaseProducts
                        ->whereIn('category_id', $catIds)
                        ->values();

                    $selected = collect();
                    $usedIds = [];

                    foreach ($category->children as $child) {
                        if ($selected->count() >= 4) {
                            break;
                        }
                        $match = $catProducts->firstWhere('category_id', $child->id);
                        if ($match && ! isset($usedIds[$match->id])) {
                            $usedIds[$match->id] = true;
                            $selected->push($match);
                        }
                    }

                    foreach ($catProducts as $product) {
                        if ($selected->count() >= 4) {
                            break;
                        }
                        if (isset($usedIds[$product->id])) {
                            continue;
                        }
                        $usedIds[$product->id] = true;
                        $selected->push($product);
                    }

                    return [
                        'slug' => $category->slug,
                        'name' => __($category->name),
                        'children' => $category->children->map(static fn (Category $subcategory): array => [
                            'slug' => $subcategory->slug,
                            'name' => __($subcategory->name),
                        ])->values()->all(),
                        'preview_products' => $selected->map(static function (Product $product) use ($category, $childById): array {
                            $child = $childById->get($product->category_id);

                            return [
                                'id' => $product->id,
                                'name' => $product->name,
                                'image' => $product->imageUrl(),
                                'price' => $product->price,
                                'category' => $child?->name ?? $category->name,
                                'category_slug' => $child?->slug ?? $category->slug,
                                'href' => route('product.show', ['product' => $product->slug]),
                            ];
                        })->values()->all(),
                    ];
                })->values()->all(),
                'vendors' => $vendors->map(static fn (Vendor $vendor): array => [
                    'id' => $vendor->id,
                    'name' => $vendor->shop_name,
                ])->values()->all(),
                'availableSizes' => Product::query()
                    ->where('status', 'approved')
                    ->where('stock', '>', 0)
                    ->whereNotNull('sizes')
                    ->pluck('sizes')
                    ->flatten()
                    ->filter(static fn ($size): bool => is_scalar($size) && trim((string) $size) !== '')
                    ->map(static fn ($size): string => trim((string) $size))
                    ->unique()
                    ->values()
                    ->all(),
                'filters' => $resolvedFilters,
                'shopUrl' => route('products.index'),
                'searchSummary' => $searchSummary,
                'resultsCount' => $resultsCount,
                'labels' => [
                    'pageTitle' => __('Shop'),
                    'marketplace' => __('HabeshaCart marketplace'),
                    'filters' => __('Filters'),
                    'clearFilters' => __('Clear filters'),
                    'category' => __('Category'),
                    'allCategories' => __('All categories'),
                    'subcategory' => __('Subcategory'),
                    'allSubcategories' => __('All subcategories'),
                    'priceRange' => __('Price range'),
                    'minPrice' => __('Min price'),
                    'maxPrice' => __('Max price'),
                    'seller' => __('Seller'),
                    'allSellers' => __('All sellers'),
                    'sortBy' => __('Sort by'),
                    'featured' => __('Featured'),
                    'popular' => __('Popular products'),
                    'newest' => __('Newest'),
                    'priceLowToHigh' => __('Price: low to high'),
                    'priceHighToLow' => __('Price: high to low'),
                    'nameAToZ' => __('Name: A to Z'),
                    'noDescriptionAvailable' => __('No description available'),
                    'sponsored' => __('Sponsored'),
                    'notRatedYet' => __('Not rated yet'),
                    'inStock' => __('In stock'),
                    'outOfStock' => __('Out of stock'),
                    'viewProduct' => __('View :product', ['product' => ':product']),
                    'viewDetails' => __('View details'),
                    'addToCart' => __('Add to cart'),
                    'unavailable' => __('Unavailable'),
                    'productAdded' => __('Product added to cart.'),
                    'noProductsFound' => __('No products found'),
                    'emptyDescription' => __('Try another search or category. New products from our sellers will appear here as soon as they are approved.'),
                    'previousPage' => __('Previous products'),
                    'nextPage' => __('Next products'),
                    'pagination' => __('Pagination'),
                ],
            ]);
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
                    ->latest()
                    ->limit(2);
            }])
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug'])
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

        if ($request->routeIs('home')) {
            $showcaseCategoryItems = $showcaseCategories
                ->filter(static fn (Category $category): bool => $category->parent_id === null)
                ->take(4)
                ->map(static fn (Category $category): array => [
                    'title' => __($category->name),
                    'image' => $category->products->first()?->imageUrl(),
                    'href' => route('products.index', ['category' => $category->slug]),
                ])
                ->values()
                ->all();

            $mapShowcaseProducts = static fn (Collection $products): array => $products
                ->map(static fn (Product $product): array => [
                    'title' => $product->name,
                    'image' => $product->imageUrl(),
                    'href' => route('product.show', ['product' => $product->slug]),
                ])
                ->values()
                ->all();

            $heroSlides = [[
                'id' => 'welcome',
                'eyebrow' => __('Trusted local stores across Ethiopia'),
                'title' => __('Discover something great today.'),
                'description' => __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers.'),
                'image' => $spotlightProducts->first()?->imageUrl(),
                'href' => route('products.index'),
                'cta' => __('Browse all'),
            ]];

            foreach ($showcaseCategories
                ->filter(static fn (Category $category): bool => $category->parent_id === null)
                ->take(2) as $category) {
                $heroSlides[] = [
                    'id' => 'category-'.$category->slug,
                    'eyebrow' => __('Shop by category'),
                    'title' => __($category->name),
                    'description' => __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers.'),
                    'image' => $category->products->first()?->imageUrl(),
                    'href' => route('products.index', ['category' => $category->slug]),
                    'cta' => __('Browse all'),
                ];
            }

            $dealProduct = $sponsoredProducts->first() ?? $spotlightProducts->first();
            $heroSlides[] = [
                'id' => 'deals',
                'eyebrow' => __('Featured & Sponsored Products'),
                'title' => __("Today's Deals"),
                'description' => $dealProduct?->name ?? __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers.'),
                'image' => $dealProduct?->imageUrl(),
                'href' => route('products.index', ['sort' => 'featured']),
                'cta' => __('Browse all'),
            ];

            $showcaseCards = [
                [
                    'title' => __('Shop by category'),
                    'items' => $showcaseCategoryItems,
                ],
                [
                    'title' => __('Everyday Essentials'),
                    'items' => $mapShowcaseProducts($showcaseProductGroups->get(1, collect())),
                ],
                [
                    'title' => __('Popular products'),
                    'items' => $mapShowcaseProducts($showcaseProductGroups->get(0, collect())),
                ],
                [
                    'title' => __('Picked for you'),
                    'items' => $mapShowcaseProducts($showcaseProductGroups->get(2, collect())),
                ],
            ];
            $showcaseCards = array_values(array_filter(
                $showcaseCards,
                static fn (array $showcaseCard): bool => $showcaseCard['items'] !== [],
            ));

            $allHomeProducts = (clone $baseQuery)
                ->orderByDesc('is_ad')
                ->latest()
                ->get();

            $mapHomeProduct = static fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->imageUrl(),
                'vendor' => $product->vendor?->shop_name ?? __('HabeshaCart store'),
                'category_id' => $product->category_id,
                'category' => $product->category ? __($product->category->name) : null,
                'category_slug' => $product->category?->slug,
                'parent_category' => $product->category?->parent ? __($product->category->parent->name) : null,
                'parent_category_slug' => $product->category?->parent?->slug,
                'price' => $product->price,
                'stock' => $product->stock,
                'stockLabel' => $product->stock > 0 ? __('In stock') : __('Out of stock'),
                'isSponsored' => $product->is_ad,
                'href' => route('product.show', ['product' => $product->slug]),
                'addToCartUrl' => route('cart.add', ['id' => $product->id]),
            ];

            $featuredProducts = $allHomeProducts->map($mapHomeProduct)->values()->all();

            $discoveryProducts = $allHomeProducts
                ->filter(static fn (Product $product): bool => trim((string) $product->imageUrl()) !== '')
                ->unique('id')
                ->map($mapHomeProduct)
                ->values()
                ->all();

            $activeCategorySlugs = $allHomeProducts
                ->flatMap(static fn (Product $product): array => array_filter([
                    $product->category?->slug,
                    $product->category?->parent?->slug,
                ]))
                ->unique()
                ->values();

            $dedupeCategoryPreview = static function ($products): array {
                $seenImages = [];

                return $products->filter(static function (Product $product) use (&$seenImages): bool {
                    $imageUrl = (string) $product->imageUrl();
                    if (trim($imageUrl) === '') {
                        return false;
                    }

                    $urlPath = parse_url($imageUrl, PHP_URL_PATH) ?: $imageUrl;
                    $normalizedPath = mb_strtolower(ltrim(preg_replace('#^(?:/?storage/|/?public/)#i', '', $urlPath), '/'));
                    $basename = mb_strtolower(basename($normalizedPath));
                    $dedupeKey = $basename !== '' ? $basename : $normalizedPath;

                    if ($dedupeKey !== '' && isset($seenImages[$dedupeKey])) {
                        return false;
                    }

                    if ($dedupeKey !== '') {
                        $seenImages[$dedupeKey] = true;
                    }

                    return true;
                })->values()->all();
            };

            $usedProductIds = [];

            $homeCategories = $categories
                ->whereNull('parent_id')
                ->filter(static fn (Category $category): bool => $activeCategorySlugs->contains($category->slug))
                ->values()
                ->map(static function (Category $category) use ($allHomeProducts, $activeCategorySlugs, $mapHomeProduct, $dedupeCategoryPreview, &$usedProductIds): ?array {
                    $directProducts = $allHomeProducts
                        ->where('category_id', $category->id)
                        ->reject(static fn (Product $product): bool => isset($usedProductIds[$product->id]))
                        ->unique('id')
                        ->values();

                    $previewItems = collect($dedupeCategoryPreview($directProducts))
                        ->take(4)
                        ->each(static function (Product $product) use (&$usedProductIds): void {
                            $usedProductIds[$product->id] = true;
                        })
                        ->map($mapHomeProduct)
                        ->values()
                        ->all();

                    $children = $category->children
                        ->filter(static fn (Category $subcategory): bool => $activeCategorySlugs->contains($subcategory->slug))
                        ->map(static function (Category $subcategory) use ($allHomeProducts, $mapHomeProduct, $dedupeCategoryPreview, &$usedProductIds): ?array {
                            $subProducts = $allHomeProducts
                                ->where('category_id', $subcategory->id)
                                ->reject(static fn (Product $product): bool => isset($usedProductIds[$product->id]))
                                ->unique('id')
                                ->values();

                            $subPreviewItems = collect($dedupeCategoryPreview($subProducts))
                                ->take(4)
                                ->each(static function (Product $product) use (&$usedProductIds): void {
                                    $usedProductIds[$product->id] = true;
                                })
                                ->map($mapHomeProduct)
                                ->values()
                                ->all();

                            if ($subPreviewItems === []) {
                                return null;
                            }

                            return [
                                'id' => $subcategory->id,
                                'name' => __($subcategory->name),
                                'slug' => $subcategory->slug,
                                'total_count' => $subProducts->count(),
                                'items' => $subPreviewItems,
                                'products_preview' => $subPreviewItems,
                            ];
                        })
                        ->filter()
                        ->values()
                        ->all();

                    if ($previewItems === [] && $children === []) {
                        return null;
                    }

                    return [
                        'id' => $category->id,
                        'name' => __($category->name),
                        'slug' => $category->slug,
                        'total_count' => $directProducts->count(),
                        'items' => $previewItems,
                        'products_preview' => $previewItems,
                        'children' => $children,
                    ];
                })
                ->filter()
                ->values()
                ->all();

            $selectedCategory = $request->filled('category')
                ? $categories->firstWhere('slug', $request->string('category')->toString())
                : null;
            $featuredProductsHeading = $request->filled('search')
                ? __('Results for “:search”', ['search' => $request->string('search')->trim()->toString()])
                : ($selectedCategory ? __($selectedCategory->name) : __('Popular products'));

            return Inertia::render('Home', [
                'heroSlides' => $heroSlides,
                'showcaseCards' => $showcaseCards,
                'featuredProducts' => $featuredProducts,
                'discoveryProducts' => $discoveryProducts,
                'categories' => $homeCategories,
                'shopUrl' => route('products.index'),
                'labels' => [
                    'pageTitle' => $request->filled('search')
                        ? __('Search results')
                        : ($request->filled('category') ? __('Shop by category') : __('Shop online')),
                    'heroDescription' => __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers.'),
                    'featuredProducts' => $featuredProductsHeading,
                    'noProductsFound' => __('No products found'),
                    'shopByCategory' => __('Shop by category'),
                    'previousSlide' => __('Previous products'),
                    'nextSlide' => __('Next products'),
                    'slideNavigation' => __('Slide navigation'),
                    'goToSlide' => __('Go to slide :number'),
                    'browseAll' => __('Browse all'),
                    'viewProduct' => __('View :product', ['product' => ':product']),
                    'viewDetails' => __('View details'),
                    'addToCart' => __('Add to cart'),
                    'productAdded' => __('Product added to cart.'),
                    'inStock' => __('In stock'),
                    'outOfStock' => __('Out of stock'),
                    'sponsored' => __('Sponsored'),
                    'shopNow' => __('Shop now'),
                ],
            ]);
        }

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
