<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->timestamp('subscription_expires_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn(['approved_at', 'subscription_expires_at']);
        });
    }
};
