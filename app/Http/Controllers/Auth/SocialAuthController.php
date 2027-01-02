<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $intent = $this->queryIntent($request);
        $returnRoute = $this->queryReturnRoute($request, $intent);
        $this->storeFlow($request, $intent, $returnRoute);

        $hasCredentials = $this->providerHasCredentials($provider);

        if (! $hasCredentials) {
            if (app()->environment('local')) {
                return redirect()->route('social.local', ['provider' => $provider]);
            }

            return $this->authenticationFailure(
                $request,
                ucfirst($provider).' sign-in is not configured. Please use email and password or contact the site administrator.',
            );
        }

        $driver = Socialite::driver($provider);

        if ($provider === 'facebook') {
            $driver->scopes(['email']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        if ($request->query('error')) {
            return $this->authenticationFailure(
                $request,
                ucfirst($provider).' sign-in was cancelled or declined.',
            );
        }

        if (! $this->providerHasCredentials($provider)) {
            if (app()->environment('local')) {
                return redirect()->route('social.local', ['provider' => $provider]);
            }

            return $this->authenticationFailure(
                $request,
                ucfirst($provider).' sign-in is not configured. Please use email and password or contact the site administrator.',
            );
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (InvalidStateException $exception) {
            Log::warning('Social OAuth invalid state during callback.', [
                'provider' => $provider,
                'has_state' => $request->has('state'),
                'has_code' => $request->has('code'),
            ]);

            return $this->authenticationFailure(
                $request,
                __(ucfirst($provider).' sign-in session expired or state did not match. Please try again.'),
            );
        } catch (GuzzleException|\InvalidArgumentException|\Throwable $exception) {
            Log::warning('Social OAuth callback failed.', [
                'provider' => $provider,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            report($exception);

            return $this->authenticationFailure(
                $request,
                __(ucfirst($provider).' sign-in could not be completed. Please check the provider configuration and try again.'),
            );
        }

        $email = $socialUser->getEmail();
        $providerId = $socialUser->getId();

        if (! is_string($email) || trim($email) === '' || ! is_string($providerId) || trim($providerId) === '') {
            return $this->authenticationFailure(
                $request,
                'A verified email address is required to continue with '.ucfirst($provider).'.',
            );
        }

        $intent = $this->sessionIntent($request);
        $normalizedEmail = strtolower(trim($email));
        $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        $isNewUser = false;

        if (! $user) {
            $isNewUser = true;
            $attributes = [
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
                'email' => $normalizedEmail,
                'password' => Str::random(40),
                'role' => $intent === 'vendor' ? 'vendor' : 'customer',
            ];

            if ($intent === 'vendor') {
                $attributes['status'] = 'pending';
            }

            $user = User::create($attributes);
        }

        if ($user->isAdmin()) {
            return $this->authenticationFailure(
                $request,
                __('Unable to sign in with this provider.'),
            );
        }

        $socialAttributes = [
            'provider_name' => $user->provider_name ?: $provider,
            'provider_id' => $user->provider_id ?: $providerId,
            'avatar' => $socialUser->getAvatar() ?: $user->avatar,
            'email_verified_at' => $user->email_verified_at ?: now(),
        ];

        if ($isNewUser) {
            $socialAttributes['has_password'] = false;
        }

        $wasVendor = $user->role === 'vendor';

        if ($intent === 'vendor') {
            $socialAttributes['role'] = 'vendor';

            if (! $wasVendor && $user->status !== 'approved') {
                $socialAttributes['status'] = 'pending';
            }
        } elseif (! $user->role) {
            $socialAttributes['role'] = 'customer';
        }

        $user->forceFill($socialAttributes)->save();

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->grantWorkspaceTabAndClearStaleIntended($request);
        $this->clearFlow($request);

        return $this->redirectAfterAuthentication($user);
    }

    public function showLocalAccountForm(Request $request, string $provider): View|RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        abort_unless(app()->environment('local') && ! $this->providerHasCredentials($provider), 404);

        $intent = $this->sessionIntent($request);
        $returnRoute = $this->sessionReturnRoute($request, $intent);
        $this->storeFlow($request, $intent, $returnRoute);

        return view('auth.social-local', [
            'provider' => $provider,
            'providerLabel' => ucfirst($provider),
            'intent' => $intent,
            'returnRoute' => $returnRoute,
            'providerConfigured' => false,
        ]);
    }

    public function createLocalAccount(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        abort_unless(app()->environment('local') && ! $this->providerHasCredentials($provider), 404);

        $intent = $this->sessionIntent($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'name.required' => __('The name field is required.'),
            'name.string' => __('The name must be a string.'),
            'name.max' => __('The name may not be greater than 255 characters.'),
            'email.required' => __('The email address field is required.'),
            'email.string' => __('The email address must be a string.'),
            'email.email' => __('The email address must be a valid email address.'),
            'email.max' => __('The email address may not be greater than 255 characters.'),
        ]);
        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $isNewUser = false;

        if (! $user) {
            $isNewUser = true;
            $attributes = [
                'name' => $validated['name'],
                'email' => $email,
                'password' => Str::random(40),
                'role' => $intent === 'vendor' ? 'vendor' : 'customer',
            ];

            if ($intent === 'vendor') {
                $attributes['status'] = 'pending';
            }

            $user = User::create($attributes);
        }

        if ($user->isAdmin()) {
            return $this->authenticationFailure(
                $request,
                __('Unable to sign in with this provider.'),
            );
        }

        $attributes = ['email_verified_at' => $user->email_verified_at ?: now()];

        if ($isNewUser) {
            $attributes['has_password'] = false;
        }

        $wasVendor = $user->role === 'vendor';

        if ($intent === 'vendor') {
            $attributes['role'] = 'vendor';

            if (! $wasVendor && $user->status !== 'approved') {
                $attributes['status'] = 'pending';
            }
        } elseif (! $user->role) {
            $attributes['role'] = 'customer';
        }

        $user->forceFill($attributes)->save();

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->grantWorkspaceTabAndClearStaleIntended($request);
        $this->clearFlow($request);

        return $this->redirectAfterAuthentication($user);
    }

    private function providerHasCredentials(string $provider): bool
    {
        $clientId = config("services.{$provider}.client_id");
        $clientSecret = config("services.{$provider}.client_secret");

        return $this->isRealCredential($clientId) && $this->isRealCredential($clientSecret);
    }

    private function isRealCredential(mixed $value): bool
    {
        if (! is_string($value) || trim($value) === '') {
            return false;
        }

        return preg_match('/^(?:your(?:[\s_-]|$)|replace[\s_-]?(?:me|with)|change[\s_-]?me|insert[\s_-]|placeholder$|example$|dummy$|fake$|test$|none$|null$)/i', trim($value)) !== 1;
    }

    private function queryIntent(Request $request): string
    {
        return $request->query('intent') === 'vendor' ? 'vendor' : 'customer';
    }

    private function queryReturnRoute(Request $request, string $intent): string
    {
        $default = $intent === 'vendor' ? 'vendor.register' : 'login';
        $allowedRoutes = ['vendor.register', 'login', 'register', 'dashboard', 'home'];
        $returnRoute = $request->query('return');

        return is_string($returnRoute) && in_array($returnRoute, $allowedRoutes, true)
            ? $returnRoute
            : $default;
    }

    private function sessionIntent(Request $request): string
    {
        return $request->session()->get('social_auth_intent') === 'vendor' ? 'vendor' : 'customer';
    }

    private function sessionReturnRoute(Request $request, string $intent): string
    {
        $default = $intent === 'vendor' ? 'vendor.register' : 'login';
        $allowedRoutes = ['vendor.register', 'login', 'register', 'dashboard', 'home'];
        $returnRoute = $request->session()->get('social_auth_return_route');

        return is_string($returnRoute) && in_array($returnRoute, $allowedRoutes, true)
            ? $returnRoute
            : $default;
    }

    private function storeFlow(Request $request, string $intent, string $returnRoute): void
    {
        $request->session()->put([
            'social_auth_intent' => $intent,
            'social_auth_return_route' => $returnRoute,
        ]);
    }

    private function clearFlow(Request $request): void
    {
        $request->session()->forget(['social_auth_intent', 'social_auth_return_route']);
    }

    private function authenticationFailure(Request $request, string $message): RedirectResponse
    {
        $intent = $this->sessionIntent($request);
        $returnRoute = $this->sessionReturnRoute($request, $intent);
        $this->clearFlow($request);

        return redirect()->route($returnRoute)->with('error', $message);
    }

    private function grantWorkspaceTabAndClearStaleIntended(Request $request): void
    {
        $request->session()->flash('hc_tab_auth_grant', true);

        $intended = $request->session()->get('url.intended');
        if (is_string($intended) && Str::contains($intended, ['/login', '/register', '/auth/'])) {
            $request->session()->forget('url.intended');
        }
    }

    private function redirectAfterAuthentication(User $user): RedirectResponse
    {
        if ($user->role !== 'vendor') {
            return redirect()->intended(route('home'));
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        $hasVendorProfile = Vendor::where('user_id', $user->id)->exists();

        if (! $user->vendor_onboarding_completed_at && ! $hasVendorProfile) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        if ($user->vendor_onboarding_completed_at && ! $user->vendor_business_information_completed_at) {
            return redirect()->route('vendor.setup.index', ['step' => 'business-information']);
        }

        if ($user->vendor_onboarding_completed_at && ! $user->vendor_primary_contact_completed_at) {
            return redirect()->route('vendor.setup.index', ['step' => 'primary-contact']);
        }

        if ($hasVendorProfile) {
            return redirect()->route('vendor.dashboard');
        }

        return redirect()->route('vendor.payment');
    }
}
