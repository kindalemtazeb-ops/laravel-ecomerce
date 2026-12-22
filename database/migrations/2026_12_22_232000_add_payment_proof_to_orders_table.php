<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('recipient_name', 120)->nullable()->after('user_id');
            $table->string('country', 80)->nullable()->after('recipient_name');
            $table->string('city', 100)->nullable()->after('country');
            $table->string('payment_screenshot', 255)->nullable()->after('transaction_id');
            $table->string('payment_rejection_reason', 500)->nullable()->after('payment_screenshot');
            $table->timestamp('payment_reviewed_at')->nullable()->after('payment_rejection_reason');
            $table->unsignedBigInteger('payment_reviewed_by')->nullable()->after('payment_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'recipient_name',
                'country',
                'city',
                'payment_screenshot',
                'payment_rejection_reason',
                'payment_reviewed_at',
                'payment_reviewed_by',
            ]);
        });
    }
};
