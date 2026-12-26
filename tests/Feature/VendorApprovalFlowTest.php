<?php

namespace Tests\Feature;

use App\Mail\VendorEmailVerificationCode;
use App\Models\Category;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VendorApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_waits_for_admin_approval_after_submitting_payment_details(): void
    {
        Mail::fake();

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('Create your seller account')
            ->assertSee('Solve this puzzle to protect your account')
            ->assertSee('Passwords must be at least 6 characters.');

        $challengeTarget = $this->app['session.store']->get('vendor_registration_challenge');
        $this->assertIsInt($challengeTarget);

        $this->post(route('vendor.register.submit'), [
            'name' => 'Test Vendor',
            'email' => 'vendor@example.com',
            'password' => 'secret',
            'password_confirmation' => 'secret',
            'security_answer' => $challengeTarget,
        ])->assertRedirect(route('vendor.verification.email', absolute: false));

        $user = User::where('email', 'vendor@example.com')->firstOrFail();

        $this->assertSame('vendor', $user->role);
        $this->assertSame('pending', $user->status);
        Mail::assertSent(VendorEmailVerificationCode::class, 1);
        $this->assertNotNull($user->vendor_email_otp_hash);

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.verification.email', absolute: false));
        $this->get(route('vendor.products.create'))
            ->assertRedirect(route('vendor.verification.email', absolute: false));
        $this->get(route('vendor.dashboard'))
            ->assertRedirect(route('vendor.verification.email', absolute: false));
        $this->post(route('vendor.profile-photo.update'))
            ->assertRedirect(route('vendor.verification.email', absolute: false));

        Event::fake([Verified::class]);
        $this->completeVendorSecurityVerification($user);
        Event::assertDispatched(Verified::class);

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->completeVendorOnboarding($user);

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'business-information'], false));

        Storage::fake('local');
        $this->post(route('vendor.setup.business-information.save'), [
            'company_registration_number' => 'ET-REG-98765',
            'business_name' => 'Test Vendor Shop',
            'business_license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'license_shows_registered_address' => 'yes',
            'registered_address_country' => 'Ethiopia',
            'address_line_1' => 'Bole Road',
            'city' => 'Addis Ababa',
            'region' => 'Addis Ababa',
        ])->assertRedirect(route('vendor.setup.index', ['step' => 'primary-contact'], false));

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'primary-contact'], false));

        $this->post(route('vendor.setup.primary-contact.save'), [
            'proof_of_identity' => UploadedFile::fake()->create('fayda-id.pdf', 100, 'application/pdf'),
            'proof_of_residential_address' => UploadedFile::fake()->create('address-letter.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('vendor.setup.index', ['step' => 'payment-information'], false));

        $this->get(route('vendor.payment'))
            ->assertOk()
            ->assertSee('Step 3 of 4')
            ->assertSee('500 ETB')
            ->assertSee('Send 500 ETB to the Telebirr number above and upload your payment screenshot.')
            ->assertDontSee('store-search');

        $this->post(route('vendor.payment.submit'), [
            'transaction_id' => 'TXN-12345',
        ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('pending', $user->fresh()->status);
        $this->assertDatabaseHas('vendors', [
            'user_id' => $user->id,
            'transaction_id' => 'TXN-12345',
            'status' => 'pending',
        ]);

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Dashboard')
                ->where('vendor.status', 'Pending')
                ->where('vendor.transactionId', 'TXN-12345')
                ->where('labels.step', 'Step 4 of 4')
                ->where('vendor.isApproved', false)
                ->etc());

        $this->get(route('vendor.products.create'))
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $user->update(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('admin.vendors.approve', Vendor::where('user_id', $user->id)->value('id')))
            ->assertRedirect();

        $this->assertSame('approved', $user->fresh()->status);
        $this->assertSame('vendor', $user->fresh()->role);
        $this->assertDatabaseHas('vendors', [
            'user_id' => $user->id,
            'status' => 'approved',
        ]);

        $user->refresh();
        $category = Category::query()->firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        $this->actingAs($user)
            ->get(route('vendor.products.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Form')
                ->where('method', 'post')
                ->etc());

        $this->post(route('vendor.products.store'), [
            'name' => 'Approved Vendor Product',
            'category_id' => $category->id,
            'description' => 'A product listed by an approved vendor.',
            'price' => 100,
            'stock' => 5,
        ])->assertRedirect(route('vendor.products', absolute: false));

        $this->assertDatabaseHas('products', [
            'vendor_id' => Vendor::where('user_id', $user->id)->value('id'),
            'name' => 'Approved Vendor Product',
            'status' => 'approved',
        ]);
    }

    public function test_non_vendor_cannot_submit_vendor_payment_details(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('vendor.payment'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($user)
            ->post(route('vendor.payment.submit'), [
                'transaction_id' => 'TXN-12345',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('vendors', 0);
    }

    public function test_vendor_registration_rejects_an_incorrect_security_answer_without_creating_an_account(): void
    {
        $this->get(route('vendor.register'))->assertOk();
        $challengeTarget = $this->app['session.store']->get('vendor_registration_challenge');
        $this->assertIsInt($challengeTarget);
        $wrongAnswer = $challengeTarget === 1 ? 2 : 1;

        $response = $this->post(route('vendor.register.submit'), [
            'name' => 'Test Vendor',
            'email' => 'wrong-puzzle@example.com',
            'password' => 'secret',
            'password_confirmation' => 'secret',
            'security_answer' => $wrongAnswer,
        ]);

        $response->assertRedirect(route('vendor.register', absolute: false))
            ->assertSessionHasErrors([
                'security_answer' => 'The security puzzle answer did not match. Please try again.',
            ]);

        $this->assertSame($challengeTarget, $this->app['session.store']->get('vendor_registration_challenge'));
        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee("id=\"security-puzzle-target\" class=\"text-slate-950\">{$challengeTarget}</strong>", false)
            ->assertSee('value="'.$wrongAnswer.'"', false);

        $this->assertDatabaseMissing('users', ['email' => 'wrong-puzzle@example.com']);
    }

    public function test_registration_keeps_the_puzzle_target_when_other_fields_fail_validation(): void
    {
        $this->get(route('vendor.register'))->assertOk();
        $challengeTarget = $this->app['session.store']->get('vendor_registration_challenge');
        $this->assertIsInt($challengeTarget);

        $this->from(route('vendor.register'))
            ->post(route('vendor.register.submit'), [
                'name' => '',
                'email' => 'validation-error@example.com',
                'password' => 'secret',
                'password_confirmation' => 'secret',
                'security_answer' => $challengeTarget,
            ])
            ->assertRedirect(route('vendor.register', absolute: false))
            ->assertSessionHasErrors('name');

        $this->assertSame($challengeTarget, $this->app['session.store']->get('vendor_registration_challenge'));
        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee("id=\"security-puzzle-target\" class=\"text-slate-950\">{$challengeTarget}</strong>", false)
            ->assertSee('value="'.$challengeTarget.'"', false);
    }

    public function test_vendor_registration_requires_a_session_security_challenge(): void
    {
        $response = $this->post(route('vendor.register.submit'), [
            'name' => 'Test Vendor',
            'email' => 'missing-puzzle@example.com',
            'password' => 'secret',
            'password_confirmation' => 'secret',
            'security_answer' => 5,
        ]);

        $response->assertRedirect(route('vendor.register', absolute: false))
            ->assertSessionHasErrors([
                'security_answer' => 'The security puzzle answer did not match. Please try again.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'missing-puzzle@example.com']);
    }

    public function test_vendor_registration_rejects_passwords_shorter_than_six_characters(): void
    {
        $this->get(route('vendor.register'))->assertOk();
        $challengeTarget = $this->app['session.store']->get('vendor_registration_challenge');
        $this->assertIsInt($challengeTarget);

        $this->post(route('vendor.register.submit'), [
            'name' => 'Test Vendor',
            'email' => 'short-password@example.com',
            'password' => '12345',
            'password_confirmation' => '12345',
            'security_answer' => $challengeTarget,
        ])
            ->assertRedirect(route('vendor.register', absolute: false))
            ->assertSessionHasErrors([
                'password' => 'The password field must be at least 6 characters.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'short-password@example.com']);
    }

    public function test_admin_vendor_page_shows_pending_vendor_details_and_approval_action(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $vendorUser = User::factory()->create([
            'email' => 'pending-vendor@example.com',
            'role' => 'vendor',
            'status' => 'pending',
        ]);
        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Pending Shop',
            'transaction_id' => 'TXN-PENDING-123',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.vendors.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Vendors')
                ->where('vendors.data.0.email', 'pending-vendor@example.com')
                ->where('vendors.data.0.transactionId', 'TXN-PENDING-123')
                ->where('vendors.data.0.status', 'Pending')
                ->where('vendors.data.0.approveUrl', route('admin.vendors.approve', $vendor))
                ->etc());
    }

    public function test_vendor_can_sign_in_and_open_their_pending_dashboard(): void
    {
        $vendorUser = User::factory()->create([
            'email' => 'vendor-login@example.com',
            'password' => 'password',
            'role' => 'vendor',
            'status' => 'pending',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000001',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'two_factor_method' => 'mobile',
        ]);
        Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Pending Vendor Shop',
            'transaction_id' => 'TXN-VENDOR-LOGIN',
            'status' => 'pending',
        ]);

        $this->post(route('login'), [
            'email' => 'vendor-login@example.com',
            'password' => 'password',
        ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Dashboard')
                ->where('vendor.status', 'Pending')
                ->where('vendor.isApproved', false)
                ->where('labels.step', 'Step 4 of 4')
                ->etc());
    }

    public function test_customer_cannot_open_the_vendor_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get(route('vendor.dashboard'))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    private function completeVendorSecurityVerification(User $user): void
    {
        $emailCode = null;
        Mail::assertSent(
            VendorEmailVerificationCode::class,
            function (VendorEmailVerificationCode $mail) use (&$emailCode): bool {
                $emailCode = $mail->code;

                return true;
            },
        );
        $this->assertIsString($emailCode);

        $this->actingAs($user)
            ->post(route('vendor.verification.email.verify'), ['code' => $emailCode])
            ->assertRedirect(route('vendor.verification.phone', absolute: false));

        config()->set('services.afromessage.token', 'test-afromessage-token');
        config()->set('services.afromessage.sender_id', 'HabeshaCart');

        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response(['acknowledge' => 'success'], 200),
        ]);

        $this->post(route('vendor.verification.phone.send'), [
            'country_code' => '+251',
            'phone' => '911000000',
        ])->assertRedirect(route('vendor.verification.phone-code', absolute: false))
            ->assertSessionMissing('vendor_otp_preview');

        $phoneCode = $this->latestSmsOtp('+251911000000');
        $this->get(route('vendor.verification.phone-code'))
            ->assertOk()
            ->assertDontSee('Local SMS test code:')
            ->assertDontSee($phoneCode);

        $this->post(route('vendor.verification.phone-code.verify'), ['code' => $phoneCode])
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'two_factor_verified' => true,
        ]);
    }

    private function completeVendorOnboarding(User $user): void
    {
        $this->actingAs($user)
            ->get(route('vendor.onboarding.welcome'))
            ->assertOk()
            ->assertSee('Welcome to HabeshaCart Seller Center!');

        $this->post(route('vendor.onboarding.start'))
            ->assertRedirect(route('vendor.onboarding.agreement', absolute: false));

        $this->post(route('vendor.onboarding.agree'), ['agreement' => '1'])
            ->assertRedirect(route('vendor.onboarding.location', absolute: false));

        $this->post(route('vendor.onboarding.location.save'), ['country' => 'Ethiopia'])
            ->assertRedirect(route('vendor.onboarding.business-type', absolute: false));

        $this->post(route('vendor.onboarding.business-type.save'), ['business_type' => 'individual'])
            ->assertRedirect(route('vendor.onboarding.product-types', absolute: false));

        $this->post(route('vendor.onboarding.product-types.save'), [
            'product_types' => ['generic_or_local'],
        ])->assertRedirect(route('vendor.onboarding.summary', absolute: false));

        $this->post(route('vendor.onboarding.complete'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'business-information'], false));
    }

    public function test_vendor_can_submit_cbe_payment_with_screenshot_and_chapa_without_screenshot(): void
    {
        Storage::fake('public');

        $cbeUser = User::factory()->create([
            'role' => 'vendor',
            'status' => 'pending',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000011',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'two_factor_method' => 'mobile',
            'vendor_onboarding_completed_at' => now(),
            'vendor_business_information_completed_at' => now(),
            'vendor_primary_contact_completed_at' => now(),
        ]);

        $this->actingAs($cbeUser)
            ->get(route('vendor.payment', ['method' => 'cbe']))
            ->assertOk()
            ->assertSee('1000774355654');

        // Explicit CBE submission without screenshot fails validation.
        $this->post(route('vendor.payment.submit'), [
            'payment_method' => 'cbe',
            'transaction_id' => 'CBE-TXN-7788',
        ])->assertSessionHasErrors(['payment_screenshot']);

        $validPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->post(route('vendor.payment.submit'), [
            'payment_method' => 'cbe',
            'payment_screenshot' => UploadedFile::fake()->createWithContent('cbe-receipt.png', $validPng),
        ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $cbeVendor = Vendor::where('user_id', $cbeUser->id)->firstOrFail();
        $this->assertSame('cbe', $cbeVendor->payment_method);
        $this->assertStringStartsWith('SCREENSHOT-', $cbeVendor->transaction_id);
        $this->assertNotNull($cbeVendor->payment_screenshot_path);
        Storage::disk('public')->assertExists($cbeVendor->payment_screenshot_path);

        // Chapa succeeds without screenshot and auto-generates reference if omitted.
        $chapaUser = User::factory()->create([
            'role' => 'vendor',
            'status' => 'pending',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000012',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'two_factor_method' => 'mobile',
            'vendor_onboarding_completed_at' => now(),
            'vendor_business_information_completed_at' => now(),
            'vendor_primary_contact_completed_at' => now(),
        ]);

        $this->actingAs($chapaUser)
            ->post(route('vendor.payment.submit'), [
                'payment_method' => 'chapa',
                'transaction_id' => '',
            ])->assertRedirect(route('vendor.dashboard', absolute: false));

        $chapaVendor = Vendor::where('user_id', $chapaUser->id)->firstOrFail();
        $this->assertSame('chapa', $chapaVendor->payment_method);
        $this->assertStringStartsWith('CHAPA-', $chapaVendor->transaction_id);
        $this->assertNull($chapaVendor->payment_screenshot_path);
    }

    private function latestSmsOtp(string $expectedRecipient): string
    {
        $recorded = Http::recorded(
            fn (Request $request): bool => $request->url() === 'https://api.afromessage.com/api/send'
                && $request['to'] === $expectedRecipient,
        );

        $this->assertNotEmpty($recorded);

        /** @var Request $lastRequest */
        $lastRequest = $recorded->last()[0];
        $matched = preg_match('/\b(\d{6})\b/', (string) $lastRequest['message'], $matches);
        $this->assertSame(1, $matched);

        return $matches[1];
    }
}
