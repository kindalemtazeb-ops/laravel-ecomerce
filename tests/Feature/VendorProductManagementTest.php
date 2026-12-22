<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSubscriptionRenewal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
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
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Form')
                ->where('method', 'post')
                ->has('categories')
                ->etc());

        $this->post(route('vendor.products.store'), [
            'name' => 'Handwoven Basket',
            'category_id' => $category->id,
            'description' => 'A locally made basket.',
            'price' => 450,
            'stock' => 8,
        ])->assertRedirect(route('vendor.products', absolute: false));

        $product = Product::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('approved', $product->status);

        $this->get(route('vendor.products'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Index')
                ->where('products.data.0.name', 'Handwoven Basket')
                ->where('products.data.0.status', 'Approved')
                ->where('products.data.0.editUrl', route('vendor.products.edit', $product->id))
                ->etc());

        $this->get(route('vendor.products.edit', $product->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Form')
                ->where('product.name', 'Handwoven Basket')
                ->where('product.categoryId', $category->id)
                ->where('method', 'put')
                ->etc());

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
            'status' => 'approved',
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
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Index')
                ->where('products.total', 13)
                ->has('products.links')
                ->etc());

        $this->get(route('vendor.products', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Index')
                ->where('products.data.0.name', 'Seller Product 1')
                ->etc());
    }

    public function test_vendor_dashboard_only_counts_paid_and_completed_sales_for_its_products(): void
    {
        [$user, $vendor] = $this->approvedVendor();
        $category = $this->category();
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Vendor Sales Item',
            'slug' => 'vendor-sales-item',
            'price' => 100,
            'stock' => 5,
            'status' => 'approved',
        ]);
        $customer = User::factory()->create();

        foreach ([
            ['status' => 'Paid', 'price' => 100, 'quantity' => 2],
            ['status' => 'completed', 'price' => 50, 'quantity' => 1],
            ['status' => 'Pending', 'price' => 900, 'quantity' => 1],
        ] as $item) {
            $order = Order::create([
                'user_id' => $customer->id,
                'total_price' => $item['price'] * $item['quantity'],
                'shipping_address' => 'Test address',
                'phone' => '0912345678',
                'status' => $item['status'],
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'price' => $item['price'],
                'quantity' => $item['quantity'],
            ]);
        }

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Dashboard')
                ->where('stats.productCount', 1)
                ->where('stats.orderCount', 2)
                ->where('stats.salesTotal', static fn ($value): bool => (float) $value === 250.0)
                ->etc());
    }

    public function test_expired_vendor_is_blocked_from_creating_products_until_renewal_is_approved(): void
    {
        Storage::fake('public');
        [$user, $vendor] = $this->approvedVendor('expired@example.com');
        $vendor->update([
            'subscription_status' => 'expired',
            'subscription_expires_at' => now()->subDays(2),
        ]);
        $category = $this->category();

        $this->actingAs($user)
            ->get(route('vendor.products.create'))
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->actingAs($user)
            ->post(route('vendor.products.store'), [
                'name' => 'Blocked Product',
                'category_id' => $category->id,
                'price' => 200,
                'stock' => 4,
            ])
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->assertDatabaseCount('products', 0);

        $this->actingAs($user)
            ->get(route('vendor.orders.index'))
            ->assertOk();

        $proof = UploadedFile::fake()->create('renewal.jpg', 40, 'image/jpeg');
        $this->actingAs($user)
            ->post(route('vendor.subscription.renew'), [
                'payment_method' => 'telebirr',
                'payment_reference' => 'TB-RENEW-999',
                'screenshot' => $proof,
            ])
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        $renewal = VendorSubscriptionRenewal::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('pending', $renewal->status);
        Storage::disk('public')->assertExists($renewal->screenshot_path);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('admin.vendors.renewals.approve', $renewal->id))
            ->assertRedirect();

        $vendor->refresh();
        $renewal->refresh();
        $this->assertSame('approved', $renewal->status);
        $this->assertSame('active', $vendor->subscription_status);
        $this->assertTrue($vendor->hasActiveSubscription());
        $this->assertGreaterThanOrEqual(29, $vendor->remainingSubscriptionDays());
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
