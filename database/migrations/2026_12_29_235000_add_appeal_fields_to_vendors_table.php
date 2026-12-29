<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'appeal_note')) {
                $table->text('appeal_note')->nullable()->after('status_updated_at');
            }
            if (! Schema::hasColumn('vendors', 'appeal_proof_path')) {
                $table->string('appeal_proof_path')->nullable()->after('appeal_note');
            }
            if (! Schema::hasColumn('vendors', 'appeal_submitted_at')) {
                $table->timestamp('appeal_submitted_at')->nullable()->after('appeal_proof_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('vendors', 'appeal_note') ? 'appeal_note' : null,
                Schema::hasColumn('vendors', 'appeal_proof_path') ? 'appeal_proof_path' : null,
                Schema::hasColumn('vendors', 'appeal_submitted_at') ? 'appeal_submitted_at' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
