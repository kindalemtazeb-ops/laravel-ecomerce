<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_ADMIN_PASSWORD = 'AdminStrong#2026!Pass';

    public function test_admin_sidebar_and_dashboard_expose_add_another_admin_link(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->where('links.addAdmin', route('admin.admins.create'))
                ->where('labels.addAdmin', __('Add another admin'))
                ->where('dashboard.links', static function ($links): bool {
                    return collect($links)->contains(static fn (array $link): bool => $link['url'] === route('admin.admins.create')
                        && $link['label'] === __('Add another admin'));
                })
                ->etc());
    }

    public function test_non_admins_and_unverified_admins_cannot_access_admin_creation(): void
    {
        $payload = [
            'name' => 'Unauthorized Admin',
            'email' => 'unauth-admin@example.com',
            'password' => self::STRONG_ADMIN_PASSWORD,
            'password_confirmation' => self::STRONG_ADMIN_PASSWORD,
        ];

        $this->get(route('admin.admins.create'))
            ->assertRedirect(route('login', absolute: false));
        $this->post(route('admin.admins.store'), $payload)
            ->assertRedirect(route('login', absolute: false));

        foreach (['customer', 'vendor'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.admins.create'))
                ->assertRedirect(route('login', absolute: false));

            $this->actingAs($user)
                ->post(route('admin.admins.store'), $payload)
                ->assertRedirect(route('login', absolute: false));
        }

        $unverifiedAdmin = User::factory()->unverified()->create(['role' => 'admin']);

        $this->actingAs($unverifiedAdmin)
            ->get(route('admin.admins.create'))
            ->assertRedirect(route('login', absolute: false));

        $this->actingAs($unverifiedAdmin)
            ->post(route('admin.admins.store'), $payload)
            ->assertRedirect(route('login', absolute: false));

        $this->assertDatabaseMissing('users', ['email' => 'unauth-admin@example.com']);
    }

    public function test_logged_in_admin_can_create_verified_admin_without_otp_and_new_admin_can_sign_in(): void
    {
        Notification::fake();
        Mail::fake();

        $existingAdmin = User::factory()->create([
            'email' => 'primary-admin@example.com',
            'role' => 'admin',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ]);

        $this->actingAs($existingAdmin)
            ->get(route('admin.admins.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Admins/Create')
                ->where('storeUrl', route('admin.admins.store'))
                ->etc());

        $newAdminPassword = 'SecondAdmin#2026!Secure';

        $this->actingAs($existingAdmin)
            ->post(route('admin.admins.store'), [
                'name' => '  Second Ops Admin  ',
                'email' => '  SECOND.ADMIN@Example.com ',
                'password' => $newAdminPassword,
                'password_confirmation' => $newAdminPassword,
            ])
            ->assertRedirect(route('admin.admins.create', absolute: false))
            ->assertSessionHas('success');

        Notification::assertNothingSent();
        Mail::assertNothingSent();

        $createdAdmin = User::query()->where('email', 'second.admin@example.com')->firstOrFail();

        $this->assertSame('Second Ops Admin', $createdAdmin->name);
        $this->assertSame('admin', $createdAdmin->role);
        $this->assertSame('approved', $createdAdmin->status);
        $this->assertTrue((bool) $createdAdmin->is_admin);
        $this->assertTrue($createdAdmin->hasVerifiedEmail());
        $this->assertTrue(Hash::check($newAdminPassword, $createdAdmin->password));

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'email' => 'second.admin@example.com',
            'password' => $newAdminPassword,
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($createdAdmin);
    }

    public function test_admin_creation_enforces_strong_password_and_unique_email(): void
    {
        $admin = User::factory()->create([
            'email' => 'existing-admin@example.com',
            'role' => 'admin',
            'password' => self::STRONG_ADMIN_PASSWORD,
        ]);

        foreach (['Short#1', 'alllowercase#1234', 'NoNumbers#Here!!', 'NoSymbols123456'] as $weakPassword) {
            $this->actingAs($admin)
                ->from(route('admin.admins.create'))
                ->post(route('admin.admins.store'), [
                    'name' => 'Weak Password Admin',
                    'email' => 'weak@example.com',
                    'password' => $weakPassword,
                    'password_confirmation' => $weakPassword,
                ])
                ->assertRedirect(route('admin.admins.create', absolute: false))
                ->assertSessionHasErrors('password');
        }

        $this->actingAs($admin)
            ->from(route('admin.admins.create'))
            ->post(route('admin.admins.store'), [
                'name' => 'Duplicate Admin',
                'email' => 'EXISTING-ADMIN@example.com',
                'password' => self::STRONG_ADMIN_PASSWORD,
                'password_confirmation' => self::STRONG_ADMIN_PASSWORD,
            ])
            ->assertRedirect(route('admin.admins.create', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }
}
