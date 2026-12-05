<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_login_uses_a_focused_layout_with_social_sign_in_options(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('HABESHA')
            ->assertSee(str_replace('&', '&amp;', route('social.redirect', [
                'provider' => 'google',
                'intent' => 'customer',
                'return' => 'login',
            ])), false)
            ->assertSee(str_replace('&', '&amp;', route('social.redirect', [
                'provider' => 'facebook',
                'intent' => 'customer',
                'return' => 'login',
            ])), false)
            ->assertDontSee('store-search')
            ->assertDontSee('Continue shopping');
    }

    public function test_social_auth_links_keep_customer_and_vendor_registration_intent(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(str_replace('&', '&amp;', route('social.redirect', [
                'provider' => 'google',
                'intent' => 'customer',
                'return' => 'register',
            ])), false);

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee(str_replace('&', '&amp;', route('social.redirect', [
                'provider' => 'google',
                'intent' => 'vendor',
                'return' => 'vendor.register',
            ])), false);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertSame(false, $user->hasVerifiedEmail());
        Notification::assertSentTo(
            $user,
            EmailVerificationCode::class,
            fn (EmailVerificationCode $notification): bool => preg_match('/^\d{6}$/', $notification->code) === 1
        );
    }
}
