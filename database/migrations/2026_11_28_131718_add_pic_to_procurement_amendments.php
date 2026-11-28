<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TL Pengadaan may appoint a PIC Pelaksana to carry an amendment on (number,
 * date, changed articles, final document, issue). Without one, the job's own
 * PIC Pelaksana carries it on, as before.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('procurement_amendments', function (Blueprint $table) {
            $table->foreignId('pic_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->foreignId('pic_assigned_by')->nullable()->after('pic_id')->constrained('users')->nullOnDelete();
            $table->timestamp('pic_assigned_at')->nullable()->after('pic_assigned_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurement_amendments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pic_assigned_by');
            $table->dropConstrainedForeignId('pic_id');
            $table->dropColumn('pic_assigned_at');
        });
    }
};
