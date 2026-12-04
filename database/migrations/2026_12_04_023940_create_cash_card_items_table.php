<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Rincian Pekerjaan of a cash card: its groups and work items, each
     * item with its own volume, unit and unit price.
     */
    public function up(): void
    {
        Schema::create('cash_card_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_card_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('kind', 10)->default('item');
            $table->text('description');
            $table->decimal('volume', 14, 2)->nullable();
            $table->string('unit', 50)->nullable();
            $table->decimal('unit_price', 20, 2)->nullable();
            $table->timestamps();

            $table->index(['cash_card_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_card_items');
    }
};
