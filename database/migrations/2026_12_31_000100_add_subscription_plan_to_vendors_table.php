<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'subscription_plan')) {
                $table->string('subscription_plan', 32)->default('monthly')->after('subscription_status');
            }
            if (! Schema::hasColumn('vendors', 'plan_amount')) {
                $table->unsignedInteger('plan_amount')->nullable()->after('subscription_plan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('vendors', 'subscription_plan') ? 'subscription_plan' : null,
                Schema::hasColumn('vendors', 'plan_amount') ? 'plan_amount' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
