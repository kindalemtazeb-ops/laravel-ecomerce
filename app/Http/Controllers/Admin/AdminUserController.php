<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminUserController extends Controller
{
    public function create(): InertiaResponse
    {
        $admins = User::query()
            ->where(function ($query): void {
                $query->whereRaw('LOWER(role) = ?', ['admin'])
                    ->orWhere('is_admin', true);
            })
            ->latest('id')
            ->get(['id', 'name', 'email', 'email_verified_at', 'created_at'])
            ->map(static fn (User $admin): array => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'verified' => $admin->hasVerifiedEmail(),
                'createdAt' => $admin->created_at?->format('M d, Y') ?? '',
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Admins/Create', [
            'admins' => $admins,
            'storeUrl' => route('admin.admins.store'),
            'dashboardUrl' => route('admin.dashboard'),
            'labels' => [
                'pageTitle' => __('Add another admin'),
                'subtitle' => __('Create a verified administrator account directly without OTP or email confirmation.'),
                'formTitle' => __('New administrator details'),
                'name' => __('Full name'),
                'email' => __('Email address'),
                'password' => __('Password'),
                'passwordConfirmation' => __('Confirm password'),
                'passwordHint' => __('Minimum 14 characters, including uppercase, lowercase, numbers, and symbols.'),
                'submit' => __('Create admin account'),
                'backToDashboard' => __('Admin dashboard'),
                'existingAdminsTitle' => __('Administrator accounts'),
                'verified' => __('Verified'),
                'unverified' => __('Unverified'),
                'addedOn' => __('Added'),
            ],
        ]);
    }

    public function store(StoreAdminRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $admin = new User;
        $admin->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'status' => 'approved',
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        return redirect()
            ->route('admin.admins.create')
            ->with('success', __('Admin account created and verified for :email.', ['email' => $admin->email]));
    }
}
