<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DO and amendment run the same way: the proposer requests (Nota Dinas
 * usulan + Lampiran), the TL and the Asman agree, Rendan (the PIC Perencana
 * TL ICC appoints) writes and files its Nota Dinas, Laksdan (the PIC
 * Pelaksana TL Pengadaan appoints) fills it in and submits it to TL
 * Pengadaan, who issues it or hands it back.
 *
 * Requests already under way keep their state: an amendment already at
 * Laksdan stays there.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('procurement_amendments', function (Blueprint $table) {
            // Rendan: its PIC Perencana and its Nota Dinas.
            $table->foreignId('rendan_pic_id')->nullable()->after('pic_assigned_at')->constrained('users')->nullOnDelete();
            $table->foreignId('rendan_pic_assigned_by')->nullable()->after('rendan_pic_id')->constrained('users')->nullOnDelete();
            $table->timestamp('rendan_pic_assigned_at')->nullable()->after('rendan_pic_assigned_by');
            $table->string('rendan_memo_number')->nullable()->after('rendan_pic_assigned_at');
            $table->date('rendan_memo_date')->nullable()->after('rendan_memo_number');
            $table->timestamp('forwarded_at')->nullable()->after('rendan_memo_date');
            $table->foreignId('forwarded_by')->nullable()->after('forwarded_at')->constrained('users')->nullOnDelete();
            // Laksdan submits it to TL Pengadaan, who may hand it back.
            $table->timestamp('issue_submitted_at')->nullable()->after('forwarded_by');
            $table->foreignId('issue_submitted_by')->nullable()->after('issue_submitted_at')->constrained('users')->nullOnDelete();
            $table->string('issue_return_note', 1000)->nullable()->after('issue_submitted_by');
        });

        Schema::table('procurement_delivery_orders', function (Blueprint $table) {
            // Rendan's Nota Dinas DO, filed.
            $table->string('do_memo_file_path')->nullable()->after('do_memo_date');
            $table->string('do_memo_file_name')->nullable()->after('do_memo_file_path');
            $table->string('do_memo_file_mime')->nullable()->after('do_memo_file_name');
            $table->unsignedBigInteger('do_memo_file_size')->nullable()->after('do_memo_file_mime');
            // The PIC Perencana (Rendan) and PIC Pelaksana (Laksdan) appointed.
            $table->foreignId('rendan_pic_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->foreignId('rendan_pic_assigned_by')->nullable()->after('rendan_pic_id')->constrained('users')->nullOnDelete();
            $table->timestamp('rendan_pic_assigned_at')->nullable()->after('rendan_pic_assigned_by');
            $table->foreignId('pic_id')->nullable()->after('rendan_pic_assigned_at')->constrained('users')->nullOnDelete();
            $table->foreignId('pic_assigned_by')->nullable()->after('pic_id')->constrained('users')->nullOnDelete();
            $table->timestamp('pic_assigned_at')->nullable()->after('pic_assigned_by');
            // Laksdan submits it to TL Pengadaan, who may hand it back.
            $table->timestamp('issue_submitted_at')->nullable()->after('forwarded_by');
            $table->foreignId('issue_submitted_by')->nullable()->after('issue_submitted_at')->constrained('users')->nullOnDelete();
            $table->string('issue_return_note', 1000)->nullable()->after('issue_submitted_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurement_delivery_orders', function (Blueprint $table) {
            foreach (['issue_submitted_by', 'pic_assigned_by', 'pic_id', 'rendan_pic_assigned_by', 'rendan_pic_id'] as $foreign) {
                $table->dropConstrainedForeignId($foreign);
            }

            $table->dropColumn(['do_memo_file_path', 'do_memo_file_name', 'do_memo_file_mime', 'do_memo_file_size', 'rendan_pic_assigned_at', 'pic_assigned_at', 'issue_submitted_at', 'issue_return_note']);
        });

        Schema::table('procurement_amendments', function (Blueprint $table) {
            foreach (['issue_submitted_by', 'forwarded_by', 'rendan_pic_assigned_by', 'rendan_pic_id'] as $foreign) {
                $table->dropConstrainedForeignId($foreign);
            }

            $table->dropColumn(['rendan_pic_assigned_at', 'rendan_memo_number', 'rendan_memo_date', 'forwarded_at', 'issue_submitted_at', 'issue_return_note']);
        });
    }
};
