<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorOnboardingWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_save_resume_and_complete_onboarding_before_payment(): void
    {
        $user = $this->verifiedVendor();

        $this->actingAs($user)
            ->get(route('vendor.onboarding.welcome'))
            ->assertOk()
            ->assertSee('Welcome to HabeshaCart Seller Center!')
            ->assertSee('0% complete');

        $this->post(route('vendor.onboarding.start'))
            ->assertRedirect(route('vendor.onboarding.agreement', absolute: false));

        $this->post(route('vendor.onboarding.agree'), ['agreement' => '1'])
            ->assertRedirect(route('vendor.onboarding.location', absolute: false));

        $this->get(route('vendor.onboarding.location'))
            ->assertOk()
            ->assertSee('value="Ethiopia"', false)
            ->assertSee('25% complete');

        $this->post(route('vendor.onboarding.location.save'), [
            'country' => 'Ethiopia',
            'save_exit' => '1',
        ])->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_onboarding_country' => 'Ethiopia',
            'vendor_onboarding_step' => 1,
        ]);

        $this->get(route('vendor.onboarding.welcome'))
            ->assertOk()
            ->assertSee('Your answers are saved');

        $this->post(route('vendor.onboarding.start'))
            ->assertRedirect(route('vendor.onboarding.location', absolute: false));

        $this->post(route('vendor.onboarding.location.save'), [
            'country' => 'Ethiopia',
        ])->assertRedirect(route('vendor.onboarding.business-type', absolute: false));

        $this->get(route('vendor.onboarding.business-type'))
            ->assertOk()
            ->assertSee('50% complete')
            ->assertSee('Privately-owned business');

        $this->post(route('vendor.onboarding.business-type.save'), [
            'business_type' => 'individual',
        ])->assertRedirect(route('vendor.onboarding.product-types', absolute: false));

        $this->get(route('vendor.onboarding.product-types'))
            ->assertOk()
            ->assertSee('75% complete')
            ->assertSee('Local crafts');

        $this->post(route('vendor.onboarding.product-types.save'), [
            'product_types' => ['generic_or_local'],
        ])->assertRedirect(route('vendor.onboarding.summary', absolute: false));

        $this->get(route('vendor.onboarding.summary'))
            ->assertOk()
            ->assertSee('100% complete')
            ->assertSee('Kebele ID')
            ->assertSee('Telebirr, Chapa, or CBE Birr')
            ->assertSee('generic products / Local crafts');

        $this->post(route('vendor.onboarding.complete'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'business-information'], false));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_onboarding_country' => 'Ethiopia',
            'vendor_onboarding_business_type' => 'individual',
            'vendor_onboarding_product_types' => json_encode(['generic_or_local']),
            'vendor_onboarding_step' => 5,
        ]);
        $this->assertNotNull($user->fresh()->vendor_onboarding_agreed_at);
        $this->assertNotNull($user->fresh()->vendor_onboarding_completed_at);

        $this->post(route('vendor.onboarding.location.save'), ['country' => 'Canada'])
            ->assertRedirect(route('vendor.setup.index', ['step' => 'business-information'], false));

        $this->assertSame('Ethiopia', $user->fresh()->vendor_onboarding_country);

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'business-information'], false));

        Storage::fake('local');
        $this->post(route('vendor.setup.business-information.save'), $this->businessInformationPayload())
            ->assertRedirect(route('vendor.setup.index', ['step' => 'primary-contact'], false));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_company_registration_number' => 'ET-REG-12345',
            'vendor_business_name' => 'Habesha Crafts',
            'vendor_license_shows_registered_address' => true,
            'vendor_registered_address_country' => 'Ethiopia',
            'vendor_registered_address_city' => 'Addis Ababa',
            'vendor_registered_address_region' => 'Addis Ababa',
        ]);
        Storage::disk('local')->assertExists($user->fresh()->vendor_business_license_path);

        $this->get(route('vendor.payment'))
            ->assertRedirect(route('vendor.setup.index', ['step' => 'primary-contact'], false));

        $this->post(route('vendor.setup.primary-contact.save'), [
            'proof_of_identity' => UploadedFile::fake()->create('fayda-id.pdf', 100, 'application/pdf'),
            'proof_of_residential_address' => UploadedFile::fake()->create('address.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('vendor.setup.index', ['step' => 'payment-information'], false));

        $user->refresh();
        $this->assertSame('fayda-id.pdf', $user->vendor_proof_of_identity_name);
        $this->assertSame('address.pdf', $user->vendor_proof_of_residential_address_name);
        $this->assertNotNull($user->vendor_primary_contact_completed_at);
        Storage::disk('local')->assertExists([
            $user->vendor_proof_of_identity_path,
            $user->vendor_proof_of_residential_address_path,
        ]);

        $this->get(route('vendor.setup.index', ['step' => 'payment-information']))
            ->assertOk()
            ->assertSee('500 ETB')
            ->assertSee('Continue to subscription payment');

        $this->get(route('vendor.payment'))
            ->assertOk()
            ->assertSee('500 ETB')
            ->assertSee('Telebirr transaction ID');
    }

    public function test_business_information_workspace_shows_sidebar_and_existing_verified_phone(): void
    {
        $user = $this->verifiedVendor();
        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_agreed_at' => now(),
            'vendor_business_information_completed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->get(route('vendor.setup.index'))
            ->assertOk()
            ->assertSee('←')
            ->assertSee('Home')
            ->assertSee('What you\'ll need', false)
            ->assertSee('Reviewed')
            ->assertSee('Business Information')
            ->assertSee('Primary Contact')
            ->assertSee('Payment Information')
            ->assertSee('Store Information')
            ->assertSee('Review and Submit')
            ->assertSee('Bank Information')
            ->assertSee('Identity Verification')
            ->assertSee('Track Progress')
            ->assertSee('Resources')
            ->assertSee('Learn to sell')
            ->assertSee('Hand picked for you!')
            ->assertSee('aria-label="Completed"', false)
            ->assertSee('+251 911000005')
            ->assertSee('+ Add a new mobile number')
            ->assertSee('accept=".pdf,.jpg,.jpeg,.png"', false);

        $this->get(route('vendor.setup.index', ['step' => 'identity-verification']))
            ->assertOk()
            ->assertSee('Identity Verification')
            ->assertSee('Kebele ID, Fayda ID, or passport');

        $this->get(route('vendor.setup.index', ['step' => 'primary-contact']))
            ->assertOk()
            ->assertSee('Step 2 of 8')
            ->assertSee('Proof of Identity')
            ->assertSee('Proof of Residential Address')
            ->assertSee('Kebele ID, Fayda/National ID, driver&#039;s license, or passport.', false)
            ->assertSee('utility bill, lease agreement, or kebele/address letter', false)
            ->assertSee('Upload')
            ->assertSee('Continue to Payment Information')
            ->assertSee('ring-2 ring-indigo-100', false)
            ->assertSee('id="habeshacart-seller-tips"', false);

        $this->get(route('vendor.setup.index', ['step' => 'payment-information']))
            ->assertOk()
            ->assertSee('Step 3 of 8');
    }

    public function test_separate_address_document_is_required_and_both_documents_are_persisted_privately(): void
    {
        $user = $this->verifiedVendor();
        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_agreed_at' => now(),
        ])->save();
        Storage::fake('local');
        $this->actingAs($user);

        $this->from(route('vendor.setup.index'))
            ->post(route('vendor.setup.business-information.save'), $this->businessInformationPayload([
                'license_shows_registered_address' => 'no',
            ]))
            ->assertSessionHasErrors('address_document');

        $this->assertNull($user->fresh()->vendor_business_license_path);

        $this->post(route('vendor.setup.business-information.save'), $this->businessInformationPayload([
            'license_shows_registered_address' => 'no',
            'address_document' => UploadedFile::fake()->create('registered-address.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('vendor.setup.index', ['step' => 'primary-contact'], false));

        $user->refresh();
        $this->assertFalse($user->vendor_license_shows_registered_address);
        $this->assertSame('registered-address.pdf', $user->vendor_address_document_name);
        Storage::disk('local')->assertExists([
            $user->vendor_business_license_path,
            $user->vendor_address_document_path,
        ]);
    }

    public function test_business_information_rejects_unsupported_document_types_without_saving(): void
    {
        $user = $this->verifiedVendor();
        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_agreed_at' => now(),
        ])->save();
        Storage::fake('local');
        $payload = $this->businessInformationPayload([
            'business_license' => UploadedFile::fake()->create('business-license.exe', 100, 'application/octet-stream'),
        ]);

        $this->actingAs($user)
            ->from(route('vendor.setup.index'))
            ->post(route('vendor.setup.business-information.save'), $payload)
            ->assertSessionHasErrors('business_license');

        $this->assertNull($user->fresh()->vendor_business_information_completed_at);
        $this->assertSame([], Storage::disk('local')->allFiles('vendor-business-documents/'.$user->id));
    }

    public function test_business_information_cannot_be_submitted_before_wizard_completion_or_by_a_customer(): void
    {
        $vendor = $this->verifiedVendor();

        $this->actingAs($vendor)
            ->get(route('vendor.setup.index'))
            ->assertRedirect(route('vendor.onboarding.welcome', absolute: false));

        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->post(route('vendor.setup.business-information.save'), $this->businessInformationPayload())
            ->assertRedirect(route('dashboard', absolute: false));

        $this->post(route('vendor.setup.primary-contact.save'), [
            'proof_of_identity' => UploadedFile::fake()->create('identity.pdf', 100, 'application/pdf'),
            'proof_of_residential_address' => UploadedFile::fake()->create('address.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_primary_contact_requires_identity_and_residential_address_documents(): void
    {
        $user = $this->verifiedVendor();
        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_agreed_at' => now(),
            'vendor_business_information_completed_at' => now(),
        ])->save();
        Storage::fake('local');
        $this->actingAs($user);

        $this->from(route('vendor.setup.index', ['step' => 'primary-contact']))
            ->post(route('vendor.setup.primary-contact.save'))
            ->assertSessionHasErrors(['proof_of_identity', 'proof_of_residential_address']);

        $this->assertNull($user->fresh()->vendor_primary_contact_completed_at);
        $this->assertSame([], Storage::disk('local')->allFiles('vendor-primary-contact-documents/'.$user->id));
    }

    public function test_primary_contact_rejects_unsupported_and_oversized_documents(): void
    {
        $user = $this->verifiedVendor();
        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_agreed_at' => now(),
            'vendor_business_information_completed_at' => now(),
        ])->save();
        Storage::fake('local');

        $this->actingAs($user)
            ->from(route('vendor.setup.index', ['step' => 'primary-contact']))
            ->post(route('vendor.setup.primary-contact.save'), [
                'proof_of_identity' => UploadedFile::fake()->create('identity.exe', 100, 'application/octet-stream'),
                'proof_of_residential_address' => UploadedFile::fake()->create('address.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['proof_of_identity', 'proof_of_residential_address']);

        $this->assertNull($user->fresh()->vendor_primary_contact_completed_at);
        $this->assertSame([], Storage::disk('local')->allFiles('vendor-primary-contact-documents/'.$user->id));
    }

    public function test_vendor_must_accept_the_agreement_and_select_a_supported_country(): void
    {
        $user = $this->verifiedVendor();
        $this->actingAs($user);

        $this->post(route('vendor.onboarding.start'))
            ->assertRedirect(route('vendor.onboarding.agreement', absolute: false));

        $this->from(route('vendor.onboarding.agreement'))
            ->post(route('vendor.onboarding.agree'))
            ->assertSessionHasErrors('agreement');

        $this->post(route('vendor.onboarding.agree'), ['agreement' => '1'])
            ->assertRedirect(route('vendor.onboarding.location', absolute: false));

        $this->from(route('vendor.onboarding.location'))
            ->post(route('vendor.onboarding.location.save'), ['country' => 'Atlantis'])
            ->assertSessionHasErrors('country');

        $this->from(route('vendor.onboarding.location'))
            ->post(route('vendor.onboarding.location.save'), ['country' => ['Ethiopia']])
            ->assertSessionHasErrors('country');

        $this->get(route('vendor.onboarding.location'))->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_onboarding_country' => null,
        ]);
    }

    public function test_vendor_cannot_complete_onboarding_without_all_required_answers(): void
    {
        $user = $this->verifiedVendor();

        $this->actingAs($user)
            ->post(route('vendor.onboarding.complete'))
            ->assertRedirect(route('vendor.onboarding.agreement', absolute: false));

        $this->assertNull($user->fresh()->vendor_onboarding_completed_at);
    }

    public function test_vendor_cannot_select_no_products_with_other_product_types(): void
    {
        $user = $this->verifiedVendor();
        $this->actingAs($user);
        $this->post(route('vendor.onboarding.agree'), ['agreement' => '1']);
        $this->post(route('vendor.onboarding.location.save'), ['country' => 'Ethiopia']);
        $this->post(route('vendor.onboarding.business-type.save'), ['business_type' => 'individual']);

        $this->from(route('vendor.onboarding.product-types'))
            ->post(route('vendor.onboarding.product-types.save'), [
                'product_types' => ['none_yet', 'own_brand'],
            ])
            ->assertSessionHasErrors('product_types');

        $this->from(route('vendor.onboarding.product-types'))
            ->post(route('vendor.onboarding.product-types.save'), ['product_types' => 'own_brand'])
            ->assertSessionHasErrors('product_types');

        $this->get(route('vendor.onboarding.product-types'))->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'vendor_onboarding_product_types' => null,
        ]);
    }

    private function verifiedVendor(): User
    {
        return User::factory()->create([
            'role' => 'vendor',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000005',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function businessInformationPayload(array $overrides = []): array
    {
        return array_replace([
            'company_registration_number' => 'ET-REG-12345',
            'business_name' => 'Habesha Crafts',
            'business_license' => UploadedFile::fake()->create('business-license.pdf', 100, 'application/pdf'),
            'license_shows_registered_address' => 'yes',
            'registered_address_country' => 'Ethiopia',
            'address_line_1' => 'Bole Road, Building 12',
            'address_line_2' => 'Floor 2',
            'city' => 'Addis Ababa',
            'region' => 'Addis Ababa',
            'postal_code' => '1000',
        ], $overrides);
    }
}
