<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who last handed a cash card back to its pengusul to be fixed, when,
     * why, and from which step: the Manager UL, Staf Keuangan or TL Keuangan.
     */
    public function up(): void
    {
        Schema::table('cash_cards', function (Blueprint $table) {
            $table->foreignId('returned_by')->nullable()->after('processed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable()->after('returned_by');
            $table->string('returned_from', 30)->nullable()->after('returned_at');
            $table->text('return_note')->nullable()->after('returned_from');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_by');
            $table->dropColumn(['returned_at', 'returned_from', 'return_note']);
        });
    }
};
