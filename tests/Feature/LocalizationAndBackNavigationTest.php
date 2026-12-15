<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LocalizationAndBackNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_amharic_locale_translates_navigation_contact_help_profile_and_vendor_register(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->withSession(['locale' => 'am'])
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('ያግኙን')
            ->assertSee('እገዛ')
            ->assertSee('በሀበሻካርት ይሽጡ')
            ->assertSee('ትዕዛዝ ይከታተሉ')
            ->assertSee('ተመለስ');

        $this->withSession(['locale' => 'am'])
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('እገዛ እና ድጋፍ')
            ->assertSee('የድጋፍ መልዕክት ይላኩ')
            ->assertSee('ተመለስ');

        $this->withSession(['locale' => 'am'])
            ->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('የሻጭ መለያዎን ይፍጠሩ')
            ->assertSee('የደህንነት ማረጋገጫ')
            ->assertSee('ተመለስ');

        $this->actingAs($user)
            ->withSession(['locale' => 'am'])
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Customer/Profile')
                ->where('locale', 'am')
                ->where('labels.pageTitle', 'መገለጫ')
                ->where('labels.profileInformation', 'የመገለጫ መረጃ')
                ->where('labels.back', 'ተመለስ')
                ->where('storefront.labels.help', 'እገዛ')
                ->where('storefront.labels.contactUs', 'ያግኙን')
                ->where('storefront.labels.trackOrder', 'ትዕዛዝ ይከታተሉ')
                ->etc());
    }

    public function test_locale_switcher_and_all_supported_locales_provide_core_translations(): void
    {
        foreach (['en', 'am', 'om', 'ti', 'ar'] as $locale) {
            $this->from(route('contact'))
                ->get(route('change.lang', $locale))
                ->assertRedirect(route('contact'));

            $response = $this->get(route('help.index'))->assertOk();

            if ($locale === 'ar') {
                $response->assertSee('dir="rtl"', false);
            } else {
                $response->assertSee('dir="ltr"', false);
            }

            foreach (['Back', 'Help', 'Contact us', 'Track an order', 'Sell on HabeshaCart', 'Profile'] as $key) {
                $translated = __($key, [], $locale);
                $this->assertNotSame('', $translated);

                if ($locale !== 'en') {
                    $this->assertNotSame($key, $translated, "Missing {$locale} translation for [{$key}]");
                }
            }
        }
    }

    public function test_back_button_uses_internal_previous_url_or_falls_back_safely(): void
    {
        $this->from(route('products.index'))
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('href="'.route('products.index').'"', false);

        $this->from('https://evil.example/phish')
            ->get(route('contact'))
            ->assertOk()
            ->assertDontSee('https://evil.example/phish', false)
            ->assertSee('href="'.route('home').'"', false);

        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Customer/Profile')
                ->where('backUrl', route('dashboard'))
                ->etc());
    }
}
