<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'resolution_type')) {
                $table->string('resolution_type', 32)->nullable()->after('status_updated_at');
            }
            if (! Schema::hasColumn('vendors', 'appeal_reference')) {
                $table->string('appeal_reference', 120)->nullable()->after('appeal_note');
            }
            if (! Schema::hasColumn('vendors', 'moderation_history')) {
                $table->json('moderation_history')->nullable()->after('appeal_submitted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('vendors', 'resolution_type') ? 'resolution_type' : null,
                Schema::hasColumn('vendors', 'appeal_reference') ? 'appeal_reference' : null,
                Schema::hasColumn('vendors', 'moderation_history') ? 'moderation_history' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
