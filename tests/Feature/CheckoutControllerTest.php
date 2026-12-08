<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee(__('Delivery details'))
            ->assertSee(__('Your delivery details are used for this order only.'))
            ->assertSee('href="#shipping_address"', false)
            ->assertSee('id="delivery-address-preview"', false)
            ->assertSee(__('Items in your order'))
            ->assertSee($product->name)
            ->assertSee('240.00')
            ->assertDontSee('Stale product name');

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
            ->assertSee($product->name)
            ->assertSee('100.00');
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
