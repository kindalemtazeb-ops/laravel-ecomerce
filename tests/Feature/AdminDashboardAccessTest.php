<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_flagged_user_is_redirected_to_and_can_open_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->post(route('login'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->has('stats.products')
                ->etc());
    }

    public function test_admin_role_user_signs_in_to_the_admin_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin-role@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->post(route('login'), [
            'email' => 'admin-role@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_admin_login_page_is_linked_from_the_regular_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('admin.login', absolute: false), false);
    }

    public function test_admin_can_sign_in_through_the_admin_login_page(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-login@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee(route('admin.login.store', absolute: false), false);

        $this->post(route('admin.login.store'), [
            'email' => 'admin-login@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_vendor_cannot_sign_in_through_the_admin_login_page(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-login@example.com',
            'password' => 'password',
            'role' => 'vendor',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'vendor-login@example.com',
            'password' => 'password',
        ])
            ->assertRedirect(route('admin.login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_regular_user_is_logged_out_and_redirected_to_login_from_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
    }

    public function test_admin_visiting_homepage_can_view_the_storefront(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_admin_visiting_regular_dashboard_is_sent_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_admin_visiting_vendor_dashboard_is_sent_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('vendor.dashboard'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_unverified_admin_visiting_email_verification_page_is_sent_to_admin_dashboard(): void
    {
        $admin = User::factory()->unverified()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('verification.notice'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_vendor_visiting_regular_dashboard_is_sent_to_vendor_dashboard(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $this->actingAs($vendor)
            ->get(route('dashboard'))
            ->assertRedirect(route('vendor.dashboard', absolute: false));
    }

    public function test_vendor_with_admin_flag_is_redirected_to_admin_dashboard_after_login(): void
    {
        $adminVendor = User::factory()->create([
            'email' => 'admin-vendor@example.com',
            'password' => 'password',
            'role' => 'vendor',
        ]);
        $adminVendor->forceFill(['is_admin' => true])->save();

        $this->post(route('login'), [
            'email' => 'admin-vendor@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
    }
}
