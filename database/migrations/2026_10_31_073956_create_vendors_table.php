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
    Schema::create('vendors', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade'); // ከ users ቴብል ጋር ያያይዘዋል
        $table->string('shop_name'); // የሱቅ ወይም የድርጅት ስም
        $table->string('transaction_id')->nullable(); // የቴሌብር ትራንዛክሽን ቁጥር
        $table->string('status')->default('pending'); // 'pending' (በግምገማ ላይ), 'approved' (ጸድቋል)
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
