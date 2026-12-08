<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_only_lists_approved_products_that_are_in_stock(): void
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        Product::create([
            'category_id' => $category->id,
            'name' => 'Available product',
            'slug' => 'available-product',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Pending product',
            'slug' => 'pending-product',
            'price' => 200,
            'stock' => 2,
            'status' => 'pending',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Out of stock product',
            'slug' => 'out-of-stock-product',
            'price' => 300,
            'stock' => 0,
            'status' => 'approved',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Available product')
            ->assertDontSee('Pending product')
            ->assertDontSee('Out of stock product');
    }

    public function test_storefront_header_search_and_category_navigation_are_available_on_other_pages(): void
    {
        Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('name="category"', false)
            ->assertSee('name="search"', false)
            ->assertSee('<option value="electronics"', false)
            ->assertSee('data-storefront-menu-open', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('id="storefront-menu-dialog"', false)
            ->assertSee('HabeshaCart Features & Offers')
            ->assertSee("Today's Deals")
            ->assertSee(route('products.index'), false)
            ->assertSee(route('contact'), false)
            ->assertSee(route('vendor.register'), false)
            ->assertSee(route('about'), false)
            ->assertSee(route('track-order.index'), false)
            ->assertSee(route('login'), false);
    }

    public function test_storefront_category_tree_is_cached_and_invalidated_after_category_changes(): void
    {
        $department = Category::create([
            'name' => 'Cache Test Department',
            'slug' => 'cache-test-department',
        ]);
        Category::create([
            'name' => 'Cache Test Subcategory',
            'slug' => 'cache-test-subcategory',
            'parent_id' => $department->id,
        ]);

        $categoryQueries = [];
        DB::listen(static function (QueryExecuted $query) use (&$categoryQueries): void {
            $sql = strtolower($query->sql);

            if (str_starts_with(ltrim($sql), 'select') && str_contains($sql, 'categories')) {
                $categoryQueries[] = $query->sql;
            }
        });

        $this->get(route('cart.index'))->assertOk();
        $this->get(route('cart.index'))->assertOk();
        $this->assertCount(2, $categoryQueries);

        Category::create([
            'name' => 'New Storefront Category',
            'slug' => 'new-storefront-category',
        ]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('New Storefront Category');
        $this->assertCount(4, $categoryQueries);
    }

    public function test_storefront_lists_habesha_cart_categories_and_filters_by_a_new_category(): void
    {
        $category = Category::query()->where('slug', 'toys-games')->firstOrFail();

        Product::create([
            'category_id' => $category->id,
            'name' => 'Board game',
            'slug' => 'board-game',
            'price' => 1000,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $response = $this->get(route('home', ['category' => 'toys-games']));

        $response->assertOk()
            ->assertSee('Toys & Games')
            ->assertSee('<option value="toys-games" selected', false)
            ->assertSee('id="store-category-options"', false)
            ->assertSee('max-h-80', false)
            ->assertSee('overflow-y-scroll', false)
            ->assertSee('storefront-category-options', false)
            ->assertSee('data-category-value="toys-games"', false)
            ->assertSee('Board game');

        foreach ([
            'automotive',
            'baby',
            'grocery-ethiopian-spices',
            'luggage-bags',
            'office-school-supplies',
            'pet-supplies',
            'software',
            'computers-laptops',
            'mobile-accessories',
            'toys-games',
            'mens-fashion',
            'womens-fashion',
            'kids-baby',
            'beauty-personal-care',
            'home-kitchen',
            'kitchen-appliances',
            'books-stationery',
            'sports-outdoors',
            'health-household',
            'local-crafts-habesha-attire',
            'tools-home-improvement',
            'deals',
        ] as $categorySlug) {
            $response->assertSee('<option value="'.$categorySlug.'"', false);
        }
    }

    public function test_storefront_department_and_subcategory_filters_return_only_matching_products(): void
    {
        $electronics = Category::query()->where('slug', 'electronics')->firstOrFail();
        $computers = Category::query()->where('slug', 'computers-laptops')->firstOrFail();
        $mobile = Category::query()->where('slug', 'mobile-accessories')->firstOrFail();
        $fashion = Category::query()->firstOrCreate(
            ['slug' => 'fashion'],
            ['name' => 'Fashion'],
        );
        $computers->update(['parent_id' => $electronics->id]);
        $mobile->update(['parent_id' => $electronics->id]);

        Product::create([
            'category_id' => $electronics->id,
            'name' => 'Electronics department product',
            'slug' => 'electronics-department-product',
            'price' => 100,
            'stock' => 1,
            'status' => 'approved',
        ]);
        Product::create([
            'category_id' => $computers->id,
            'name' => 'Computer subcategory product',
            'slug' => 'computer-subcategory-product',
            'price' => 100,
            'stock' => 1,
            'status' => 'approved',
        ]);
        Product::create([
            'category_id' => $mobile->id,
            'name' => 'Mobile subcategory product',
            'slug' => 'mobile-subcategory-product',
            'price' => 100,
            'stock' => 1,
            'status' => 'approved',
        ]);
        Product::create([
            'category_id' => $fashion->id,
            'name' => 'Fashion department product',
            'slug' => 'fashion-department-product',
            'price' => 100,
            'stock' => 1,
            'status' => 'approved',
        ]);

        $this->get(route('products.index', ['category' => 'electronics']))
            ->assertOk()
            ->assertSee('Electronics department product')
            ->assertSee('Computer subcategory product')
            ->assertSee('Mobile subcategory product')
            ->assertDontSee('Fashion department product');

        $this->get(route('products.index', [
            'category' => 'electronics',
            'subcategory' => 'computers-laptops',
        ]))
            ->assertOk()
            ->assertSee('Computer subcategory product')
            ->assertDontSee('Mobile subcategory product')
            ->assertDontSee('Electronics department product')
            ->assertDontSee('Fashion department product');

        $this->get(route('products.index', [
            'category' => 'fashion',
            'subcategory' => 'computers-laptops',
        ]))
            ->assertOk()
            ->assertDontSee('Computer subcategory product')
            ->assertDontSee('Fashion department product');
    }

    public function test_storefront_drawer_renders_department_drill_down_navigation(): void
    {
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('data-storefront-menu-category-open', false)
            ->assertSee('data-storefront-menu-view="subcategory"', false)
            ->assertSee('MAIN MENU')
            ->assertSee('data-category-slug="electronics"', false)
            ->assertSee('category=electronics&amp;subcategory=computers-laptops', false)
            ->assertSee('category=home-kitchen&amp;subcategory=kitchen-appliances', false);
    }

    public function test_signed_in_storefront_drawer_shows_the_account_name_and_sign_out_form(): void
    {
        $user = User::factory()->create([
            'name' => 'Drawer Shopper',
        ]);

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Drawer Shopper')
            ->assertSee('Sign out')
            ->assertSee('<form method="POST" action="'.route('logout').'">', false);
    }

    public function test_repeated_product_names_remain_in_storefront_spotlights_and_shop_results(): void
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $featuredProductNames = ['shoese', 'ciycle', 'book', 'earphone'];

        foreach ($featuredProductNames as $productName) {
            Product::create([
                'category_id' => $category->id,
                'name' => $productName,
                'slug' => "{$productName}-spotlight-test",
                'price' => 100,
                'stock' => 2,
                'status' => 'approved',
            ]);
        }

        Product::create([
            'category_id' => $category->id,
            'name' => 'book',
            'slug' => 'book-duplicate-spotlight-test',
            'price' => 80,
            'stock' => 2,
            'status' => 'approved',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Clean backpack',
            'slug' => 'clean-backpack',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $response = $this->get(route('home'))->assertOk();

        $response->assertViewHas('spotlightProducts', function (Collection $spotlightProducts) use ($featuredProductNames): bool {
            return $spotlightProducts->count() === count($featuredProductNames) + 2
                && collect($featuredProductNames)->every(
                    static fn (string $productName): bool => $spotlightProducts->contains('name', $productName),
                )
                && $spotlightProducts->where('name', 'book')->count() === 2
                && $spotlightProducts->contains('name', 'Clean backpack');
        });
        $response->assertViewHas('products', static function (LengthAwarePaginator $products): bool {
            return $products->getCollection()->count() === 6
                && $products->getCollection()->where('name', 'book')->count() === 2;
        });

        foreach ($featuredProductNames as $productName) {
            $response->assertSee($productName);
        }
    }

    public function test_showcase_cards_use_real_photos_and_only_categories_with_matching_products(): void
    {
        Storage::fake('public');

        $electronics = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $fashion = Category::query()->firstOrCreate(
            ['slug' => 'fashion'],
            ['name' => 'Fashion'],
        );
        Category::create([
            'name' => 'Beauty',
            'slug' => 'beauty',
        ]);

        $productNames = [
            'Showcase product 1',
            'Showcase product 2',
            'Showcase product 3',
            'Repeated product A',
            'Showcase product 5',
            'Showcase product 6',
            'Repeated product B',
            'Showcase product 8',
            'Repeated product A',
            'Showcase product 10',
            'Repeated product B',
            'Showcase product 12',
        ];

        foreach (range(1, 12) as $index) {
            Storage::disk('public')->put("products/showcase-{$index}.jpg", 'photo');

            Product::create([
                'category_id' => $index % 2 === 0 ? $fashion->id : $electronics->id,
                'name' => $productNames[$index - 1],
                'slug' => "showcase-product-{$index}",
                'price' => 100,
                'stock' => 2,
                'status' => 'approved',
                'image' => "products/showcase-{$index}.jpg",
            ]);
        }

        $response = $this->get(route('home'))->assertOk();

        $response->assertViewHas('showcaseCards', function (array $showcaseCards): bool {
            $categories = $showcaseCards[0]['categories'];
            $essentials = $showcaseCards[1]['products'];

            $productCards = collect($showcaseCards)
                ->filter(static fn (array $showcaseCard): bool => isset($showcaseCard['products']));
            $featuredProducts = $productCards->flatMap(static fn (array $showcaseCard) => $showcaseCard['products']);

            return $categories->pluck('slug')->all() === ['electronics', 'fashion']
                && $categories->every(
                    static fn (Category $category): bool => $category->products->count() === 2
                        && filled($category->products->first()->image),
                )
                && $categories->sum(static fn (Category $category): int => $category->products->count()) === 4
                && $essentials->count() === 4
                && $productCards->count() === 3
                && $productCards->every(static fn (array $showcaseCard): bool => $showcaseCard['products']->count() === 4)
                && $featuredProducts->pluck('id')->unique()->count() === 12
                && $productCards->every(static function (array $showcaseCard): bool {
                    return $showcaseCard['products']->pluck('name')->map(
                        static fn (string $name): string => strtolower(trim($name)),
                    )->unique()->count() === 4;
                })
                && $essentials->every(static fn (Product $product): bool => filled($product->image));
        });

        $response
            ->assertSee('storage/products/showcase-1.jpg', false)
            ->assertSee('storage/products/showcase-12.jpg', false)
            ->assertSee('id="hero-showcase-track"', false)
            ->assertSee('aria-controls="hero-showcase-track"', false)
            ->assertSee('id="showcase-cards-track"', false)
            ->assertSee('aria-controls="showcase-cards-track"', false)
            ->assertSee('data-carousel-always-controls', false)
            ->assertDontSee('Find what you need');
    }

    public function test_elightbook_uses_a_laptop_photo_in_the_electronics_category(): void
    {
        Storage::fake('public');
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        Product::create([
            'category_id' => $category->id,
            'name' => 'hp elightbook',
            'slug' => 'hp-elightbook',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
            'image' => 'products/missing-elitebook.jpg',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('images/products/laptop.jpg', false)
            ->assertDontSee('images/products/book.jpg', false);
    }

    public function test_storefront_and_product_detail_use_local_photos_when_uploads_are_missing(): void
    {
        Storage::fake('public');
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $laptop = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop',
            'slug' => 'laptop',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
            'image' => 'products/missing-laptop.jpg',
        ]);
        Storage::disk('public')->put('products/earphone-placeholder.jpg', 'checkerboard placeholder');
        Product::create([
            'category_id' => $category->id,
            'name' => 'Earphone',
            'slug' => 'earphone',
            'price' => 80,
            'stock' => 2,
            'status' => 'approved',
            'image' => 'products/earphone-placeholder.jpg',
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Book',
            'slug' => 'book',
            'price' => 50,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('images/products/laptop.jpg'), false)
            ->assertSee(asset('images/products/headphones.jpg'), false)
            ->assertSee(asset('images/products/book.jpg'), false);

        $this->get(route('product.show', ['product' => $laptop->slug]))
            ->assertOk()
            ->assertSee(asset('images/products/laptop.jpg'), false);
    }

    public function test_shop_search_and_category_filters_return_matching_products(): void
    {
        $electronics = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $clothing = Category::create([
            'name' => 'Clothing',
            'slug' => 'clothing',
        ]);

        Product::create([
            'category_id' => $electronics->id,
            'name' => 'Wireless headphones',
            'slug' => 'wireless-headphones',
            'description' => 'Bluetooth audio',
            'price' => 100,
            'stock' => 3,
            'status' => 'approved',
        ]);

        Product::create([
            'category_id' => $clothing->id,
            'name' => 'Wireless jacket',
            'slug' => 'wireless-jacket',
            'price' => 200,
            'stock' => 3,
            'status' => 'approved',
        ]);

        $this->get(route('products.index', [
            'search' => 'Bluetooth',
            'category' => 'electronics',
        ]))
            ->assertOk()
            ->assertSee('Wireless headphones')
            ->assertDontSee('Wireless jacket')
            ->assertSee('<option value="electronics" selected', false);
    }

    public function test_shop_applies_category_price_seller_sort_filters_and_keeps_them_in_pagination(): void
    {
        $electronics = Category::query()->where('slug', 'electronics')->firstOrFail();
        $computers = Category::query()->where('slug', 'computers-laptops')->firstOrFail();
        $computers->update(['parent_id' => $electronics->id]);
        $seller = User::factory()->create();
        $vendor = Vendor::create([
            'user_id' => $seller->id,
            'shop_name' => 'Addis Computer Shop',
            'status' => 'approved',
        ]);
        $otherSeller = User::factory()->create();
        $otherVendor = Vendor::create([
            'user_id' => $otherSeller->id,
            'shop_name' => 'Other Computer Shop',
            'status' => 'approved',
        ]);

        foreach (range(0, 12) as $index) {
            Product::create([
                'vendor_id' => $vendor->id,
                'category_id' => $computers->id,
                'name' => "Filtered computer {$index}",
                'slug' => "filtered-computer-{$index}",
                'description' => str_repeat('Computer specifications. ', 15),
                'price' => 100 + $index,
                'stock' => 2,
                'status' => 'approved',
            ]);
        }

        Product::create([
            'vendor_id' => $otherVendor->id,
            'category_id' => $computers->id,
            'name' => 'Other seller computer',
            'slug' => 'other-seller-computer',
            'price' => 150,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $this->get(route('products.index', [
            'category' => 'electronics',
            'subcategory' => 'computers-laptops',
            'min_price' => 100,
            'max_price' => 112,
            'vendor' => $vendor->id,
            'sort' => 'price_desc',
        ]))
            ->assertOk()
            ->assertSee('id="shop-filter-panel"', false)
            ->assertSee('name="min_price"', false)
            ->assertSee('name="max_price"', false)
            ->assertSee('name="vendor"', false)
            ->assertSee('Addis Computer Shop')
            ->assertSee('Not rated yet')
            ->assertSee('See options')
            ->assertSee('Add to cart')
            ->assertSee('page=2', false)
            ->assertSee('category=electronics', false)
            ->assertSee('subcategory=computers-laptops', false)
            ->assertSee('min_price=100', false)
            ->assertSee('vendor='.$vendor->id, false)
            ->assertDontSee('Other seller computer')
            ->assertViewHas('products', function ($products): bool {
                return $products->total() === 13
                    && $products->count() === 12
                    && $products->first()->slug === 'filtered-computer-12'
                    && $products->last()->slug === 'filtered-computer-1';
            });
    }

    public function test_shop_rejects_an_invalid_price_range(): void
    {
        $this->from(route('products.index'))
            ->get(route('products.index', ['min_price' => 200, 'max_price' => 100]))
            ->assertRedirect(route('products.index', absolute: false))
            ->assertSessionHasErrors(['max_price']);
    }

    public function test_approved_product_detail_is_available_but_unapproved_products_are_hidden(): void
    {
        $category = Category::create([
            'name' => 'Home',
            'slug' => 'home',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kitchen item',
            'slug' => 'kitchen-item',
            'description' => 'A useful kitchen item',
            'price' => 50,
            'stock' => 1,
            'status' => 'approved',
        ]);

        $pendingProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Pending item',
            'slug' => 'pending-item',
            'price' => 50,
            'stock' => 1,
            'status' => 'pending',
        ]);

        $this->get(route('product.show', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('A useful kitchen item');

        $this->get(route('product.show', ['product' => $pendingProduct->slug]))
            ->assertNotFound();
    }

    public function test_product_detail_shows_gallery_seller_stock_and_related_products(): void
    {
        Storage::fake('public');
        $category = Category::create([
            'name' => 'Home',
            'slug' => 'home',
        ]);
        $seller = User::factory()->create();
        $vendor = Vendor::create([
            'user_id' => $seller->id,
            'shop_name' => 'Local Home Shop',
            'status' => 'approved',
        ]);
        $primaryImage = UploadedFile::fake()->create('primary.jpg', 10, 'image/jpeg')->store('products', 'public');
        $galleryImage = UploadedFile::fake()->create('gallery.jpg', 10, 'image/jpeg')->store('products', 'public');
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Kitchen item with gallery',
            'slug' => 'kitchen-item-with-gallery',
            'description' => 'A detailed product description.',
            'price' => 50,
            'stock' => 4,
            'image' => $primaryImage,
            'gallery_images' => [$galleryImage],
            'status' => 'approved',
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Related kitchen item',
            'slug' => 'related-kitchen-item',
            'price' => 25,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $this->get(route('product.show', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('A detailed product description.')
            ->assertSee('Local Home Shop')
            ->assertSee('In stock — 4 available')
            ->assertSee(Storage::disk('public')->url($galleryImage), false)
            ->assertSee(__('Related products'))
            ->assertSee('Related kitchen item')
            ->assertSee(__('View details'));
    }

    public function test_order_history_shows_product_names_for_the_signed_in_customer(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Home',
            'slug' => 'home',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kitchen item',
            'slug' => 'kitchen-item',
            'price' => 50,
            'stock' => 1,
            'status' => 'approved',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => 50,
            'shipping_address' => 'Addis Ababa',
            'phone' => '0912345678',
            'status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50,
        ]);

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Kitchen item')
            ->assertDontSee('Product ID:');
    }

    public function test_selected_language_is_saved_and_translates_storefront_and_account_pages(): void
    {
        $this->from(route('home'))
            ->get(route('change.lang', 'am'))
            ->assertRedirect(route('home', absolute: false));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="am" dir="ltr">', false)
            ->assertSee('ዛሬ የሚያስደስትዎትን ነገር ያግኙ።')
            ->assertSee('Afaan Oromoo')
            ->assertSee('ትግርኛ')
            ->assertSee('العربية');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ወደ ሀበሻካርት እንኳን በደህና መጡ።');
    }

    public function test_arabic_language_sets_right_to_left_direction(): void
    {
        $this->from(route('home'))
            ->get(route('change.lang', 'ar'))
            ->assertRedirect(route('home', absolute: false));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('مرحبًا بعودتك إلى حبشة كارت.');
    }

    public function test_every_supported_language_translates_the_storefront(): void
    {
        $headings = [
            'en' => 'Discover something great today.',
            'am' => 'ዛሬ የሚያስደስትዎትን ነገር ያግኙ።',
            'om' => "Har'a waan gaarii tokko argadhu.",
            'ti' => 'ሎሚ ጽቡቕ ነገር ርኸብ።',
            'ar' => 'اكتشف شيئًا رائعًا اليوم.',
        ];
        $categoryLabels = [
            'en' => ['Electronics', 'Fashion'],
            'am' => ['ኤሌክትሮኒክስ', 'ፋሽን'],
            'om' => ['Elektirooniksii', 'Faashinii'],
            'ti' => ['ኤሌክትሮኒክስ', 'ፋሽን'],
            'ar' => ['الإلكترونيات', 'الأزياء'],
        ];

        foreach (['Electronics', 'Fashion'] as $categoryName) {
            $category = Category::query()->firstOrCreate(
                ['slug' => strtolower($categoryName)],
                ['name' => $categoryName],
            );

            Product::create([
                'category_id' => $category->id,
                'name' => "{$categoryName} item",
                'slug' => strtolower($categoryName).'-item',
                'price' => 100,
                'stock' => 2,
                'status' => 'approved',
                'image' => 'products/'.strtolower($categoryName).'.jpg',
            ]);
        }

        foreach ($headings as $locale => $heading) {
            $this->from(route('home'))
                ->get(route('change.lang', $locale))
                ->assertRedirect(route('home', absolute: false));

            $response = $this->get(route('home'))
                ->assertOk()
                ->assertSee($heading);

            foreach ($categoryLabels[$locale] as $categoryLabel) {
                $response->assertSee($categoryLabel);
            }
        }
    }

    public function test_information_pages_are_translated_in_every_supported_language(): void
    {
        $pageTranslations = [
            'en' => [
                'about' => 'HabeshaCart is a trusted multi-vendor marketplace in Ethiopia.',
                'contact' => 'Questions or feedback? Reach us using the contact details below.',
                'privacy' => 'HabeshaCart works to protect your information.',
                'terms' => 'By using HabeshaCart, you agree to follow its terms and policies.',
            ],
            'am' => [
                'about' => 'HabeshaCart በኢትዮጵያ የታመነ ብዙ ሻጮችን የሚያገናኝ',
                'contact' => 'ጥያቄ ወይም አስተያየት አለዎት?',
                'privacy' => 'HabeshaCart መረጃዎን ለመጠበቅ ይሠራል።',
                'terms' => 'HabeshaCartን በመጠቀም ውሎቹንና መመሪያዎቹን',
            ],
            'om' => [
                'about' => 'HabeshaCart gabaa elektirooniksii amanamaa Itoophiyaa',
                'contact' => 'Gaaffii yookaan yaada qabduu?',
                'privacy' => 'HabeshaCart odeeffannoo keessan eeguuf hojjetti.',
                'terms' => 'HabeshaCart fayyadamuudhaan ulaagaalee fi imaammata isaa',
            ],
            'ti' => [
                'about' => 'HabeshaCart ኣብ ኢትዮጵያ ዝተኣመነ ብዙሓት ነጋዶ',
                'contact' => 'ሕቶ ወይ ርእይቶ ኣለኩም?',
                'privacy' => 'HabeshaCart ሓበሬታኹም ንምሕላው ይሰርሕ።',
                'terms' => 'HabeshaCart ብምጥቃምኩም ውዕላቱን ፖሊሲታቱን',
            ],
            'ar' => [
                'about' => 'حبشة كارت سوق إلكتروني موثوق في إثيوبيا',
                'contact' => 'هل لديك سؤال أو ملاحظات؟',
                'privacy' => 'تعمل حبشة كارت على حماية معلوماتك.',
                'terms' => 'باستخدام حبشة كارت، فإنك توافق على الالتزام',
            ],
        ];

        foreach ($pageTranslations as $locale => $pages) {
            $this->from(route('home'))
                ->get(route('change.lang', $locale))
                ->assertRedirect(route('home', absolute: false));

            foreach ($pages as $page => $translation) {
                $this->get(route($page))
                    ->assertOk()
                    ->assertSee($translation)
                    ->assertSee('HABESHA');
            }
        }
    }

    public function test_unsupported_language_cannot_be_selected(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }
}
