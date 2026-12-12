<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\OrderTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_generates_a_tracking_number_and_initial_event(): void
    {
        $customer = User::factory()->create();
        $this->travelTo('2026-12-08 10:00:00');
        Str::createRandomStringsUsing(static fn (int $length): string => 'ABC123');

        try {
            $order = $this->createOrder($customer);
        } finally {
            Str::createRandomStringsNormally();
            $this->travelBack();
        }

        $this->assertSame('HC-2026-ABC123', $order->tracking_number);
        $this->assertSame('Order Placed', $order->delivery_status);
        $this->assertSame('Order Processing Center', $order->current_location);
        $this->assertDatabaseHas('order_tracking_events', [
            'order_id' => $order->id,
            'status' => 'Order Placed',
            'location' => 'Order Processing Center',
            'updated_by' => $customer->id,
        ]);
    }

    public function test_public_tracking_shows_order_items_and_chronological_events_without_shipping_details(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $order = $this->createOrder($customer);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 49.50,
        ]);
        app(OrderTrackingService::class)->recordUpdate(
            $order,
            'In Transit',
            'Addis Ababa Distribution Hub',
            'Departed the central hub.',
            $customer,
        );

        $response = $this->get(route('track-order.index', [
            'tracking_number' => strtolower($order->tracking_number),
        ]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TrackOrder')
                ->where('trackingNumber', $order->tracking_number)
                ->where('order.trackingNumber', $order->tracking_number)
                ->where('order.status', 'In Transit')
                ->where('order.currentLocation', 'Addis Ababa Distribution Hub')
                ->where('order.total', static fn ($total): bool => (float) $total === 99.0)
                ->where('order.items.0.name', $product->name)
                ->where('order.items.0.quantity', 2)
                ->where('order.items.0.lineTotal', static fn ($lineTotal): bool => (float) $lineTotal === 99.0)
                ->where('order.events.0.status', 'Order Placed')
                ->where('order.events.1.status', 'In Transit')
                ->where('order.events.1.description', 'Departed the central hub.')
                ->etc())
            ->assertDontSee($order->shipping_address, false)
            ->assertDontSee($order->phone, false);
    }

    public function test_customer_order_history_links_to_its_tracking_page(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Customer/Orders')
                ->where('orders.0.trackingNumber', $order->tracking_number)
                ->where('orders.0.trackingUrl', route('track-order.index', ['tracking_number' => $order->tracking_number]))
                ->etc());
    }

    public function test_vendor_update_changes_current_tracking_and_appends_an_event(): void
    {
        $vendorUser = $this->createApprovedVendorUser();
        $vendor = Vendor::query()->where('user_id', $vendorUser->id)->firstOrFail();
        $product = $this->createProduct($vendor);
        $order = $this->createOrder(User::factory()->create());
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50,
        ]);

        $this->actingAs($vendorUser)
            ->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Orders')
                ->where('orders.data.0.trackingNumber', $order->tracking_number)
                ->where('orders.data.0.items.0.name', $product->name)
                ->where('orders.data.0.updateUrl', route('vendor.orders.tracking.update', $order))
                ->etc());

        $this->actingAs($vendorUser)
            ->put(route('vendor.orders.tracking.update', $order), [
                'delivery_status' => 'Packed',
                'location' => 'Bole Warehouse',
                'description' => 'Shipment packed and labeled.',
            ])
            ->assertRedirect(route('vendor.orders.index', absolute: false));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'delivery_status' => 'Packed',
            'current_location' => 'Bole Warehouse',
        ]);
        $this->assertDatabaseHas('order_tracking_events', [
            'order_id' => $order->id,
            'status' => 'Packed',
            'location' => 'Bole Warehouse',
            'description' => 'Shipment packed and labeled.',
            'updated_by' => $vendorUser->id,
        ]);
    }

    public function test_vendor_cannot_update_an_order_that_does_not_contain_their_products(): void
    {
        $vendorUser = $this->createApprovedVendorUser();
        $otherVendor = Vendor::create([
            'user_id' => User::factory()->create(['role' => 'vendor'])->id,
            'shop_name' => 'Other vendor',
            'status' => 'approved',
        ]);
        $product = $this->createProduct($otherVendor);
        $order = $this->createOrder(User::factory()->create());
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50,
        ]);

        $this->actingAs($vendorUser)
            ->put(route('vendor.orders.tracking.update', $order), [
                'delivery_status' => 'Delivered',
                'location' => 'Addis Ababa',
                'description' => 'Not authorized.',
            ])
            ->assertNotFound();

        $this->assertSame('Order Placed', $order->fresh()->delivery_status);
        $this->assertDatabaseCount('order_tracking_events', 1);
    }

    public function test_customer_cannot_open_vendor_order_management(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('vendor.orders.index'))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_vendor_cannot_save_an_unsupported_delivery_status(): void
    {
        $vendorUser = $this->createApprovedVendorUser();
        $vendor = Vendor::query()->where('user_id', $vendorUser->id)->firstOrFail();
        $product = $this->createProduct($vendor);
        $order = $this->createOrder(User::factory()->create());
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50,
        ]);

        $this->actingAs($vendorUser)
            ->put(route('vendor.orders.tracking.update', $order), [
                'delivery_status' => 'Lost',
                'location' => 'Addis Ababa',
                'description' => 'Unsupported status.',
            ])
            ->assertSessionHasErrors('delivery_status');

        $this->assertSame('Order Placed', $order->fresh()->delivery_status);
        $this->assertDatabaseCount('order_tracking_events', 1);
    }

    public function test_tracking_timeline_escapes_vendor_notes(): void
    {
        $vendorUser = $this->createApprovedVendorUser();
        $vendor = Vendor::query()->where('user_id', $vendorUser->id)->firstOrFail();
        $product = $this->createProduct($vendor);
        $order = $this->createOrder(User::factory()->create());
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50,
        ]);
        $script = '<script>alert("tracking")</script>';
        app(OrderTrackingService::class)->recordUpdate(
            $order,
            'In Transit',
            'Addis Ababa',
            $script,
            $vendorUser,
        );

        $this->get(route('track-order.index', ['tracking_number' => $order->tracking_number]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TrackOrder')
                ->where('order.events.1.description', $script)
                ->etc())
            ->assertDontSee($script, false);
    }

    public function test_tracking_page_shows_not_found_for_a_valid_unknown_tracking_number(): void
    {
        $trackingNumber = 'HC-2026-ABC123';

        $this->get(route('track-order.index', ['tracking_number' => $trackingNumber]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TrackOrder')
                ->where('trackingNumber', $trackingNumber)
                ->where('order', null)
                ->etc());
    }

    public function test_admin_can_search_tracking_numbers_and_override_tracking_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder(User::factory()->create());
        $this->createOrder(User::factory()->create());

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['tracking_number' => $order->tracking_number]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Orders')
                ->where('orders.data.0.trackingNumber', $order->tracking_number)
                ->has('orders.data', 1)
                ->etc());

        $this->put(route('admin.orders.tracking.update', $order), [
            'delivery_status' => 'Delivered',
            'location' => 'Customer address',
            'description' => 'Delivery confirmed by support.',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'delivery_status' => 'Delivered',
            'current_location' => 'Customer address',
        ]);
        $this->assertDatabaseHas('order_tracking_events', [
            'order_id' => $order->id,
            'status' => 'Delivered',
            'location' => 'Customer address',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_public_tracking_rejects_malformed_tracking_numbers(): void
    {
        $this->get(route('track-order.index', ['tracking_number' => 'invalid-code']))
            ->assertSessionHasErrors('tracking_number');
    }

    private function createOrder(User $customer): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'total_price' => 99,
            'shipping_address' => 'Private Street 12',
            'phone' => '0912345678',
            'status' => 'pending',
        ]);
    }

    private function createProduct(?Vendor $vendor = null): Product
    {
        $category = Category::create([
            'name' => 'Tracking category',
            'slug' => 'tracking-category-'.Str::lower(Str::random(5)),
        ]);

        return Product::create([
            'vendor_id' => $vendor?->id,
            'category_id' => $category->id,
            'name' => 'Tracking test item',
            'slug' => 'tracking-test-item-'.Str::lower(Str::random(5)),
            'price' => 50,
            'stock' => 2,
            'status' => 'approved',
        ]);
    }

    private function createApprovedVendorUser(): User
    {
        $vendorUser = User::factory()->create([
            'role' => 'vendor',
            'status' => 'approved',
        ]);
        $vendorUser->forceFill([
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
        ])->save();
        Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Tracking vendor',
            'status' => 'approved',
        ]);

        return $vendorUser;
    }
}
