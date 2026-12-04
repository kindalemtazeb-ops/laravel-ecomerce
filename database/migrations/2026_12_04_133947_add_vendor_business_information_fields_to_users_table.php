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
            $table->string('vendor_company_registration_number', 100)->nullable();
            $table->string('vendor_business_name')->nullable();
            $table->text('vendor_business_license_path')->nullable();
            $table->string('vendor_business_license_name')->nullable();
            $table->text('vendor_address_document_path')->nullable();
            $table->string('vendor_address_document_name')->nullable();
            $table->boolean('vendor_license_shows_registered_address')->nullable();
            $table->string('vendor_registered_address_country', 80)->nullable();
            $table->string('vendor_registered_address_line_1')->nullable();
            $table->string('vendor_registered_address_line_2')->nullable();
            $table->string('vendor_registered_address_city', 120)->nullable();
            $table->string('vendor_registered_address_region', 120)->nullable();
            $table->string('vendor_registered_address_postal_code', 40)->nullable();
            $table->timestamp('vendor_business_information_completed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_company_registration_number',
                'vendor_business_name',
                'vendor_business_license_path',
                'vendor_business_license_name',
                'vendor_address_document_path',
                'vendor_address_document_name',
                'vendor_license_shows_registered_address',
                'vendor_registered_address_country',
                'vendor_registered_address_line_1',
                'vendor_registered_address_line_2',
                'vendor_registered_address_city',
                'vendor_registered_address_region',
                'vendor_registered_address_postal_code',
                'vendor_business_information_completed_at',
            ]);
        });
    }
};
