<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorAccount
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', __('Please login to continue.'));
        }

        if ($user->isAdmin()) {
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route('admin.dashboard')
                ->with('error', __('This section is for vendors only.'));
        }

        if ($user->role !== 'vendor') {
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route('dashboard')
                ->with('error', __('This section is for vendors only.'));
        }

        return $next($request);
    }
}
