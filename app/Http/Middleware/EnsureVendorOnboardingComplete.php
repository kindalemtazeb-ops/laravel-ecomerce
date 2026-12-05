<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorOnboardingComplete
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->role !== 'vendor') {
            return $next($request);
        }

        // Vendors with an existing seller profile predate this wizard and remain eligible.
        if ($user->vendor_onboarding_completed_at || Vendor::where('user_id', $user->id)->exists()) {
            if ($user->vendor_onboarding_completed_at && ! $user->vendor_business_information_completed_at) {
                return redirect()->route('vendor.setup.index', ['step' => 'business-information']);
            }

            if ($user->vendor_onboarding_completed_at && ! $user->vendor_primary_contact_completed_at) {
                return redirect()->route('vendor.setup.index', ['step' => 'primary-contact']);
            }

            return $next($request);
        }

        return redirect()->route('vendor.onboarding.welcome');
    }
}
