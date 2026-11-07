<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckVendorApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->role === 'vendor') {
            $vendor = Vendor::where('user_id', $user->id)->first();

            if (! $vendor) {
                return redirect()->route('vendor.payment')
                    ->with('error', 'Please submit your vendor payment details before managing products.');
            }

            if ($vendor->status !== 'approved') {
                return redirect()->route('vendor.dashboard')
                    ->with('error', 'Your vendor account is waiting for admin approval.');
            }
        }

        return $next($request);
    }
}
