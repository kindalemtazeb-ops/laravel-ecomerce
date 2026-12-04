<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CATEGORIES = [
        ['name' => 'Automotive', 'slug' => 'automotive'],
        ['name' => 'Baby', 'slug' => 'baby'],
        ['name' => 'Grocery & Ethiopian Spices', 'slug' => 'grocery-ethiopian-spices'],
        ['name' => 'Luggage & Bags', 'slug' => 'luggage-bags'],
        ['name' => 'Office & School Supplies', 'slug' => 'office-school-supplies'],
        ['name' => 'Pet Supplies', 'slug' => 'pet-supplies'],
        ['name' => 'Software', 'slug' => 'software'],
        ['name' => 'Toys & Games', 'slug' => 'toys-games'],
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
