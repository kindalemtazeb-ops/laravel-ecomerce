<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertOk()
            ->assertSee($user->email)
            ->assertSee('Enter verification code')
            ->assertSee('Resend verification code')
            ->assertSee('Back to the marketplace');
    }

    public function test_unverified_customer_can_request_another_verification_email(): void
    {
        $user = User::factory()->unverified()->create();

        Notification::fake();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-sent');

        Notification::assertSentTo($user, EmailVerificationCode::class);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_customer_can_verify_with_the_email_code_and_continue_to_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        Notification::fake();
        $user->sendEmailVerificationNotification();

        $verificationCode = null;
        Notification::assertSentTo(
            $user,
            EmailVerificationCode::class,
            function (EmailVerificationCode $notification) use (&$verificationCode): bool {
                $verificationCode = $notification->code;

                return true;
            }
        );

        Event::fake();

        $response = $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => $verificationCode]);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_invalid_email_verification_code_does_not_verify_the_account(): void
    {
        $user = User::factory()->unverified()->create();

        Notification::fake();
        $user->sendEmailVerificationNotification();

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => '000000']);

        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_email_verification_code_does_not_verify_the_account(): void
    {
        $user = User::factory()->unverified()->create();

        Notification::fake();
        $user->sendEmailVerificationNotification();
        $this->travel(11)->minutes();

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => '123456']);

        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_verification_code_is_rejected_after_five_incorrect_attempts(): void
    {
        $user = User::factory()->unverified()->create();

        Notification::fake();
        $user->sendEmailVerificationNotification();

        $verificationCode = null;
        Notification::assertSentTo(
            $user,
            EmailVerificationCode::class,
            function (EmailVerificationCode $notification) use (&$verificationCode): bool {
                $verificationCode = $notification->code;

                return true;
            }
        );

        $this->actingAs($user);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('verification.notice'))
                ->post(route('verification.code.verify'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => $verificationCode])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
