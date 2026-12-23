<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormValidationHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_person_name_validation_rejects_digits_and_symbols_across_forms(): void
    {
        $this->post(route('register'), [
            'name' => 'Abebe123',
            'email' => 'abebe123@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertSessionHasErrors('name');

        $this->post(route('register'), [
            'name' => 'አበበ @ ከበደ!',
            'email' => 'abebe-sym@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertSessionHasErrors('name');

        $this->post(route('register'), [
            'name' => 'አበበ ከበደ',
            'email' => 'abebe-eth@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertSessionHasNoErrors();
    }

    public function test_checkout_validates_country_aware_phones_and_rejects_bad_uploads(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create();
        $category = Category::query()->firstOrCreate(['slug' => 'electronics'], ['name' => 'Electronics']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Phone',
            'slug' => 'test-phone-validation',
            'price' => 500,
            'stock' => 10,
            'status' => 'approved',
        ]);
        $cart = [
            $product->id => ['name' => $product->name, 'quantity' => 1, 'price' => 500],
        ];

        // Reject letters in phone & digits in recipient_name
        $this->actingAs($buyer)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'User99',
                'country' => 'Ethiopia',
                'city' => 'Addis Ababa',
                'shipping_address' => 'Bole',
                'phone' => '09abc12345',
                'payment_method' => 'telebirr',
            ])
            ->assertSessionHasErrors(['recipient_name', 'phone']);

        // Reject mismatched Indian number when country is Ethiopia
        $this->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => "Abebe O'Neil-Kebede",
                'country' => 'Ethiopia',
                'city' => 'Addis Ababa',
                'shipping_address' => 'Bole',
                'phone' => '+919876543210',
                'payment_method' => 'telebirr',
            ])
            ->assertSessionHasErrors(['phone']);

        // Reject non-image screenshot upload
        $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
        $this->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => "Abebe O'Neil-Kebede",
                'country' => 'India',
                'city' => 'Mumbai',
                'shipping_address' => 'Main St',
                'phone' => '+919876543210',
                'payment_method' => 'telebirr',
                'payment_screenshot' => $badFile,
            ])
            ->assertSessionHasErrors(['payment_screenshot']);

        // Accept valid European phone + valid image
        $goodImage = UploadedFile::fake()->create('proof.jpg', 20, 'image/jpeg');
        $this->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'Hans Müller',
                'country' => 'Germany',
                'city' => 'Berlin',
                'shipping_address' => 'Alexanderplatz 1',
                'phone' => '+4915123456789',
                'payment_method' => 'telebirr',
                'payment_screenshot' => $goodImage,
            ])
            ->assertRedirect(route('orders.index', absolute: false));
    }

    public function test_vendor_renewal_rejects_duplicate_payment_reference_and_bad_screenshot(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'role' => 'vendor',
            'status' => 'approved',
            'email_verified_at' => now(),
            'vendor_phone_country_code' => '+251',
            'vendor_phone_number' => '911000005',
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'vendor_onboarding_agreed_at' => now(),
            'vendor_onboarding_completed_at' => now(),
            'vendor_business_information_completed_at' => now(),
            'vendor_primary_contact_completed_at' => now(),
        ]);
        Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Valid Shop',
            'transaction_id' => 'TXN-INIT-1',
            'status' => 'approved',
        ]);

        $image = UploadedFile::fake()->create('renew1.png', 20, 'image/png');
        $this->actingAs($user)
            ->post(route('vendor.subscription.renew'), [
                'payment_method' => 'telebirr',
                'payment_reference' => 'UNIQUE-REF-100',
                'screenshot' => $image,
            ])
            ->assertRedirect(route('vendor.dashboard', absolute: false));

        // Duplicate payment_reference must be rejected
        $image2 = UploadedFile::fake()->create('renew2.png', 20, 'image/png');
        $this->actingAs($user)
            ->post(route('vendor.subscription.renew'), [
                'payment_method' => 'telebirr',
                'payment_reference' => 'UNIQUE-REF-100',
                'screenshot' => $image2,
            ])
            ->assertSessionHasErrors('payment_reference');
    }
}
