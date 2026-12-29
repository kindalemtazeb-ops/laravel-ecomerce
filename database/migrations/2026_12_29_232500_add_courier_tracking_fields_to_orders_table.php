<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'carrier_name')) {
                $table->string('carrier_name', 120)->nullable()->after('current_location');
            }
            if (! Schema::hasColumn('orders', 'carrier_tracking_code')) {
                $table->string('carrier_tracking_code', 120)->nullable()->index()->after('carrier_name');
            }
            if (! Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('carrier_tracking_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('orders', 'carrier_name') ? 'carrier_name' : null,
                Schema::hasColumn('orders', 'carrier_tracking_code') ? 'carrier_tracking_code' : null,
                Schema::hasColumn('orders', 'delivered_at') ? 'delivered_at' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
