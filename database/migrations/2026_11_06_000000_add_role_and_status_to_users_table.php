<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('users');
        $missingColumns = array_diff(['role', 'status'], $columns);

        if ($missingColumns !== []) {
            Schema::table('users', function (Blueprint $table) use ($missingColumns) {
                if (in_array('role', $missingColumns, true)) {
                    $table->string('role')->default('customer');
                }

                if (in_array('status', $missingColumns, true)) {
                    $table->string('status')->default('approved');
                }
            });
        }
    }

    public function down(): void
    {
        // These columns may have existed before this compatibility migration ran.
    }
};
