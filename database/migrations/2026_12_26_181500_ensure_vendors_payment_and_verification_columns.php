<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'transaction_id')) {
                $table->string('transaction_id')->nullable()->after('shop_name');
            }

            if (! Schema::hasColumn('vendors', 'payment_method')) {
                $table->string('payment_method', 32)->nullable()->after('transaction_id');
            }

            if (! Schema::hasColumn('vendors', 'payment_screenshot_path')) {
                $table->string('payment_screenshot_path')->nullable()->after('payment_method');
            }

            if (! Schema::hasColumn('vendors', 'phone_e164')) {
                $table->string('phone_e164', 24)->nullable()->after('payment_screenshot_path');
            }

            if (! Schema::hasColumn('vendors', 'country_code')) {
                $table->string('country_code', 10)->nullable()->after('phone_e164');
            }

            if (! Schema::hasColumn('vendors', 'verification_method')) {
                $table->string('verification_method', 32)->nullable()->after('country_code');
            }
        });
    }

    public function down(): void
    {
        // Idempotent safety migration; columns are owned by their original migrations.
    }
};
