<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): InertiaResponse
    {
        return Inertia::render('Customer/Profile', [
            'user' => $request->user()->only(['id', 'name', 'email', 'email_verified_at']),
            'profileUrl' => route('profile.update'),
            'passwordUrl' => route('password.update'),
            'deleteUrl' => route('profile.destroy'),
            'verificationUrl' => route('verification.send'),
            'backUrl' => route('dashboard'),
            'labels' => [
                'pageTitle' => __('Profile'),
                'back' => __('Back'),
                'profileInformation' => __('Profile Information'),
                'profileDescription' => __("Update your account's profile information and email address."),
                'name' => __('Name'),
                'email' => __('Email'),
                'save' => __('Save'),
                'saved' => __('Saved.'),
                'passwordTitle' => __('Update Password'),
                'passwordDescription' => __('Ensure your account is using a long, random password to stay secure.'),
                'currentPassword' => __('Current Password'),
                'newPassword' => __('New Password'),
                'confirmPassword' => __('Confirm Password'),
                'deleteTitle' => __('Delete Account'),
                'deleteDescription' => __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.'),
                'deleteWarning' => __('Before deleting your account, please download any data or information that you wish to retain.'),
                'deletePrompt' => __('Are you sure you want to delete your account?'),
                'deleteConfirm' => __('Delete Account'),
                'cancel' => __('Cancel'),
                'password' => __('Password'),
                'profileUpdated' => __('Profile information updated successfully.'),
                'emailUnverified' => __('Your email address is unverified.'),
                'resendVerification' => __('Click here to re-send the verification email.'),
                'verificationSent' => __('A new verification link has been sent to your email address.'),
                'account' => __('Account settings'),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
