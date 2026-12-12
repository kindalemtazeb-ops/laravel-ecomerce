<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_categories_with_optional_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Category::create(['name' => 'Home', 'slug' => 'home']);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Categories')
                ->has('categories')
                ->has('parentOptions')
                ->etc());

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Lighting',
                'slug' => '',
                'parent_id' => $parent->id,
            ])
            ->assertRedirect(route('admin.categories.index', absolute: false));

        $category = Category::query()->where('name', 'Lighting')->firstOrFail();
        $this->assertSame('lighting', $category->slug);
        $this->assertSame($parent->id, $category->parent_id);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Table Lamps',
                'slug' => 'table-lamps',
                'parent_id' => null,
            ])
            ->assertRedirect(route('admin.categories.index', absolute: false));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Table Lamps',
            'slug' => 'table-lamps',
            'parent_id' => null,
        ]);
    }

    public function test_admin_cannot_assign_a_descendant_as_a_category_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Category::create(['name' => 'Parent', 'slug' => 'parent']);
        $child = Category::create([
            'name' => 'Child',
            'slug' => 'child',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $parent), [
                'name' => $parent->name,
                'slug' => $parent->slug,
                'parent_id' => $child->id,
            ])
            ->assertRedirect(route('admin.categories.index', absolute: false))
            ->assertSessionHasErrors('parent_id');

        $this->assertSame($parent->id, $child->fresh()->parent_id);
        $this->assertNull($parent->fresh()->parent_id);
    }

    public function test_admin_cannot_delete_categories_that_have_products_or_children(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Used category', 'slug' => 'used-category']);
        $productCategory = Category::create(['name' => 'Product category', 'slug' => 'product-category']);
        $product = Product::create([
            'category_id' => $productCategory->id,
            'name' => 'Existing item',
            'slug' => 'existing-item',
            'price' => 100,
            'stock' => 1,
            'status' => 'approved',
        ]);
        Category::create([
            'name' => 'Child category',
            'slug' => 'child-category',
            'parent_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $productCategory))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $productCategory->id]);
    }

    public function test_admin_can_delete_an_empty_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Unused', 'slug' => 'unused']);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index', absolute: false));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_customer_cannot_access_category_management(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertRedirect(route('login', absolute: false));
    }
}
