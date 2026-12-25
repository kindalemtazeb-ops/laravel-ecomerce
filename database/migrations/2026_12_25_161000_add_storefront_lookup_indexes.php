<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasIndex('products', 'products_status_stock_category_idx')) {
                $table->index(['status', 'stock', 'category_id'], 'products_status_stock_category_idx');
            }
        });

        Schema::table('categories', function (Blueprint $table): void {
            if (! Schema::hasIndex('categories', 'categories_parent_id_idx')) {
                $table->index('parent_id', 'categories_parent_id_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasIndex('products', 'products_status_stock_category_idx')) {
                $table->dropIndex('products_status_stock_category_idx');
            }
        });

        Schema::table('categories', function (Blueprint $table): void {
            if (Schema::hasIndex('categories', 'categories_parent_id_idx')) {
                $table->dropIndex('categories_parent_id_idx');
            }
        });
    }
};
