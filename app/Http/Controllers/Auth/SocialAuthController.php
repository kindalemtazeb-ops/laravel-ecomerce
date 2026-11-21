<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', ucfirst($provider) . ' login failed. Please try again.');
        }

        if (! $socialUser->getEmail()) {
            return redirect()->route('login')->with('error', 'Email permission is required to continue with ' . ucfirst($provider) . '.');
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if (! $user) {
            $user = User::create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
                'email' => $socialUser->getEmail(),
                'password' => Str::random(24),
                'provider_name' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]);
        } else {
            $user->update([
                'provider_name' => $user->provider_name ?: $provider,
                'provider_id' => $user->provider_id ?: $socialUser->getId(),
                'avatar' => $socialUser->getAvatar() ?: $user->avatar,
            ]);
        }

        Auth::login($user, true);

        return redirect()->intended('/')->with('success', 'በተሳካ ሁኔታ ገብተዋል! ✅');
    }
}