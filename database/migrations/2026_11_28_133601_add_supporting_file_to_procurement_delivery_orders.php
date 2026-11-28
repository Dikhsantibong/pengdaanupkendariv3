<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laksdan files a supporting attachment (Lampiran Pendukung) on a DO before
 * issuing it, as the request files its Nota Dinas usulan.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('procurement_delivery_orders', function (Blueprint $table) {
            $table->string('supporting_file_path')->nullable()->after('request_file_size');
            $table->string('supporting_file_name')->nullable()->after('supporting_file_path');
            $table->string('supporting_file_mime')->nullable()->after('supporting_file_name');
            $table->unsignedBigInteger('supporting_file_size')->nullable()->after('supporting_file_mime');
            $table->foreignId('supporting_file_uploaded_by')->nullable()->after('supporting_file_size')->constrained('users')->nullOnDelete();
            $table->timestamp('supporting_file_uploaded_at')->nullable()->after('supporting_file_uploaded_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurement_delivery_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supporting_file_uploaded_by');
            $table->dropColumn(['supporting_file_path', 'supporting_file_name', 'supporting_file_mime', 'supporting_file_size', 'supporting_file_uploaded_at']);
        });
    }
};
