<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupportMessage;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_and_delete_orders_with_safe_stock_rollback_and_proof_cleanup(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();
        $category = Category::query()->firstOrCreate(['slug' => 'electronics'], ['name' => 'Electronics']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Crud Phone',
            'slug' => 'crud-phone',
            'price' => 500,
            'stock' => 3,
            'status' => 'approved',
        ]);
        $proofPath = UploadedFile::fake()->create('proof.jpg', 20, 'image/jpeg')->store('payments', 'public');
        $order = Order::create([
            'user_id' => $buyer->id,
            'total_price' => 1000,
            'shipping_address' => 'Old Address',
            'phone' => '0911223344',
            'status' => 'pending',
            'payment_method' => 'telebirr',
            'payment_screenshot' => $proofPath,
            'delivery_status' => 'Pending Payment',
            'current_location' => 'Order Processing Center',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 500,
        ]);

        // Non-admin cannot update or delete
        $this->actingAs($buyer)
            ->put(route('admin.orders.update', $order->id), [
                'shipping_address' => 'Hacked',
                'phone' => '0911223344',
                'status' => 'Paid',
                'delivery_status' => 'Packed',
                'current_location' => 'Warehouse',
            ])
            ->assertRedirect(route('login', absolute: false));

        // Admin update
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order->id), [
                'shipping_address' => 'New Bole Road',
                'phone' => '0912345678',
                'transaction_id' => 'TB-EDIT-001',
                'status' => 'Paid',
                'delivery_status' => 'Packed',
                'current_location' => 'Addis Hub',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'shipping_address' => 'New Bole Road',
            'phone' => '0912345678',
            'transaction_id' => 'TB-EDIT-001',
            'status' => 'Paid',
            'delivery_status' => 'Packed',
            'current_location' => 'Addis Hub',
        ]);

        // Admin delete non-delivered order restores stock and removes proof file
        $this->actingAs($admin)
            ->delete(route('admin.orders.destroy', $order->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertSame(5, $product->fresh()->stock);
        Storage::disk('public')->assertMissing($proofPath);
    }

    public function test_admin_can_update_and_delete_vendors_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendorUser = User::factory()->create(['role' => 'vendor', 'name' => 'Abebe Kebede']);
        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Abebe Shop',
            'transaction_id' => 'TXN-V-1',
            'status' => 'pending',
        ]);
        $category = Category::query()->firstOrCreate(['slug' => 'fashion'], ['name' => 'Fashion']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Vendor Jacket',
            'slug' => 'vendor-jacket-crud',
            'price' => 300,
            'stock' => 4,
            'status' => 'approved',
        ]);

        // Invalid user_name with digits rejected
        $this->actingAs($admin)
            ->put(route('admin.vendors.update', $vendor->id), [
                'shop_name' => 'Abebe Updated Shop',
                'user_name' => 'Abebe123',
                'status' => 'approved',
                'subscription_status' => 'active',
            ])
            ->assertSessionHasErrors('user_name');

        // Valid update
        $this->actingAs($admin)
            ->put(route('admin.vendors.update', $vendor->id), [
                'shop_name' => 'Abebe Updated Shop',
                'user_name' => 'Abebe Kebede',
                'status' => 'approved',
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addDays(25)->format('Y-m-d'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'shop_name' => 'Abebe Updated Shop',
            'status' => 'approved',
            'subscription_status' => 'active',
        ]);

        // Delete detaches products safely and resets user role
        $this->actingAs($admin)
            ->delete(route('admin.vendors.destroy', $vendor->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
        $this->assertNull($product->fresh()->vendor_id);
        $this->assertSame('pending', $product->fresh()->status);
        $this->assertSame('customer', $vendorUser->fresh()->role);
    }

    public function test_admin_can_update_and_delete_support_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $msg = SupportMessage::create([
            'name' => 'Customer Name',
            'email' => 'customer@example.com',
            'account_type' => 'customer',
            'subject' => 'Order issue',
            'message' => 'Need help with my order.',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.support-messages.update', $msg->id), [
                'subject' => 'Order issue (Resolved)',
                'reply_message' => 'We have checked your order.',
                'is_read' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_messages', [
            'id' => $msg->id,
            'subject' => 'Order issue (Resolved)',
            'reply_message' => 'We have checked your order.',
            'is_read' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.support-messages.destroy', $msg->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('support_messages', ['id' => $msg->id]);
    }
}
