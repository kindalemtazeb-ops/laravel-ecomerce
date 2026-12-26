<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminAuthenticatedSessionController extends Controller
{
    /**
     * Display the dedicated administrator sign-in page.
     */
    public function create(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user()?->fresh();

        if ($this->isEligibleAdmin($user)) {
            return redirect()->route('admin.dashboard');
        }

        if ($user && ! app()->environment('local')) {
            abort(404);
        }

        return Inertia::render('Auth/AdminLogin', [
            'urls' => [
                'login' => route('admin.login.store'),
            ],
            'labels' => [
                'pageTitle' => __('Operations Sign In'),
                'eyebrow' => __('Restricted Access'),
                'subtitle' => __('Authorized administrators only.'),
                'email' => __('Email'),
                'password' => __('Password'),
                'signIn' => __('Sign in'),
            ],
        ]);
    }

    /**
     * Handle an incoming administrator authentication request.
     */
    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $existingUser = $request->user()?->fresh();

        if ($this->isEligibleAdmin($existingUser)) {
            return redirect()->route('admin.dashboard');
        }

        if ($existingUser && ! app()->environment('local')) {
            abort(404);
        }

        $request->authenticate();

        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    private function isEligibleAdmin(?User $user): bool
    {
        return $user !== null
            && $user->isAdmin()
            && $user->hasVerifiedEmail()
            && in_array($user->status, [null, '', 'approved', 'active'], true);
    }
}
