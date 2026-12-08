<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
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

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
