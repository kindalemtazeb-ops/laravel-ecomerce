<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();

        if (
            $user
            && $user->isAdmin()
            && $user->hasVerifiedEmail()
            && in_array($user->status, [null, '', 'approved', 'active'], true)
        ) {
            return $next($request);
        }

        if ($request->user()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'This account does not have admin access. Please sign in with your admin account.');
        }

        return redirect()->route('login')->with('error', 'Please login to continue.');
    }
}
