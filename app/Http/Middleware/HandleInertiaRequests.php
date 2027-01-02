<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn (): array => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'role']),
                'tabGrant' => (bool) $request->session()->get('hc_tab_auth_grant', false),
            ],
            'dashboard' => fn (): array => $this->dashboardData($request),
            'cartCount' => fn (): int => $this->cartCount($request),
            'locale' => fn (): string => app()->getLocale(),
            'flash' => fn (): array => [
                'success' => $this->flashMessage($request, 'success'),
                'error' => $this->flashMessage($request, 'error'),
                'status' => $this->flashMessage($request, 'status'),
            ],
            'storefront' => fn (): array => $this->storefrontData($request),
        ];
    }

    /**
     * @return array{
     *     categories: list<array{slug: string, name: string, url: string}>,
     *     categoryTree: list<array{slug: string, name: string, url: string, children: list<array{slug: string, name: string, url: string}>}>,
     *     locales: array<string, string>,
     *     languageUrls: array<string, string>,
     *     links: array<string, string>,
     *     labels: array<string, string>
     * }
     */
    private function storefrontData(Request $request): array
    {
        $locale = app()->getLocale();
        $locales = config('app.supported_locales', []);

        $cachedNav = Cache::remember("storefront_nav_data:{$locale}", 600, function () use ($locales): array {
            $categories = Category::storefrontTree();

            return [
                'categories' => $categories->map(fn (Category $category): array => [
                    'slug' => $category->slug,
                    'name' => __($category->name),
                    'url' => route('products.index', ['category' => $category->slug]),
                ])->values()->all(),
                'categoryTree' => $categories->whereNull('parent_id')->values()->map(
                    fn (Category $category): array => [
                        'slug' => $category->slug,
                        'name' => __($category->name),
                        'url' => route('products.index', ['category' => $category->slug]),
                        'children' => $category->children->map(
                            fn (Category $subcategory): array => [
                                'slug' => $subcategory->slug,
                                'name' => __($subcategory->name),
                                'url' => route('products.index', [
                                    'category' => $category->slug,
                                    'subcategory' => $subcategory->slug,
                                ]),
                            ],
                        )->values()->all(),
                    ],
                )->all(),
                'languageUrls' => collect($locales)->keys()->mapWithKeys(
                    fn (string $loc): array => [$loc => route('change.lang', $loc)],
                )->all(),
            ];
        });

        return [
            'categories' => $cachedNav['categories'],
            'categoryTree' => $cachedNav['categoryTree'],
            'locales' => $locales,
            'languageUrls' => $cachedNav['languageUrls'],
            'links' => [
                'home' => route('home'),
                'shop' => route('products.index'),
                'account' => $request->user() ? route('dashboard') : route('login'),
                'login' => route('login'),
                'orders' => route('orders.index'),
                'trackOrder' => route('track-order.index'),
                'cart' => route('cart.index'),
                'wishlist' => route('wishlist.index'),
                'profile' => route('profile.edit'),
                'logout' => route('logout'),
                'vendorRegister' => route('vendor.register'),
                'about' => route('about'),
                'contact' => route('contact'),
                'help' => route('help.index'),
                'privacy' => route('privacy'),
                'terms' => route('terms'),
            ],
            'labels' => [
                'home' => __('HabeshaCart home'),
                'deliveringAcross' => __('Delivering across'),
                'ethiopia' => __('Ethiopia'),
                'shopByCategory' => __('Shop by category'),
                'allProducts' => __('All products'),
                'searchProducts' => __('Search products'),
                'searchPlaceholder' => __('Search HabeshaCart'),
                'search' => __('Search'),
                'your' => __('Your'),
                'helloSignIn' => __('Hello, sign in'),
                'account' => __('Account'),
                'returns' => __('Returns &'),
                'orders' => __('Orders'),
                'trackOrder' => __('Track an order'),
                'language' => __('Language'),
                'cart' => __('Cart'),
                'popularProducts' => __('Popular products'),
                'contactUs' => __('Contact us'),
                'help' => __('Help'),
                'sellOnHabeshaCart' => __('Sell on HabeshaCart'),
                'aboutUs' => __('About us'),
                'wishlist' => __('Wishlist'),
                'mainNavigation' => __('Main navigation'),
                'closeMenu' => __('Close menu'),
                'featuresAndOffers' => __('HabeshaCart Features & Offers'),
                'todaysDeals' => __("Today's Deals"),
                'shoppingCart' => __('Shopping cart'),
                'helpAndSettings' => __('Help & Settings'),
                'mainMenu' => __('Main menu'),
                'browseAll' => __('Browse all'),
                'signOut' => __('Sign out'),
                'footerTagline' => __('Shop local. Delivered with care.'),
                'footerDescription' => __('A marketplace for discovering trusted local stores and products across Ethiopia.'),
                'shop' => __('Shop'),
                'myOrders' => __('My orders'),
                'signIn' => __('Sign in'),
                'sellWithUs' => __('Sell with us'),
                'becomeSeller' => __('Become a seller'),
                'aboutHabeshaCart' => __('About HabeshaCart'),
                'contactSupport' => __('Contact support'),
                'helpSupport' => __('Help & support'),
                'information' => __('Information'),
                'privacyPolicy' => __('Privacy policy'),
                'termsAndConditions' => __('Terms and conditions'),
                'allRightsReserved' => __('All rights reserved.'),
            ],
        ];
    }

    private function cartCount(Request $request): int
    {
        $cart = $request->session()->get('cart', []);

        if (! is_array($cart)) {
            return 0;
        }

        $cartCount = 0;

        foreach ($cart as $item) {
            if (! is_array($item)) {
                continue;
            }

            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

            if ($quantity !== false && $quantity > 0) {
                $cartCount += $quantity;
            }
        }

        return $cartCount;
    }

    /**
     * @return array{title: string, signOut: string, store: string, links: list<array{label: string, url: string, badge?: int}>}
     */
    private function dashboardData(Request $request): array
    {
        $user = $request->user();
        $isVendorWorkspace = $user?->role === 'vendor' && $request->routeIs('vendor.*');
        $vendorProfile = null;

        if ($isVendorWorkspace) {
            $vendor = $user->vendor()->first();

            if ($vendor) {
                $rawStatus = strtolower(trim((string) $vendor->status));
                $isApproved = $rawStatus === 'approved';
                $isActiveSub = $vendor->hasActiveSubscription();

                $statusLabel = match ($rawStatus) {
                    'approved' => $isActiveSub ? __('Active') : __('Expired'),
                    'suspended' => __('Suspended'),
                    'rejected' => __('Rejected'),
                    default => __('Pending'),
                };

                $vendorProfile = [
                    'shopName' => $vendor->shop_name ?: $user->name,
                    'photoUrl' => $vendor->profilePhotoUrl(),
                    'rawStatus' => $rawStatus,
                    'statusReason' => $vendor->status_reason,
                    'isApproved' => $isApproved,
                    'isSubscriptionActive' => $isActiveSub,
                    'statusLabel' => $statusLabel,
                ];
            }
        }

        $links = match (true) {
            $user?->isAdmin() && $request->routeIs('admin.*') => [
                ['label' => __('Dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('Products'), 'url' => route('admin.products.index')],
                ['label' => __('Categories'), 'url' => route('admin.categories.index')],
                ['label' => __('Orders'), 'url' => route('admin.orders.index')],
                ['label' => __('Vendors'), 'url' => route('admin.vendors.index')],
                [
                    'label' => __('Support messages'),
                    'url' => route('admin.support-messages.index'),
                    'badge' => SupportMessage::query()->where('is_read', false)->count(),
                ],
                ['label' => __('Add another admin'), 'url' => route('admin.admins.create')],
            ],
            $isVendorWorkspace => [
                ['label' => __('Dashboard'), 'url' => route('vendor.dashboard')],
                ['label' => __('Products'), 'url' => route('vendor.products')],
                ['label' => __('Orders'), 'url' => route('vendor.orders.index')],
            ],
            default => [
                ['label' => __('Dashboard'), 'url' => route('dashboard')],
                ['label' => __('My orders'), 'url' => route('orders.index')],
                ['label' => __('Wishlist'), 'url' => route('wishlist.index')],
                ['label' => __('Account settings'), 'url' => route('profile.edit')],
            ],
        };

        return [
            'title' => __('HabeshaCart workspace'),
            'signOut' => __('Sign out'),
            'store' => __('Return to store'),
            'links' => $links,
            'vendorProfile' => $vendorProfile,
        ];
    }

    private function flashMessage(Request $request, string $key): ?string
    {
        $message = $request->session()->get($key);

        return is_string($message) ? $message : null;
    }
}
