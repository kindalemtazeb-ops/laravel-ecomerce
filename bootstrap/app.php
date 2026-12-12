<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CheckVendorApproved;
use App\Http\Middleware\EnsureVendorAccount;
use App\Http\Middleware\EnsureVendorOnboardingComplete;
use App\Http\Middleware\EnsureVendorVerificationComplete;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 👇 ቋንቋዎችን በሁሉም ሪኩዌስት ላይ እንዲያነብ ሚድልዌሩን እንጨምራለን
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
        ]);

        // 👇 አድሚን እና ቬንደር ማጽደቂያ ሚድልዌር አላይሶች
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'vendor.approved' => CheckVendorApproved::class, // 🔒 አዲሱ ሚድልዌር እዚህ ተመዝግቧል
            'vendor.account' => EnsureVendorAccount::class,
            'vendor.onboarding.complete' => EnsureVendorOnboardingComplete::class,
            'vendor.verification.complete' => EnsureVendorVerificationComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
