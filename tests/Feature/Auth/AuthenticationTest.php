<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/Login')
                ->where('urls.login', route('login'))
                ->where('urls.home', route('home'))
                ->where('urls.googleRedirect', route('social.redirect', [
                    'provider' => 'google',
                    'intent' => 'customer',
                    'return' => 'login',
                ]))
                ->where('labels.returnToStore', __('Return to HabeshaCart'))
                ->etc());
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_normalizes_email_case_and_surrounding_whitespace(): void
    {
        $user = User::factory()->create([
            'email' => 'shopper@example.com',
        ]);

        $response = $this->post('/login', [
            'email' => '  SHOPPER@EXAMPLE.COM  ',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_customer_login_redirects_to_the_intended_page(): void
    {
        $user = User::factory()->create();

        $this->get(route('checkout.index'))
            ->assertRedirect(route('login', absolute: false));

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout.index', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_registration_redirects_to_the_intended_checkout_page(): void
    {
        $this->get(route('checkout.index'))
            ->assertRedirect(route('login', absolute: false));

        $this->get(route('register'))
            ->assertOk();

        $this->post(route('register'), [
            'name' => 'New Shopper',
            'email' => 'new-shopper@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect(route('checkout.index', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_with_checkout_redirect_returns_to_checkout_without_entering_seller_onboarding(): void
    {
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $this->get(route('login', ['redirect' => '/checkout']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/Login')
                ->where('redirect', '/checkout')
                ->etc());

        $this->post(route('login'), [
            'email' => $vendorUser->email,
            'password' => 'password',
            'redirect' => '/checkout',
        ])->assertRedirect('/checkout');

        $this->assertAuthenticatedAs($vendorUser);
    }

    public function test_guest_registration_and_email_verification_preserve_checkout_redirect(): void
    {
        $this->get(route('login', ['redirect' => '/checkout']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/Login')
                ->where('urls.register', route('register', ['redirect' => '/checkout']))
                ->etc());

        $this->get(route('register', ['redirect' => '/checkout']))
            ->assertOk()
            ->assertSee('name="redirect" value="/checkout"', false);

        $this->post(route('register'), [
            'name' => 'Checkout Shopper',
            'email' => 'checkout-shopper@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
            'redirect' => '/checkout',
        ])->assertRedirect('/checkout');

        $user = User::where('email', 'checkout-shopper@example.com')->firstOrFail();
        $user->forceFill(['email_verified_at' => null])->save();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('checkout.index', absolute: false));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
