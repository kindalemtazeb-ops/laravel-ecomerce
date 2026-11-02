<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // 🚀 1. ቬንዶር ከሆነ በቀጥታ ወደ ቬንዶር ዳሽቦርድ መምራት
        if ($user->role === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }

        // 🚀 2. አድሚን ከሆነ ወደ አድሚን ዳሽቦርድ መምራት (ራውት ካለህ)
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard'); 
        }

        // 🚀 3. ተራ ተጠቃሚ (Customer) ከሆነ ወደ መደበኛው ዳሽቦርድ
        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}