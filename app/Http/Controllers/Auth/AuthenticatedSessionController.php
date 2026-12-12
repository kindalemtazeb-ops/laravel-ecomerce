<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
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
    public function create(): InertiaResponse
    {
        return Inertia::render('Auth/Login', [
            'urls' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('register'),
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

        // Admin accounts may also own a vendor account, so check admin access first.
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }

        // ተራ ተጠቃሚ (Customer) ከሆነ ወደ መደበኛው ዳሽቦርድ
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
