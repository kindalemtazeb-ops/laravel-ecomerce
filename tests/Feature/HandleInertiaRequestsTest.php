<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HandleInertiaRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_inertia_pages_receive_safe_shared_user_cart_locale_and_flash_data(): void
    {
        $user = User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.test',
            'role' => 'customer',
        ]);

        $this->registerInertiaTestRoute();

        $response = $this->actingAs($user)
            ->withSession([
                'cart' => [
                    1 => ['quantity' => 2],
                    2 => ['quantity' => '3'],
                    3 => ['quantity' => 'invalid'],
                    4 => ['quantity' => -1],
                ],
                'locale' => 'am',
                'success' => 'Saved successfully.',
                'error' => 'The action failed.',
                'status' => 'verification-code-sent',
            ])
            ->get('/_test/inertia');

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Test/Example', false)
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Test Customer',
                'email' => 'customer@example.test',
                'role' => 'customer',
            ])
            ->where('cartCount', 5)
            ->where('locale', 'am')
            ->where('flash.success', 'Saved successfully.')
            ->where('flash.error', 'The action failed.')
            ->where('flash.status', 'verification-code-sent')
            ->where('dashboard.title', 'HabeshaCart workspace')
            ->where('dashboard.links.0.url', route('dashboard'))
            ->etc());
    }

    public function test_inertia_guest_data_ignores_invalid_session_values(): void
    {
        $this->registerInertiaTestRoute();

        $response = $this->withSession([
            'cart' => 'invalid',
            'locale' => 'unsupported',
            'success' => ['sensitive' => 'value'],
        ])->get('/_test/inertia');

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Test/Example', false)
            ->where('auth.user', null)
            ->where('cartCount', 0)
            ->where('locale', 'en')
            ->where('flash.success', null)
            ->where('flash.error', null)
            ->etc());
    }

    public function test_inertia_pages_receive_localized_storefront_navigation_data(): void
    {
        $category = Category::create([
            'name' => 'Clothing',
            'slug' => 'clothing',
        ]);
        Category::create([
            'name' => 'Shoes',
            'slug' => 'shoes',
            'parent_id' => $category->id,
        ]);

        $this->registerInertiaTestRoute();

        $this->get('/_test/inertia')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Test/Example', false)
                ->where('storefront.categoryTree', static function (Collection $tree): bool {
                    $clothing = collect($tree)->firstWhere('slug', 'clothing');

                    return $clothing === [
                        'slug' => 'clothing',
                        'name' => 'Clothing',
                        'url' => route('products.index', ['category' => 'clothing']),
                        'children' => [
                            [
                                'slug' => 'shoes',
                                'name' => 'Shoes',
                                'url' => route('products.index', [
                                    'category' => 'clothing',
                                    'subcategory' => 'shoes',
                                ]),
                            ],
                        ],
                    ];
                })
                ->where('storefront.locales.am', 'አማርኛ')
                ->where('storefront.languageUrls.am', route('change.lang', 'am'))
                ->where('storefront.links.cart', route('cart.index'))
                ->where('storefront.labels.shopByCategory', 'Shop by category')
                ->etc());
    }

    public function test_existing_blade_routes_continue_to_render_views(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertViewIs('pages.about');
    }

    private function registerInertiaTestRoute(): void
    {
        Route::middleware('web')->get('/_test/inertia', fn () => Inertia::render('Test/Example'));
    }
}
