<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckoutPaymentMethodsTest extends TestCase
{
    use RefreshDatabase;

    public static function manualPaymentMethods(): array
    {
        return [
            'CBE Birr' => [
                'cbe_birr',
                [
                    'enabled' => true,
                    'account_name' => 'HabeshaCart',
                    'account_number' => '1000000000000',
                ],
            ],
            'bank transfer' => [
                'bank_transfer',
                [
                    'enabled' => true,
                    'bank_name' => 'Commercial Bank of Ethiopia',
                    'account_name' => 'HabeshaCart',
                    'account_number' => '1000000000001',
                ],
            ],
        ];
    }

    #[DataProvider('manualPaymentMethods')]
    public function test_configured_manual_payment_creates_pending_order(
        string $paymentMethod,
        array $paymentDetails,
    ): void {
        config()->set("payments.manual_methods.{$paymentMethod}", $paymentDetails);
        $user = User::factory()->create();
        $product = $this->createProductWithStock();

        $paymentMethodLabel = $paymentMethod === 'cbe_birr' ? __('CBE Birr') : __('Bank transfer');
        $cart = [
            $product->id => [
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => 1,
            ],
        ];

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($paymentMethodLabel);

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('value="'.$paymentMethod.'"', false)
            ->assertSee($paymentDetails['account_number']);

        $this->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'shipping_address' => 'Addis Ababa',
                'phone' => '0912345678',
                'payment_method' => $paymentMethod,
            ])->assertRedirect(route('orders.index', absolute: false))
            ->assertSessionHas('success')
            ->assertSessionMissing('cart');

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame($paymentMethod, $order->payment_method);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->transaction_id);
        $this->assertSame(1, $product->fresh()->stock);

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee($paymentDetails['account_number'])
            ->assertSee(__('Use order #:id as the payment reference.', ['id' => $order->id]));
    }

    public function test_unconfigured_manual_payment_is_rejected_without_creating_an_order(): void
    {
        $user = User::factory()->create();
        $product = $this->createProductWithStock();
        $cart = [
            $product->id => [
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => 1,
            ],
        ];

        $this->actingAs($user)->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'shipping_address' => 'Addis Ababa',
                'phone' => '0912345678',
                'payment_method' => 'bank_transfer',
            ])
            ->assertSessionHasErrors('payment_method')
            ->assertSessionHas('cart', $cart);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_telebirr_checkout_still_creates_a_pending_order_with_a_transaction_reference(): void
    {
        $user = User::factory()->create();
        $product = $this->createProductWithStock();

        $this->actingAs($user)->withSession([
            'cart' => [
                $product->id => [
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => 1,
                ],
            ],
        ])->post(route('checkout.store'), [
            'shipping_address' => 'Addis Ababa',
            'phone' => '0912345678',
            'payment_method' => 'telebirr',
        ])->assertRedirect(route('orders.index', absolute: false))
            ->assertSessionMissing('cart');

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('telebirr', $order->payment_method);
        $this->assertSame('pending', $order->status);
        $this->assertStringStartsWith('TELE-', $order->transaction_id);
    }

    private function createProductWithStock(): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Test product',
            'slug' => 'test-product',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
        ]);
    }
}
