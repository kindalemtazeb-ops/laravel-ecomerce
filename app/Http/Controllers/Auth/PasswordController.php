<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $passwordRule = $user->isAdmin()
            ? Password::min(14)->mixedCase()->numbers()->symbols()
            : Password::defaults();

        $rules = [
            'password' => ['required', $passwordRule, 'confirmed'],
        ];

        if ((bool) $user->has_password) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validateWithBag('updatePassword', $rules);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'has_password' => true,
        ])->save();

        return back()->with('status', 'password-updated');
    }
}
