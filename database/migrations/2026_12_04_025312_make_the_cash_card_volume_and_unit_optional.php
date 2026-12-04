<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A cash card with a Rincian Pekerjaan has no volume and unit of its
     * own: each work item has them. Without one, the card still keeps its.
     */
    public function up(): void
    {
        Schema::table('cash_cards', function (Blueprint $table) {
            $table->decimal('volume', 14, 2)->nullable()->change();
            $table->string('unit_of_measure', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('cash_cards')->whereNull('volume')->update(['volume' => 1]);
        DB::table('cash_cards')->whereNull('unit_of_measure')->update(['unit_of_measure' => 'Ls']);

        Schema::table('cash_cards', function (Blueprint $table) {
            $table->decimal('volume', 14, 2)->change();
            $table->string('unit_of_measure', 50)->change();
        });
    }
};
