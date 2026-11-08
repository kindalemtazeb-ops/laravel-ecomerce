<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_only_lists_approved_products_that_are_in_stock(): void
    {
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
        ]);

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

    public function test_shop_search_and_category_filters_return_matching_products(): void
    {
        $electronics = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
        ]);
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
            ->assertDontSee('Wireless jacket');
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

        foreach ($headings as $locale => $heading) {
            $this->from(route('home'))
                ->get(route('change.lang', $locale))
                ->assertRedirect(route('home', absolute: false));

            $this->get(route('home'))
                ->assertOk()
                ->assertSee($heading);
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
