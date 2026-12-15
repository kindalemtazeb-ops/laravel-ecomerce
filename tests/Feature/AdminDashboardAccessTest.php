<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_ADMIN_PASSWORD = 'AdminStrong#2026!Pass';

    public function test_hidden_admin_login_route_is_not_linked_from_public_login_or_homepage(): void
    {
        $adminLoginPath = route('admin.login', absolute: false);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee($adminLoginPath, false);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($adminLoginPath, false);
    }

    public function test_verified_admin_can_sign_in_through_hidden_admin_login_route_and_open_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-role@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/AdminLogin')
                ->where('urls.login', route('admin.login.store'))
                ->etc());

        $this->post(route('admin.login.store'), [
            'email' => '  ADMIN-ROLE@example.com ',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->has('stats.products')
                ->etc());
    }

    public function test_admin_flagged_user_can_sign_in_through_hidden_admin_login_route(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-flag@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->post(route('admin.login.store'), [
            'email' => 'admin-flag@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_sign_in_through_regular_login_page(): void
    {
        User::factory()->create([
            'email' => 'admin-regular@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $adminVendor = User::factory()->create([
            'email' => 'admin-vendor@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'vendor',
        ]);
        $adminVendor->forceFill(['is_admin' => true])->save();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'admin-regular@example.com',
                'password' => self::STRONG_ADMIN_PASSWORD,
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'admin-vendor@example.com',
                'password' => self::STRONG_ADMIN_PASSWORD,
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_non_admin_receives_404_on_hidden_admin_login_route(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'customer',
        ]);

        $vendor = User::factory()->create([
            'email' => 'vendor@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'vendor',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'customer@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertNotFound();
        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'email' => 'vendor@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertNotFound();
        $this->assertGuest();

        $this->actingAs($customer)
            ->get(route('admin.login'))
            ->assertNotFound();

        $this->actingAs($vendor)
            ->post(route('admin.login.store'), [
                'email' => 'vendor@example.com',
                'password' => self::STRONG_ADMIN_PASSWORD,
            ])
            ->assertNotFound();
    }

    public function test_unverified_admin_receives_404_and_cannot_authenticate_or_open_admin_dashboard(): void
    {
        $unverifiedAdmin = User::factory()->unverified()->create([
            'email' => 'unverified-admin@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'unverified-admin@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertNotFound();
        $this->assertGuest();

        $this->actingAs($unverifiedAdmin)
            ->get(route('verification.notice'))
            ->assertOk();

        $this->actingAs($unverifiedAdmin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
    }

    public function test_admin_login_enforces_strong_password_validation(): void
    {
        User::factory()->create([
            'email' => 'admin-policy@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        foreach (['Short#1', 'alllowercase#1234', 'NoNumbers#Here!!', 'NoSymbols123456'] as $weakPassword) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => 'admin-policy@example.com',
                    'password' => $weakPassword,
                ])
                ->assertRedirect(route('admin.login', absolute: false))
                ->assertSessionHasErrors('password');

            $this->assertGuest();
        }
    }

    public function test_admin_login_is_rate_limited_after_repeated_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'admin-throttle@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $throttleKey = 'admin-login|admin-throttle@example.com|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => 'admin-throttle@example.com',
                    'password' => 'WrongAdmin#2026!Pass',
                ])
                ->assertRedirect(route('admin.login', absolute: false))
                ->assertSessionHasErrors('email');
        }

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'admin-throttle@example.com',
                'password' => self::STRONG_ADMIN_PASSWORD,
            ])
            ->assertRedirect(route('admin.login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        RateLimiter::clear($throttleKey);
    }

    public function test_admin_login_regenerates_the_session_id(): void
    {
        User::factory()->create([
            'email' => 'admin-session@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $this->get(route('admin.login'))->assertOk();
        $initialSessionId = session()->getId();

        $this->post(route('admin.login.store'), [
            'email' => 'admin-session@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertNotSame($initialSessionId, session()->getId());
    }

    public function test_guest_and_regular_user_are_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login', absolute: false));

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
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Home')
                ->etc());
    }

    public function test_public_account_link_and_regular_dashboard_never_redirect_admin_to_admin_dashboard(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Home')
                ->where('storefront.links.account', route('login'))
                ->etc());

        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Home')
                ->where('storefront.links.account', route('dashboard'))
                ->etc());

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Customer/Dashboard')
                ->where('dashboard.links', static function ($links): bool {
                    return ! collect($links)->contains(static fn (array $link): bool => $link['url'] === route('admin.dashboard'));
                })
                ->etc());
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

    public function test_vendor_visiting_regular_dashboard_is_sent_to_vendor_dashboard(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $this->actingAs($vendor)
            ->get(route('dashboard'))
            ->assertRedirect(route('vendor.dashboard', absolute: false));
    }

    public function test_local_environment_renders_admin_login_and_allows_sign_in_even_when_signed_in_as_customer(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $customer = User::factory()->create([
            'email' => 'local-customer@example.com',
            'role' => 'customer',
        ]);

        $admin = User::factory()->create([
            'email' => 'local-admin@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'role' => 'admin',
        ]);

        $this->actingAs($customer)
            ->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/AdminLogin')
                ->where('urls.login', route('admin.login.store'))
                ->etc());

        $this->post(route('admin.login.store'), [
            '_token' => csrf_token(),
            'email' => 'local-admin@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }
}
