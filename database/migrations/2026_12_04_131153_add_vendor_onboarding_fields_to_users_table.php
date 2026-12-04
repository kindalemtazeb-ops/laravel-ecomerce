<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('vendor_onboarding_agreed_at')->nullable();
            $table->string('vendor_onboarding_country', 80)->nullable();
            $table->string('vendor_onboarding_business_type', 40)->nullable();
            $table->json('vendor_onboarding_product_types')->nullable();
            $table->unsignedTinyInteger('vendor_onboarding_step')->default(0);
            $table->timestamp('vendor_onboarding_completed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_onboarding_agreed_at',
                'vendor_onboarding_country',
                'vendor_onboarding_business_type',
                'vendor_onboarding_product_types',
                'vendor_onboarding_step',
                'vendor_onboarding_completed_at',
            ]);
        });
    }
};
