<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'payment_method')) {
                $table->string('payment_method', 32)->nullable()->after('transaction_id');
            }

            if (! Schema::hasColumn('vendors', 'payment_screenshot_path')) {
                $table->string('payment_screenshot_path')->nullable()->after('payment_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('vendors', 'payment_method') ? 'payment_method' : null,
                Schema::hasColumn('vendors', 'payment_screenshot_path') ? 'payment_screenshot_path' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
