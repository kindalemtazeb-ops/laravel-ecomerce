<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'phone_e164')) {
                $table->string('phone_e164', 24)->nullable()->after('transaction_id');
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
        Schema::table('vendors', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('vendors', 'phone_e164') ? 'phone_e164' : null,
                Schema::hasColumn('vendors', 'country_code') ? 'country_code' : null,
                Schema::hasColumn('vendors', 'verification_method') ? 'verification_method' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
