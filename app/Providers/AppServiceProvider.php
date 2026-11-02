<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 🚀 ዩዘሩ ሎግኢን ሲያደርግ ሮሉ 'vendor' ከሆነ በቀጥታ ወደ vendor.dashboard እንዲሄድ ማድረግ
        Event::listen(Login::class, function ($event) {
            if ($event->user->role === 'vendor') {
                session(['url.intended' => route('vendor.dashboard')]);
            }
        });
    }
}