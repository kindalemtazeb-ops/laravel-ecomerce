<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vendor_subscription_renewals')) {
            return;
        }

        Schema::table('vendor_subscription_renewals', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendor_subscription_renewals', 'subscription_plan')) {
                $table->string('subscription_plan', 32)->nullable()->after('vendor_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vendor_subscription_renewals')) {
            return;
        }

        Schema::table('vendor_subscription_renewals', function (Blueprint $table): void {
            if (Schema::hasColumn('vendor_subscription_renewals', 'subscription_plan')) {
                $table->dropColumn('subscription_plan');
            }
        });
    }
};

