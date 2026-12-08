<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEPARTMENT_CATEGORIES = [
        'electronics' => ['computers-laptops', 'mobile-accessories', 'software'],
        'fashion' => ['mens-fashion', 'womens-fashion', 'kids-baby', 'local-crafts-habesha-attire'],
        'home-kitchen' => ['kitchen-appliances', 'tools-home-improvement'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained('categories')
                ->nullOnDelete();
        });

        $now = now();
        DB::table('categories')->insertOrIgnore([
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Fashion',
                'slug' => 'fashion',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $parentIds = DB::table('categories')
            ->whereIn('slug', array_keys(self::DEPARTMENT_CATEGORIES))
            ->pluck('id', 'slug');

        foreach (self::DEPARTMENT_CATEGORIES as $departmentSlug => $subcategorySlugs) {
            $parentId = $parentIds->get($departmentSlug);

            if ($parentId === null) {
                continue;
            }

            DB::table('categories')
                ->whereIn('slug', $subcategorySlugs)
                ->update(['parent_id' => $parentId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
