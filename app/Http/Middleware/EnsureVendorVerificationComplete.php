<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorVerificationComplete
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

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if (! $user->two_factor_verified) {
            return redirect()->route('vendor.verification.two-factor');
        }

        return $next($request);
    }
}
