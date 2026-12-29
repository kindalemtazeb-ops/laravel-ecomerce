<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login page.
     */
    public function create(Request $request): InertiaResponse
    {
        $redirect = $this->sanitizeRedirect($request->query('redirect'));

        if ($redirect !== null) {
            $request->session()->put('url.intended', url($redirect));
        }

        $failedAttempts = (int) $request->session()->get('login_failed_attempts', 0);
        $securityChallenge = [
            'required' => false,
            'target' => null,
            'starting' => 1,
            'token' => '',
        ];

        if ($failedAttempts >= 2) {
            $targetNumber = filter_var($request->session()->get('login_security_challenge'), FILTER_VALIDATE_INT);

            if ($targetNumber === false || $targetNumber < 1 || $targetNumber > 9) {
                $targetNumber = random_int(1, 9);
                $request->session()->put('login_security_challenge', $targetNumber);
            }

            $startingNumber = random_int(1, 9);
            while ($startingNumber === $targetNumber) {
                $startingNumber = random_int(1, 9);
            }

            $securityChallenge = [
                'required' => true,
                'target' => $targetNumber,
                'starting' => $startingNumber,
                'token' => hash_hmac(
                    'sha256',
                    $targetNumber.'|'.$request->session()->getId(),
                    (string) config('app.key'),
                ),
            ];
        }

        return Inertia::render('Auth/Login', [
            'redirect' => $redirect ?? '',
            'securityChallenge' => $securityChallenge,
            'urls' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('register', $redirect !== null ? ['redirect' => $redirect] : []),
                'forgotPassword' => route('password.request'),
                'googleRedirect' => route('social.redirect', [
                    'provider' => 'google',
                    'intent' => 'customer',
                    'return' => 'login',
                ]),
                'facebookRedirect' => route('social.redirect', [
                    'provider' => 'facebook',
                    'intent' => 'customer',
                    'return' => 'login',
                ]),
                'terms' => route('terms'),
                'privacy' => route('privacy'),
            ],
            'labels' => [
                'pageTitle' => __('Sign in'),
                'welcome' => __('Welcome back to HabeshaCart.'),
                'returnToStore' => __('Return to HabeshaCart'),
                'account' => __('Your marketplace account'),
                'email' => __('Email'),
                'password' => __('Password'),
                'rememberMe' => __('Remember me'),
                'forgotPassword' => __('Forgot your password?'),
                'signIn' => __('Sign in'),
                'orContinueWith' => __('Or continue with'),
                'continueWithGoogle' => __('Continue with Google'),
                'continueWithFacebook' => __('Continue with Facebook'),
                'newToHabeshaCart' => __('New to HabeshaCart?'),
                'createAccount' => __('Create your account'),
                'termsNotice' => __('By continuing, you agree to HabeshaCart’s'),
                'terms' => __('Terms'),
                'and' => __('and'),
                'privacyPolicy' => __('Privacy Policy'),
                'shopTagline' => __('Shop local. Delivered with care.'),
                'language' => __('Language'),
            ],
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user()?->fresh();

        if (! $user) {
            return redirect()->route('login');
        }

        $redirect = $this->sanitizeRedirect($request->input('redirect'));

        if ($redirect !== null && $this->isAllowedRedirectForUser($user, $redirect)) {
            $request->session()->forget('url.intended');

            return redirect($redirect);
        }

        $intendedUrl = (string) $request->session()->get('url.intended', '');
        $intendedPath = parse_url($intendedUrl, PHP_URL_PATH) ?: '';

        if ($user->role === 'vendor') {
            if ($intendedPath !== '' && (str_starts_with($intendedPath, '/checkout') || str_starts_with($intendedPath, '/vendor'))) {
                return redirect()->intended(route('vendor.dashboard', absolute: false));
            }

            $request->session()->forget('url.intended');

            return redirect()->route('vendor.dashboard');
        }

        if ($intendedPath !== '' && ! $this->isAllowedRedirectForUser($user, $intendedPath)) {
            $request->session()->forget('url.intended');

            return redirect()->route('dashboard', absolute: false);
        }

        // ተራ ተጠቃሚ (Customer) ከሆነ ወደ መደበኛው ዳሽቦርድ
        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function isAllowedRedirectForUser(User $user, string $path): bool
    {
        $normalizedPath = '/'.ltrim(parse_url($path, PHP_URL_PATH) ?: $path, '/');

        if ($normalizedPath === '/admin' || str_starts_with($normalizedPath, '/admin/')) {
            return $user->isAdmin();
        }

        if ($normalizedPath === '/vendor' || str_starts_with($normalizedPath, '/vendor/')) {
            return $user->role === 'vendor';
        }

        return true;
    }

    private function sanitizeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect)) {
            return null;
        }

        $trimmed = trim($redirect);

        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $parsed = parse_url($trimmed);
            $host = $parsed['host'] ?? null;
            if (! is_string($host) || $host !== request()->getHost()) {
                return null;
            }
            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';
            $trimmed = $path.$query;
        }

        if (! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        if (str_starts_with($trimmed, '/vendor')) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->forget('url.intended');
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->input('redirect_to') === 'login') {
            return redirect()->route('login')
                ->with('status', __('Please sign in to open this workspace in a new tab or window.'));
        }

        return redirect('/');
    }
}
