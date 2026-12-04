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
            ->assertSee(route('social.redirect', 'google'), false)
            ->assertSee(route('social.redirect', 'facebook'), false)
            ->assertDontSee('store-search')
            ->assertDontSee('Continue shopping');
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
