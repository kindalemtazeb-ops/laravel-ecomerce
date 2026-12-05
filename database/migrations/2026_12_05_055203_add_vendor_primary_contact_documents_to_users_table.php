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
            $table->text('vendor_proof_of_identity_path')->nullable();
            $table->string('vendor_proof_of_identity_name')->nullable();
            $table->text('vendor_proof_of_residential_address_path')->nullable();
            $table->string('vendor_proof_of_residential_address_name')->nullable();
            $table->timestamp('vendor_primary_contact_completed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_proof_of_identity_path',
                'vendor_proof_of_identity_name',
                'vendor_proof_of_residential_address_path',
                'vendor_proof_of_residential_address_name',
                'vendor_primary_contact_completed_at',
            ]);
        });
    }
};
