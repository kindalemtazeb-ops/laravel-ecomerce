<?php

namespace Tests\Feature;

use App\Mail\VendorEmailVerificationCode;
use App\Models\User;
use App\Models\Vendor;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VendorVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_email_code_rejects_an_incorrect_value(): void
    {
        $user = $this->createVendorAccount('wrong-code@example.com');
        $code = $this->sentEmailCode();
        $incorrectCode = $code === '000000' ? '000001' : '000000';

        $this->actingAs($user)
            ->from(route('vendor.verification.email'))
            ->post(route('vendor.verification.email.verify'), ['code' => $incorrectCode])
            ->assertRedirect(route('vendor.verification.email', absolute: false))
            ->assertSessionHasErrors('code');

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame(1, $user->fresh()->vendor_email_otp_attempts);
    }

    public function test_vendor_email_code_expires_after_ten_minutes(): void
    {
        $user = $this->createVendorAccount('expired-code@example.com');
        $code = $this->sentEmailCode();

        $this->travel(11)->minutes();

        $this->actingAs($user)
            ->from(route('vendor.verification.email'))
            ->post(route('vendor.verification.email.verify'), ['code' => $code])
            ->assertRedirect(route('vendor.verification.email', absolute: false))
            ->assertSessionHasErrors('code');

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_email_otp_hash' => null,
        ]);
    }

    public function test_vendor_email_code_is_removed_after_five_incorrect_attempts(): void
    {
        $user = $this->createVendorAccount('locked-code@example.com');
        $validCode = $this->sentEmailCode();
        $incorrectCode = $validCode === '000000' ? '000001' : '000000';
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('vendor.verification.email'))
                ->post(route('vendor.verification.email.verify'), ['code' => $incorrectCode])
                ->assertSessionHasErrors('code');
        }

        $this->from(route('vendor.verification.email'))
            ->post(route('vendor.verification.email.verify'), ['code' => $validCode])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_email_otp_hash' => null,
            'vendor_email_otp_attempts' => 0,
        ]);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_vendor_email_verification_page_does_not_display_the_otp_code(): void
    {
        $user = $this->createVendorAccount('preview-code@example.com');
        $code = $this->sentEmailCode();

        $this->actingAs($user)
            ->get(route('vendor.verification.email'))
            ->assertOk()
            ->assertSessionMissing('vendor_otp_preview')
            ->assertDontSee('Local verification code:')
            ->assertDontSee($code);
    }

    public function test_sms_service_normalizes_ethiopian_phone_numbers_and_logs_when_token_is_missing(): void
    {
        $sms = app(SmsService::class);

        $this->assertSame('+251911223344', $sms->normalizePhoneNumber('0911223344'));
        $this->assertSame('+251911223344', $sms->normalizePhoneNumber('911223344'));
        $this->assertSame('+251911223344', $sms->normalizePhoneNumber('0911223344', '+251'));
        $this->assertSame('+251911223344', $sms->normalizePhoneNumber('911223344', '+251'));
        $this->assertSame('+251911223344', $sms->normalizePhoneNumber('+251911223344'));

        config()->set('services.afromessage.token', null);
        Log::spy();
        Http::fake();

        $this->assertFalse($sms->send('0911223344', 'Test OTP 123456'));

        Http::assertNothingSent();
        Log::shouldHaveReceived('error')->once();
    }

    public function test_vendor_phone_and_two_factor_mobile_send_sms_via_afromessage_without_exposing_otp_on_page(): void
    {
        config()->set('services.afromessage.token', 'test-afromessage-token');
        config()->set('services.afromessage.sender_id', 'HabeshaCart');

        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response(['acknowledge' => 'success'], 200),
        ]);

        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('vendor.verification.phone.send'), [
                'country_code' => '+251',
                'phone' => '0911223344',
            ])
            ->assertRedirect(route('vendor.verification.phone-code', absolute: false))
            ->assertSessionMissing('vendor_otp_preview');

        $phoneCode = $this->extractLatestSentSmsCode('+251911223344');

        $this->get(route('vendor.verification.phone-code'))
            ->assertOk()
            ->assertDontSee('Local SMS test code:')
            ->assertDontSee($phoneCode);

        $this->post(route('vendor.verification.phone-code.verify'), ['code' => $phoneCode])
            ->assertRedirect(route('vendor.verification.two-factor', absolute: false));

        $this->post(route('vendor.verification.two-factor.choose'), ['method' => 'mobile'])
            ->assertRedirect(route('vendor.verification.two-factor-mobile', absolute: false))
            ->assertSessionMissing('vendor_otp_preview');

        $twoFactorCode = $this->extractLatestSentSmsCode('+251911223344');

        $this->get(route('vendor.verification.two-factor-mobile'))
            ->assertOk()
            ->assertDontSee('Local SMS test code:')
            ->assertDontSee($twoFactorCode);

        $this->post(route('vendor.verification.two-factor-mobile.verify'), ['code' => $twoFactorCode])
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->assertTrue($user->fresh()->two_factor_verified);
        Http::assertSentCount(2);
    }

    public function test_phone_verification_lists_and_accepts_all_configured_country_codes_with_ethiopia_default(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['locale' => 'am'])
            ->get(route('vendor.verification.phone'))
            ->assertOk()
            ->assertSee('የሞባይል ቁጥር ያክሉ')
            ->assertSee('value="+251" selected', false)
            ->assertSee('Ethiopia (+251)');

        $this->assertSame(
            count(config('countries.dial_codes')),
            substr_count($response->getContent(), '<option value='),
        );

        $this->withSession(['locale' => 'am'])
            ->post(route('vendor.verification.phone.send'), [
                'country_code' => '+263',
                'phone' => '771234567',
            ])->assertRedirect(route('vendor.verification.phone-code', absolute: false))
            ->assertSessionHas('success', 'የማረጋገጫ ኮድ ወደ ሞባይል ቁጥርዎ ተልኳል።');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_phone_country_code' => '+263',
            'vendor_phone_number' => '771234567',
        ]);
    }

    public function test_vendor_can_resend_and_change_their_unverified_email(): void
    {
        $user = $this->createVendorAccount('old-email@example.com');

        $this->actingAs($user)
            ->post(route('vendor.verification.email.resend'))
            ->assertRedirect(route('vendor.verification.email', absolute: false));

        $this->patch(route('vendor.verification.email.change.update'), [
            'email' => 'new-email@example.com',
        ])->assertRedirect(route('vendor.verification.email', absolute: false));

        $this->assertSame('new-email@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Mail::assertSent(VendorEmailVerificationCode::class, 3);
        Mail::assertSent(
            VendorEmailVerificationCode::class,
            fn (VendorEmailVerificationCode $mail): bool => $mail->hasTo('new-email@example.com'),
        );
    }

    public function test_vendor_can_enroll_and_verify_an_authenticator_app(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000002',
            'vendor_phone_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('vendor.verification.two-factor'))
            ->assertOk()
            ->assertSee('Enroll a 2-Step Verification authenticator')
            ->assertSee('Use an authenticator app');

        $this->post(route('vendor.verification.two-factor.choose'), ['method' => 'authenticator'])
            ->assertRedirect(route('vendor.verification.authenticator', absolute: false));

        $generatedSecret = $user->fresh()->two_factor_secret;
        $this->assertIsString($generatedSecret);

        $this->get(route('vendor.verification.authenticator'))
            ->assertOk()
            ->assertSee('Setup key')
            ->assertSee($generatedSecret);

        $user->forceFill(['two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'])->save();
        $this->travelTo('1970-01-01 00:00:59');

        $this->post(route('vendor.verification.authenticator.verify'), ['code' => '287082'])
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->assertTrue($user->fresh()->two_factor_verified);
        $this->assertNotSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $user->getRawOriginal('two_factor_secret'));
        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));
    }

    public function test_vendor_is_not_verified_with_an_incorrect_authenticator_code(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000003',
            'vendor_phone_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('vendor.verification.two-factor.choose'), ['method' => 'authenticator'])
            ->assertRedirect(route('vendor.verification.authenticator', absolute: false));

        $user->forceFill(['two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'])->save();
        $this->travelTo('1970-01-01 00:00:59');

        $this->from(route('vendor.verification.authenticator'))
            ->post(route('vendor.verification.authenticator.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->two_factor_verified);
        $this->assertSame(1, $user->fresh()->two_factor_otp_attempts);
    }

    public function test_vendor_authenticator_enrollment_locks_after_five_incorrect_codes(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000004',
            'vendor_phone_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('vendor.verification.two-factor.choose'), ['method' => 'authenticator'])
            ->assertRedirect(route('vendor.verification.authenticator', absolute: false));

        $user->forceFill(['two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'])->save();
        $this->travelTo('1970-01-01 00:00:59');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('vendor.verification.authenticator'))
                ->post(route('vendor.verification.authenticator.verify'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->from(route('vendor.verification.authenticator'))
            ->post(route('vendor.verification.authenticator.verify'), ['code' => '287082'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->two_factor_verified);
        $this->assertSame(5, $user->fresh()->two_factor_otp_attempts);
    }

    public function test_vendor_payment_and_selling_routes_redirect_to_the_missing_verification_step(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
        ]);

        $this->actingAs($user)
            ->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.verification.phone', absolute: false));

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->get(route('vendor.products.create'))
            ->assertRedirect(route('vendor.verification.phone', absolute: false));

        $user->forceFill(['vendor_phone_verified_at' => now()])->save();

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.verification.two-factor', absolute: false));

        $user->forceFill(['two_factor_verified' => true])->save();

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->get(route('vendor.dashboard'))
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));
    }

    private function createVendorAccount(string $email): User
    {
        Mail::fake();

        $this->get(route('vendor.register'))->assertOk();
        $challenge = $this->app['session.store']->get('vendor_registration_challenge');
        $this->assertIsInt($challenge);

        $this->post(route('vendor.register.submit'), [
            'name' => 'Verification Test Vendor',
            'email' => $email,
            'password' => 'secret',
            'password_confirmation' => 'secret',
            'security_answer' => $challenge,
        ])->assertRedirect(route('vendor.verification.email', absolute: false));

        return User::where('email', $email)->firstOrFail();
    }

    private function sentEmailCode(): string
    {
        $code = null;
        Mail::assertSent(
            VendorEmailVerificationCode::class,
            function (VendorEmailVerificationCode $mail) use (&$code): bool {
                $code = $mail->code;

                return true;
            },
        );
        $this->assertIsString($code);

        return $code;
    }

    private function extractLatestSentSmsCode(string $expectedRecipient): string
    {
        $recorded = Http::recorded(
            fn (Request $request): bool => $request->url() === 'https://api.afromessage.com/api/send'
                && $request['to'] === $expectedRecipient
                && $request['sender'] === 'HabeshaCart'
                && $request->hasHeader('Authorization', 'Bearer test-afromessage-token'),
        );

        $this->assertNotEmpty($recorded);

        /** @var Request $lastRequest */
        $lastRequest = $recorded->last()[0];
        $matched = preg_match('/\b(\d{6})\b/', (string) $lastRequest['message'], $matches);
        $this->assertSame(1, $matched);

        return $matches[1];
    }

    public function test_unified_otp_dispatches_to_both_email_and_sms_and_rejects_mismatched_country_phone(): void
    {
        Mail::fake();
        config()->set('services.afromessage.token', 'test-afromessage-token');
        config()->set('services.afromessage.sender_id', 'HabeshaCart');
        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response(['acknowledge' => 'success'], 200),
        ]);

        $user = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        // Reject mismatched foreign prefix when Ethiopia (+251) is selected
        $this->actingAs($user)
            ->post(route('vendor.verification.phone.send'), [
                'country_code' => '+251',
                'phone' => '+447911123456',
                'channel' => 'both',
            ])
            ->assertSessionHasErrors('phone');

        // Send unified OTP to both email and Ethiopian mobile (normalized 0919967772 -> +251919967772)
        $this->actingAs($user)
            ->post(route('vendor.verification.phone.send'), [
                'country_code' => '+251',
                'phone' => '0919967772',
                'channel' => 'both',
            ])
            ->assertRedirect(route('vendor.verification.phone-code', absolute: false));

        $emailCode = $this->sentEmailCode();
        $smsCode = $this->extractLatestSentSmsCode('+251919967772');
        $this->assertSame($emailCode, $smsCode);

        $this->post(route('vendor.verification.phone-code.verify'), ['code' => $emailCode])
            ->assertRedirect(route('vendor.verification.two-factor', absolute: false));

        $this->assertNotNull($user->fresh()->vendor_phone_verified_at);
    }

    public function test_admin_vendors_receives_full_verification_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendorUser = User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '0919967772',
            'vendor_phone_verified_at' => now(),
        ]);

        Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Habesha Store',
            'transaction_id' => 'TXN-META-1',
            'phone_e164' => '+251919967772',
            'country_code' => '+251',
            'verification_method' => 'both',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.vendors.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Vendors')
                ->where('vendors.data.0.phoneE164', '+251919967772')
                ->where('vendors.data.0.countryCode', '+251')
                ->where('vendors.data.0.verificationMethod', 'both')
                ->where('vendors.data.0.verificationMethodLabel', __('Email + Mobile OTP'))
                ->etc());
    }
}
