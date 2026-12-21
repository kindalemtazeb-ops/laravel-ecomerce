<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Wireless Headphones',
                'category_id' => $category->id,
                'description' => 'Noise cancelling headphones',
                'price' => 1500,
                'stock' => 4,
            ]);

        $response->assertRedirect(route('admin.products.index', absolute: false));
        $this->assertDatabaseHas('products', [
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones',
            'category_id' => $category->id,
            'description' => 'Noise cancelling headphones',
            'price' => 1500,
            'stock' => 4,
            'status' => 'approved',
        ]);

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Index')
                ->where('products.data.0.name', 'Wireless Headphones')
                ->etc());
    }

    public function test_admin_product_create_rejects_an_invalid_category_and_negative_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Wireless Headphones',
                'category_id' => 999,
                'price' => -1,
                'stock' => 4,
            ])
            ->assertRedirect(route('admin.products.create', absolute: false))
            ->assertSessionHasErrors(['category_id', 'price']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_can_open_and_update_an_existing_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Old Headphones',
            'slug' => 'old-headphones',
            'description' => 'Old description',
            'price' => 1000,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Form')
                ->where('product.name', 'Old Headphones')
                ->where('method', 'put')
                ->etc());

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product->id), [
                'name' => 'Updated Headphones',
                'category_id' => $category->id,
                'description' => 'Updated description',
                'price' => 1200,
                'stock' => 5,
            ])
            ->assertRedirect(route('admin.products.index', absolute: false));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Headphones',
            'slug' => 'updated-headphones',
            'description' => 'Updated description',
            'price' => 1200,
            'stock' => 5,
        ]);
    }

    public function test_admin_generated_product_slugs_remain_unique(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $data = [
            'name' => 'Wireless Headphones',
            'category_id' => $category->id,
            'price' => 1500,
            'stock' => 4,
        ];

        $this->actingAs($admin)->post(route('admin.products.store'), $data);
        $this->post(route('admin.products.store'), $data)
            ->assertRedirect(route('admin.products.index', absolute: false));

        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['slug' => 'wireless-headphones-1']);
    }

    public function test_authenticated_admin_stays_signed_in_after_inertia_form_update(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Case',
            'slug' => 'phone-case',
            'price' => 300,
            'stock' => 10,
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.products.edit', $product->id))
            ->post(route('admin.products.update', $product->id), [
                '_method' => 'put',
                'name' => 'Phone Case Pro',
                'category_id' => $category->id,
                'description' => 'Updated case',
                'price' => 350,
                'stock' => 12,
            ])
            ->assertRedirect(route('admin.products.index', absolute: false))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.products.index'))->assertOk();
    }
}
