<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        RateLimiter::for('admin-login', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        // 🚀 ዩዘሩ ሎግኢን ሲያደርግ ሮሉ 'vendor' ከሆነ በቀጥታ ወደ vendor.dashboard እንዲሄድ ማድረግ
        Event::listen(Login::class, function ($event) {
            if ($event->user->role === 'vendor') {
                session(['url.intended' => route('vendor.dashboard')]);
            }
        });

        View::composer('layouts.storefront-header', static function (ViewInstance $view): void {
            $categories = Category::storefrontTree();

            $view->with([
                'storefrontCategories' => $categories,
                'storefrontCategoryTree' => $categories->whereNull('parent_id')->values(),
            ]);
        });
    }
}
