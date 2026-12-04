<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash cards: raised by a pengusul UL, approved by their Manager UL, given
 * a PRK and a COA by the PIC Keuangan of the UL, processed by TL Keuangan.
 * A Manager UL is tied to the UL it leads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ul_group', 40)->nullable()->after('team_leader_id');
        });

        Schema::create('cash_cards', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->string('title');
            $table->string('ul_group', 40)->index();
            $table->string('location', 100);
            $table->decimal('value', 20, 2);
            $table->decimal('volume', 14, 2);
            $table->string('unit_of_measure', 50);
            $table->string('state', 40)->default('draft')->index();
            $table->foreignId('proposed_by')->constrained('users');
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('manager_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_decided_at')->nullable();
            $table->text('manager_note')->nullable();
            $table->foreignId('finance_pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('prk_number', 100)->nullable();
            $table->text('prk_description')->nullable();
            $table->string('coa_code', 100)->nullable();
            $table->text('coa_description')->nullable();
            $table->foreignId('finance_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finance_submitted_at')->nullable();
            $table->text('finance_return_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_cards');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ul_group');
        });
    }
};
