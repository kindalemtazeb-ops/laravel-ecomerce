<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_vendor_can_create_view_update_and_delete_their_product(): void
    {
        [$user, $vendor] = $this->approvedVendor();
        $category = $this->category();

        $this->actingAs($user)
            ->get(route('vendor.products.create'))
            ->assertOk()
            ->assertSee('Add New Product');

        $this->post(route('vendor.products.store'), [
            'name' => 'Handwoven Basket',
            'category_id' => $category->id,
            'description' => 'A locally made basket.',
            'price' => 450,
            'stock' => 8,
        ])->assertRedirect(route('vendor.products', absolute: false));

        $product = Product::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('pending', $product->status);

        $this->get(route('vendor.products'))
            ->assertOk()
            ->assertSee('Handwoven Basket')
            ->assertSee('Pending')
            ->assertSee(route('vendor.products.edit', $product->id), false);

        $this->get(route('vendor.products.edit', $product->id))
            ->assertOk()
            ->assertSee('Handwoven Basket')
            ->assertSee('value="'.$category->id.'" selected', false);

        $product->update(['status' => 'approved']);

        $this->put(route('vendor.products.update', $product->id), [
            'name' => 'Updated Handwoven Basket',
            'category_id' => $category->id,
            'description' => 'Updated product details.',
            'price' => 500,
            'stock' => 6,
        ])->assertRedirect(route('vendor.products', absolute: false));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'vendor_id' => $vendor->id,
            'name' => 'Updated Handwoven Basket',
            'description' => 'Updated product details.',
            'price' => 500,
            'stock' => 6,
            'status' => 'pending',
        ]);

        $this->delete(route('vendor.products.destroy', $product->id))
            ->assertRedirect(route('vendor.products', absolute: false));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_vendor_cannot_view_update_or_delete_another_vendors_product(): void
    {
        [, $owner] = $this->approvedVendor('owner@example.com');
        [$otherUser] = $this->approvedVendor('other@example.com');
        $category = $this->category();
        $product = Product::create([
            'vendor_id' => $owner->id,
            'category_id' => $category->id,
            'name' => 'Owner Product',
            'slug' => 'owner-product',
            'price' => 100,
            'stock' => 2,
            'status' => 'approved',
        ]);

        $this->actingAs($otherUser)
            ->get(route('vendor.products.edit', $product->id))
            ->assertNotFound();

        $this->put(route('vendor.products.update', $product->id), [
            'name' => 'Changed by another vendor',
            'category_id' => $category->id,
            'price' => 1,
            'stock' => 1,
        ])->assertNotFound();

        $this->delete(route('vendor.products.destroy', $product->id))
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'vendor_id' => $owner->id,
            'name' => 'Owner Product',
        ]);
    }

    public function test_vendor_product_creation_rejects_invalid_price_stock_and_category(): void
    {
        [$user] = $this->approvedVendor();

        $this->actingAs($user)
            ->from(route('vendor.products.create'))
            ->post(route('vendor.products.store'), [
                'name' => 'Invalid Product',
                'category_id' => 999,
                'price' => -1,
                'stock' => -1,
            ])
            ->assertRedirect(route('vendor.products.create', absolute: false))
            ->assertSessionHasErrors(['category_id', 'price', 'stock']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_vendor_can_upload_additional_product_gallery_images(): void
    {
        Storage::fake('public');
        [$user, $vendor] = $this->approvedVendor();
        $category = $this->category();
        $galleryImage = UploadedFile::fake()->create('gallery.jpg', 10, 'image/jpeg');

        $this->actingAs($user)
            ->post(route('vendor.products.store'), [
                'name' => 'Gallery Product',
                'category_id' => $category->id,
                'price' => 450,
                'stock' => 8,
                'images' => [$galleryImage],
            ])
            ->assertRedirect(route('vendor.products', absolute: false));

        $product = Product::query()->where('vendor_id', $vendor->id)->firstOrFail();

        $this->assertCount(1, $product->gallery_images);
        Storage::disk('public')->assertExists($product->gallery_images[0]);
    }

    public function test_vendor_product_list_is_paginated_and_shows_the_total_count(): void
    {
        [$user, $vendor] = $this->approvedVendor();
        $category = $this->category();

        for ($number = 1; $number <= 13; $number++) {
            Product::create([
                'vendor_id' => $vendor->id,
                'category_id' => $category->id,
                'name' => "Seller Product {$number}",
                'slug' => "seller-product-{$number}",
                'price' => 100,
                'stock' => 2,
                'status' => 'pending',
            ]);
        }

        $this->actingAs($user)
            ->get(route('vendor.products'))
            ->assertOk()
            ->assertSee('13 እቃዎች')
            ->assertSee('page=2', false);

        $this->get(route('vendor.products', ['page' => 2]))
            ->assertOk()
            ->assertSee('Seller Product 1');
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function approvedVendor(string $email = 'seller@example.com'): array
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => 'vendor',
            'status' => 'approved',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000005',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'vendor_onboarding_agreed_at' => now(),
            'vendor_onboarding_completed_at' => now(),
            'vendor_business_information_completed_at' => now(),
            'vendor_primary_contact_completed_at' => now(),
        ]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Test Seller Shop',
            'transaction_id' => 'TXN-'.$user->id,
            'status' => 'approved',
        ]);

        return [$user, $vendor];
    }

    private function category(): Category
    {
        return Category::create([
            'name' => 'Home and Living',
            'slug' => 'home-and-living',
        ]);
    }
}
