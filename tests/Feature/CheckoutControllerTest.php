<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CheckoutControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_uses_current_product_prices_and_creates_order_history(): void
    {
        config()->set('payments.manual_methods.cbe_birr', [
            'enabled' => true,
            'account_name' => 'HabeshaCart',
            'account_number' => '1000000000000',
        ]);
        $user = User::factory()->create();
        $product = $this->createProduct(price: 120, stock: 3);
        $cart = [
            $product->id => [
                'name' => 'Stale product name',
                'quantity' => 2,
                'price' => 1,
            ],
        ];

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Checkout')
                ->where('items', static fn (Collection $items): bool => $items->count() === 1
                    && $items[0]['name'] === $product->name
                    && $items[0]['quantity'] === 2
                    && (float) $items[0]['lineTotal'] === 240.0)
                ->where('subtotal', static fn ($subtotal): bool => (float) $subtotal === 240.0)
                ->where('shipping', 0)
                ->where('total', static fn ($total): bool => (float) $total === 240.0)
                ->where('manualPaymentMethods.cbe_birr.account_number', '1000000000000')
                ->etc());

        $this->post(route('checkout.store'), [
            'shipping_address' => 'Addis Ababa',
            'phone' => '0912345678',
            'payment_method' => 'cbe_birr',
        ])->assertRedirect(route('orders.index', absolute: false))
            ->assertSessionMissing('cart');

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();
        $orderItem = OrderItem::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(240.0, (float) $order->total_price);
        $this->assertSame('pending', $order->status);
        $this->assertSame('cbe_birr', $order->payment_method);
        $this->assertSame(120.0, (float) $orderItem->price);
        $this->assertSame(2, $orderItem->quantity);
        $this->assertSame(1, $product->fresh()->stock);

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('240.00');

        $this->withSession(['locale' => 'am'])
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('የትዕዛዝ ታሪኬ')
            ->assertSee('በምርመራ ላይ');
    }

    public function test_checkout_rejects_missing_details_without_creating_an_order_or_changing_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(price: 100, stock: 2);
        $cart = [
            $product->id => [
                'name' => $product->name,
                'quantity' => 1,
                'price' => $product->price,
            ],
        ];

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [])
            ->assertSessionHasErrors(['shipping_address', 'phone', 'payment_method'])
            ->assertSessionHas('cart', $cart);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_rejects_quantities_that_exceed_current_stock(): void
    {
        config()->set('payments.manual_methods.cbe_birr', [
            'enabled' => true,
            'account_name' => 'HabeshaCart',
            'account_number' => '1000000000000',
        ]);
        $user = User::factory()->create();
        $product = $this->createProduct(price: 100, stock: 2);
        $cart = [
            $product->id => [
                'name' => $product->name,
                'quantity' => 3,
                'price' => $product->price,
            ],
        ];

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'shipping_address' => 'Addis Ababa',
                'phone' => '0912345678',
                'payment_method' => 'cbe_birr',
            ])
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('cart', $cart);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_page_redirects_to_the_cart_when_the_cart_is_empty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index', absolute: false))
            ->assertSessionHas('error', __('Your cart is empty'));
    }

    public function test_guest_login_returns_to_checkout_with_the_existing_cart(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(price: 100, stock: 2);
        $cart = [
            $product->id => [
                'name' => $product->name,
                'quantity' => 1,
                'price' => $product->price,
            ],
        ];

        $this->withSession(['cart' => $cart])
            ->get(route('checkout.index'))
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('cart', $cart);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout.index', absolute: false));

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Checkout')
                ->where('items.0.name', $product->name)
                ->where('total', static fn ($total): bool => (float) $total === 100.0)
                ->etc());
    }

    public function test_telebirr_checkout_stores_payment_screenshot_and_admin_approval_advances_tracking(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct(price: 350, stock: 5);
        $screenshot = UploadedFile::fake()->create('telebirr-proof.jpg', 50, 'image/jpeg');

        $cart = [
            $product->id => [
                'name' => $product->name,
                'quantity' => 1,
                'price' => $product->price,
            ],
        ];

        $this->actingAs($buyer)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'Abebe Kebede',
                'country' => 'Ethiopia',
                'city' => 'Addis Ababa',
                'shipping_address' => 'Bole Road',
                'phone' => '0911223344',
                'payment_method' => 'telebirr',
                'payment_screenshot' => $screenshot,
            ])
            ->assertRedirect(route('orders.index', absolute: false));

        $order = Order::query()->where('user_id', $buyer->id)->firstOrFail();

        $this->assertSame('Pending Payment', $order->delivery_status);
        $this->assertNotNull($order->payment_screenshot);
        Storage::disk('public')->assertExists($order->payment_screenshot);

        $this->actingAs($admin)
            ->put(route('admin.orders.updateStatus', $order->id), [
                'status' => 'Paid',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('Paid', $order->status);
        $this->assertSame('Payment Approved', $order->delivery_status);
        $this->assertSame(4, $product->fresh()->stock);

        $this->actingAs($admin)
            ->put(route('admin.orders.updateStatus', $order->id), [
                'status' => 'Cancelled',
                'rejection_reason' => 'Blurry screenshot',
            ])
            ->assertRedirect();

        $this->assertSame(5, $product->fresh()->stock);

        $unrelatedCustomer = User::factory()->create();
        $this->actingAs($unrelatedCustomer)
            ->get(route('media.order-payment-proof', $order->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('media.order-payment-proof', $order->id))
            ->assertOk();
    }

    private function createProduct(int|float $price, int $stock): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Current database product',
            'slug' => 'current-database-product',
            'price' => $price,
            'stock' => $stock,
            'status' => 'approved',
        ]);
    }
}
