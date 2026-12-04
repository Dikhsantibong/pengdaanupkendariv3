<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The period a cash card is for: a year and a month. Cards raised before
     * keep no period.
     */
    public function up(): void
    {
        Schema::table('cash_cards', function (Blueprint $table) {
            $table->unsignedSmallInteger('period_year')->nullable()->after('location');
            $table->unsignedTinyInteger('period_month')->nullable()->after('period_year');

            $table->index(['period_year', 'period_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_cards', function (Blueprint $table) {
            $table->dropIndex(['period_year', 'period_month']);
            $table->dropColumn(['period_year', 'period_month']);
        });
    }
};
