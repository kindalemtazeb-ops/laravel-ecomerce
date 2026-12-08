<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_updating_and_removing_a_product_keeps_the_cart_badge_in_sync(): void
    {
        $product = $this->createProduct(stock: 5);

        $productUrl = route('product.show', ['product' => $product->slug]);

        $this->from($productUrl)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('product.show', ['product' => $product->slug], absolute: false))
            ->assertSessionHas("cart.{$product->id}.quantity", 2);

        $this->followingRedirects()
            ->from($productUrl)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertOk()
            ->assertSee(__('Product added to cart.'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('>4</span>', false)
            ->assertSee('400.00');

        $this->patch(route('cart.update', $product), ['quantity' => 4])
            ->assertSessionHas("cart.{$product->id}.quantity", 4);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('>4</span>', false)
            ->assertSee('400.00');

        $this->delete(route('cart.remove', $product))
            ->assertSessionMissing('cart');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee(__('Your cart is empty'));
    }

    public function test_add_rejects_invalid_and_overstock_quantities_without_changing_the_cart(): void
    {
        $product = $this->createProduct(stock: 2);

        $this->post(route('cart.add', $product), ['quantity' => 0])
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing('cart');

        $this->post(route('cart.add', $product), ['quantity' => 3])
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing('cart');
    }

    public function test_update_rejects_quantities_above_stock_and_keeps_the_existing_quantity(): void
    {
        $product = $this->createProduct(stock: 2);
        $cart = [
            $product->id => [
                'name' => $product->name,
                'quantity' => 1,
                'price' => $product->price,
                'image' => $product->image,
            ],
        ];

        $this->withSession(['cart' => $cart])
            ->patch(route('cart.update', $product), ['quantity' => 3])
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('cart', $cart);
    }

    public function test_pending_products_cannot_be_added_to_the_cart(): void
    {
        $product = $this->createProduct(stock: 2, status: 'pending');

        $this->post(route('cart.add', $product))
            ->assertNotFound()
            ->assertSessionMissing('cart');
    }

    private function createProduct(int $stock, string $status = 'approved'): Product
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
            'stock' => $stock,
            'status' => $status,
        ]);
    }
}
