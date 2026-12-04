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
            $table->string('vendor_email_otp_hash')->nullable();
            $table->timestamp('vendor_email_otp_expires_at')->nullable();
            $table->unsignedTinyInteger('vendor_email_otp_attempts')->default(0);
            $table->string('vendor_phone_country_code', 8)->nullable();
            $table->string('vendor_phone_number', 20)->nullable();
            $table->timestamp('vendor_phone_verified_at')->nullable();
            $table->string('vendor_phone_otp_hash')->nullable();
            $table->timestamp('vendor_phone_otp_expires_at')->nullable();
            $table->unsignedTinyInteger('vendor_phone_otp_attempts')->default(0);
            $table->boolean('two_factor_verified')->default(false);
            $table->string('two_factor_method', 24)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->string('two_factor_otp_hash')->nullable();
            $table->timestamp('two_factor_otp_expires_at')->nullable();
            $table->unsignedTinyInteger('two_factor_otp_attempts')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_email_otp_hash',
                'vendor_email_otp_expires_at',
                'vendor_email_otp_attempts',
                'vendor_phone_country_code',
                'vendor_phone_number',
                'vendor_phone_verified_at',
                'vendor_phone_otp_hash',
                'vendor_phone_otp_expires_at',
                'vendor_phone_otp_attempts',
                'two_factor_verified',
                'two_factor_method',
                'two_factor_secret',
                'two_factor_otp_hash',
                'two_factor_otp_expires_at',
                'two_factor_otp_attempts',
            ]);
        });
    }
};
