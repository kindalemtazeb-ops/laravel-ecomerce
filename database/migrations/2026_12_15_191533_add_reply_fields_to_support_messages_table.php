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
        Schema::table('support_messages', function (Blueprint $table) {
            $table->text('reply_message')->nullable()->after('is_read');
            $table->timestamp('replied_at')->nullable()->after('reply_message');
            $table->foreignId('replied_by_admin_id')->nullable()->after('replied_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replied_by_admin_id');
            $table->dropColumn(['reply_message', 'replied_at']);
        });
    }
};
