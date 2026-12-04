<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CATEGORIES = [
        ['name' => 'Computers & Laptops', 'slug' => 'computers-laptops'],
        ['name' => 'Mobile & Accessories', 'slug' => 'mobile-accessories'],
        ['name' => "Men's Fashion", 'slug' => 'mens-fashion'],
        ['name' => "Women's Fashion", 'slug' => 'womens-fashion'],
        ['name' => 'Kids & Baby', 'slug' => 'kids-baby'],
        ['name' => 'Beauty & Personal Care', 'slug' => 'beauty-personal-care'],
        ['name' => 'Home & Kitchen', 'slug' => 'home-kitchen'],
        ['name' => 'Kitchen Appliances', 'slug' => 'kitchen-appliances'],
        ['name' => 'Books & Stationery', 'slug' => 'books-stationery'],
        ['name' => 'Sports & Outdoors', 'slug' => 'sports-outdoors'],
        ['name' => 'Health & Household', 'slug' => 'health-household'],
        ['name' => 'Local Crafts & Habesha Attire', 'slug' => 'local-crafts-habesha-attire'],
        ['name' => 'Tools & Home Improvement', 'slug' => 'tools-home-improvement'],
        ['name' => 'Deals', 'slug' => 'deals'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $categories = array_map(static function (array $category) use ($now): array {
            return [
                ...$category,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, self::CATEGORIES);

        DB::table('categories')->insertOrIgnore($categories);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('categories')
            ->whereIn('slug', array_column(self::CATEGORIES, 'slug'))
            ->whereNotIn(
                'id',
                DB::table('products')->whereNotNull('category_id')->select('category_id'),
            )
            ->delete();
    }
};
