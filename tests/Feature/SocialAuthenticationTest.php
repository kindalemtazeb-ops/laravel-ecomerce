<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SocialAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfigured_local_vendor_social_sign_in_uses_demo_account_and_preserves_verification(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->clearCredentials('google');

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'vendor',
            'return' => 'vendor.register',
        ]))
            ->assertRedirect(route('social.local', 'google'));

        $this->get(route('social.local', 'google'))
            ->assertOk()
            ->assertSee('Local Test Account')
            ->assertSee('Seller accounts still need to complete phone verification');

        $response = $this->post(route('social.local.create', 'google'), [
            '_token' => csrf_token(),
            'name' => 'Local Seller',
            'email' => 'seller@example.test',
        ]);
        $response->assertRedirect(route('vendor.verification.phone'));

        $user = User::where('email', 'seller@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('vendor', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->vendor_phone_verified_at);
        $this->assertFalse((bool) $user->two_factor_verified);
    }

    public function test_local_demo_account_rejects_invalid_input_without_creating_a_user(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->clearCredentials('facebook');

        $this->withSession([
            'social_auth_intent' => 'customer',
            'social_auth_return_route' => 'register',
        ])->post(route('social.local.create', 'facebook'), [
            '_token' => csrf_token(),
            'name' => '',
            'email' => 'not-an-email',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_unconfigured_social_provider_returns_to_the_originating_page_outside_local_environment(): void
    {
        $this->clearCredentials('google');

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'vendor',
            'return' => 'vendor.register',
        ]))
            ->assertRedirect(route('vendor.register'))
            ->assertSessionHas('error', 'Google sign-in is not configured. Please use email and password or contact the site administrator.');

        $this->get(route('social.local', 'google'))->assertNotFound();
    }

    public function test_placeholder_credentials_use_the_local_demo_instead_of_provider_redirect(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        Config::set('services.google.client_id', 'your-google-client-id');
        Config::set('services.google.client_secret', 'replace-with-your-google-client-secret');

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'customer',
            'return' => 'register',
        ]))
            ->assertRedirect(route('social.local', 'google'));
    }

    public function test_local_provider_click_offers_demo_before_external_oauth_when_credentials_are_present(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->configureProvider('google');
        Socialite::fake('google', SocialiteUser::fake());

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'vendor',
            'return' => 'vendor.register',
        ]))
            ->assertRedirect(route('social.local', 'google'));

        $this->get(route('social.local', 'google'))
            ->assertOk()
            ->assertSee(str_replace('&', '&amp;', route('social.redirect', [
                'provider' => 'google',
                'intent' => 'vendor',
                'return' => 'vendor.register',
                'use_provider' => '1',
            ])), false)
            ->assertSee('Local Test Account');

        $this->post(route('social.local.create', 'google'), [
            '_token' => csrf_token(),
            'name' => 'Configured Local Seller',
            'email' => 'configured-local-seller@example.test',
        ])->assertRedirect(route('vendor.verification.phone'));

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'vendor',
            'return' => 'vendor.register',
            'use_provider' => '1',
        ]))->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_facebook_local_provider_click_offers_demo_before_external_oauth(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->configureProvider('facebook');
        Socialite::fake('facebook', SocialiteUser::fake());

        $this->get(route('social.redirect', [
            'provider' => 'facebook',
            'intent' => 'customer',
            'return' => 'login',
        ]))->assertRedirect(route('social.local', 'facebook'));

        $this->get(route('social.redirect', [
            'provider' => 'facebook',
            'intent' => 'customer',
            'return' => 'login',
            'use_provider' => '1',
        ]))->assertRedirect('https://socialite.fake/facebook/authorize');
    }

    public function test_google_credentials_start_socialite_and_vendor_callback_sets_vendor_role(): void
    {
        $this->configureProvider('google');
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-user-42',
            'name' => 'Google Seller',
            'email' => 'seller@example.test',
        ]));

        $this->get(route('social.redirect', [
            'provider' => 'google',
            'intent' => 'vendor',
            'return' => 'vendor.register',
        ]))->assertRedirect('https://socialite.fake/google/authorize');

        $response = $this->withSession([
            'social_auth_intent' => 'vendor',
            'social_auth_return_route' => 'vendor.register',
        ])->get(route('social.callback', 'google'));

        $user = User::where('email', 'seller@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('vendor', $user->role);
        $this->assertSame('google', $user->provider_name);
        $this->assertSame('google-user-42', $user->provider_id);
        $response->assertRedirect(route('vendor.verification.phone'));
    }

    public function test_facebook_callback_signs_in_customer_without_changing_provider_configuration(): void
    {
        $this->configureProvider('facebook');
        Socialite::fake('facebook', SocialiteUser::fake([
            'id' => 'facebook-user-17',
            'name' => 'Facebook Customer',
            'email' => 'customer@example.test',
        ]));

        $response = $this->get(route('social.callback', 'facebook'));

        $user = User::where('email', 'customer@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('customer', $user->role);
        $this->assertSame('facebook', $user->provider_name);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_vendor_social_sign_in_does_not_demote_an_admin_account(): void
    {
        $this->configureProvider('google');
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'admin-google-id',
            'email' => 'admin@example.test',
        ]));
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => 'admin',
        ]);

        $this->withSession([
            'social_auth_intent' => 'vendor',
            'social_auth_return_route' => 'vendor.register',
        ])->get(route('social.callback', 'google'));

        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_vendor_social_intent_converts_an_existing_customer_without_replacing_password(): void
    {
        $this->configureProvider('google');
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'existing-customer-google-id',
            'email' => 'existing@example.test',
        ]));
        $customer = User::factory()->create([
            'email' => 'existing@example.test',
            'role' => 'customer',
        ]);
        $originalPassword = $customer->password;

        $this->withSession([
            'social_auth_intent' => 'vendor',
            'social_auth_return_route' => 'vendor.register',
        ])->get(route('social.callback', 'google'));

        $customer->refresh();

        $this->assertSame('vendor', $customer->role);
        $this->assertSame($originalPassword, $customer->password);
    }

    public function test_local_social_page_uses_complete_translations_for_supported_languages(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->clearCredentials('google');

        $locales = ['en', 'am', 'om', 'ti', 'ar'];
        $commonCopy = [
            'HabeshaCart',
            'HabeshaCart home',
            'Your marketplace account',
            'Sign in or create an account to continue shopping.',
            'By continuing, you agree to HabeshaCart’s',
            'Terms',
            'and',
            'Privacy Policy',
            'Shop local. Delivered with care.',
            'Language',
            'Local development',
            'Continue with :provider (Local Test Account)',
            'Name',
            'Enter your name',
            'Email address',
            'Enter your email address',
            'Back to previous page',
        ];

        foreach ($locales as $locale) {
            $response = $this->withSession(['locale' => $locale])
                ->get(route('social.local', 'google'));

            $response->assertOk();
            $this->assertVisibleTranslations($response, $locale, [
                ...$commonCopy,
                'OAuth credentials are not configured. This local-only form creates or signs in to a HabeshaCart test account; it does not contact :provider.',
            ]);
        }

        $this->configureProvider('google');

        foreach ($locales as $locale) {
            $response = $this->withSession([
                'locale' => $locale,
                'social_auth_intent' => 'vendor',
            ])->get(route('social.local', 'google'));

            $response->assertOk();
            $this->assertVisibleTranslations($response, $locale, [
                ...$commonCopy,
                'Choose a local test account below, or continue to :provider if your OAuth credentials are valid.',
                'Continue to :provider',
                'Seller accounts still need to complete phone verification, 2-step verification, and seller setup.',
            ]);
        }
    }

    public function test_local_social_validation_messages_are_translated_for_supported_languages(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        foreach (['en', 'am', 'om', 'ti', 'ar'] as $locale) {
            $response = $this->from(route('social.local', 'google'))
                ->withSession(['locale' => $locale])
                ->followingRedirects()
                ->post(route('social.local.create', 'google'), [
                    '_token' => csrf_token(),
                    'name' => ['invalid'],
                    'email' => ['invalid'],
                ]);

            $response->assertOk()
                ->assertSee(__('The name must be a string.', [], $locale))
                ->assertSee(__('The email address must be a string.', [], $locale));
        }
    }

    public function test_arabic_local_social_required_messages_are_translated(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $this->withSession(['locale' => 'ar'])
            ->post(route('social.local.create', 'google'), [
                '_token' => csrf_token(),
                'name' => '',
                'email' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'name' => 'حقل الاسم مطلوب.',
                'email' => 'حقل عنوان البريد الإلكتروني مطلوب.',
            ]);
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function assertVisibleTranslations(
        TestResponse $response,
        string $locale,
        array $keys,
    ): void {
        foreach ($keys as $key) {
            $translatedText = __($key, ['provider' => 'Google'], $locale);

            if ($locale !== 'en' && $key !== 'HabeshaCart') {
                $this->assertNotSame(str_replace(':provider', 'Google', $key), $translatedText);
            }

            $response->assertSee($translatedText);
        }
    }

    private function configureProvider(string $provider): void
    {
        Config::set("services.{$provider}.client_id", $provider === 'google'
            ? '123456.apps.googleusercontent.com'
            : '123456789');
        Config::set("services.{$provider}.client_secret", 'a-realistic-secret-value');
        Config::set("services.{$provider}.redirect", "http://127.0.0.1:8000/auth/{$provider}/callback");
    }

    private function clearCredentials(string $provider): void
    {
        Config::set("services.{$provider}.client_id", null);
        Config::set("services.{$provider}.client_secret", null);
    }
}
