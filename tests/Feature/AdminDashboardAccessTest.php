<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Products Management');
    }

    public function test_regular_user_is_logged_out_and_redirected_to_login_from_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
    }

    public function test_admin_visiting_homepage_is_sent_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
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
