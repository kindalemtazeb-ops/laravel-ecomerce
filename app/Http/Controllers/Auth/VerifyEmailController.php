<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $redirect = $this->sanitizeRedirect($request->query('redirect'));

        if ($request->user()->hasVerifiedEmail()) {
            return $redirect !== null
                ? redirect($redirect)
                : redirect()->intended(route('dashboard', absolute: false));
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return $redirect !== null
            ? redirect($redirect)
            : redirect()->intended(route('dashboard', absolute: false));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $user = $request->user();
        $redirect = $this->sanitizeRedirect($request->input('redirect'));

        if ($user->hasVerifiedEmail()) {
            return $redirect !== null
                ? redirect($redirect)
                : redirect()->intended(route('dashboard', absolute: false));
        }

        if (! $user->verifyEmailVerificationCode($validated['code'])) {
            return back()->withErrors([
                'code' => 'The verification code is invalid or has expired. Request a new code and try again.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $target = $redirect !== null
            ? redirect($redirect)
            : redirect()->intended(route('dashboard', absolute: false));

        return $target->with('status', 'email-verified');
    }

    private function sanitizeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect)) {
            return null;
        }

        $trimmed = trim($redirect);

        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/vendor') || str_starts_with($trimmed, '/admin')) {
            return null;
        }

        return $trimmed;
    }
}
