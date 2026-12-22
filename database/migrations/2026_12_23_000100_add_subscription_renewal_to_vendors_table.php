<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->string('subscription_status', 32)->default('active')->after('status');
            $table->unsignedInteger('subscription_amount_etb')->default(500)->after('subscription_expires_at');
        });

        Schema::create('vendor_subscription_renewals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_etb')->default(500);
            $table->string('payment_method', 40)->default('telebirr');
            $table->string('payment_reference', 120)->nullable();
            $table->string('screenshot_path', 255);
            $table->string('status', 32)->default('pending');
            $table->string('rejection_reason', 500)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_subscription_renewals');

        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn(['subscription_status', 'subscription_amount_etb']);
        });
    }
};
