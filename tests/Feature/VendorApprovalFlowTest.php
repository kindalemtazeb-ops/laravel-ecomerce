<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_waits_for_admin_approval_after_submitting_payment_details(): void
    {
        $this->post(route('vendor.register.submit'), [
            'name' => 'Test Vendor',
            'email' => 'vendor@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('vendor.payment', absolute: false));

        $user = User::where('email', 'vendor@example.com')->firstOrFail();

        $this->assertSame('vendor', $user->role);
        $this->assertSame('pending', $user->status);

        $this->post(route('vendor.payment.submit'), [
            'transaction_id' => 'TXN-12345',
        ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('pending', $user->fresh()->status);
        $this->assertDatabaseHas('vendors', [
            'user_id' => $user->id,
            'transaction_id' => 'TXN-12345',
            'status' => 'pending',
        ]);

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Pending Approval');

        $this->get(route('vendor.products.create'))
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $user->update(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('admin.vendors.approve', Vendor::where('user_id', $user->id)->value('id')))
            ->assertRedirect();

        $this->assertSame('approved', $user->fresh()->status);
        $this->assertSame('vendor', $user->fresh()->role);
        $this->assertDatabaseHas('vendors', [
            'user_id' => $user->id,
            'status' => 'approved',
        ]);

        $user->refresh();
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
        ]);

        $this->actingAs($user)
            ->get(route('vendor.products.create'))
            ->assertOk()
            ->assertSee('Add New Product');

        $this->post(route('vendor.products.store'), [
            'name' => 'Approved Vendor Product',
            'category_id' => $category->id,
            'description' => 'A product listed by an approved vendor.',
            'price' => 100,
            'stock' => 5,
        ])->assertRedirect(route('vendor.products', absolute: false));

        $this->assertDatabaseHas('products', [
            'vendor_id' => Vendor::where('user_id', $user->id)->value('id'),
            'name' => 'Approved Vendor Product',
            'status' => 'pending',
        ]);
    }

    public function test_non_vendor_cannot_submit_vendor_payment_details(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('vendor.payment.submit'), [
                'transaction_id' => 'TXN-12345',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('vendors', 0);
    }

    public function test_admin_dashboard_shows_pending_vendor_details_and_approval_action(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $vendorUser = User::factory()->create([
            'email' => 'pending-vendor@example.com',
            'role' => 'vendor',
            'status' => 'pending',
        ]);
        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Pending Shop',
            'transaction_id' => 'TXN-PENDING-123',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('pending-vendor@example.com')
            ->assertSee('TXN-PENDING-123')
            ->assertSee('Pending')
            ->assertDontSee('Approved')
            ->assertSee(route('admin.vendors.approve', $vendor), false)
            ->assertSee('Approve');
    }

    public function test_vendor_can_sign_in_and_open_their_pending_dashboard(): void
    {
        $vendorUser = User::factory()->create([
            'email' => 'vendor-login@example.com',
            'password' => 'password',
            'role' => 'vendor',
            'status' => 'pending',
        ]);
        Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Pending Vendor Shop',
            'transaction_id' => 'TXN-VENDOR-LOGIN',
            'status' => 'pending',
        ]);

        $this->post(route('login'), [
            'email' => 'vendor-login@example.com',
            'password' => 'password',
        ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Pending Approval');
    }

    public function test_customer_cannot_open_the_vendor_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get(route('vendor.dashboard'))
            ->assertRedirect(route('login', absolute: false));
    }
}
