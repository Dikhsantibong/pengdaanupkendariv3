<?php

use App\Support\UserNidCatalog;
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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('nid', 50)->nullable()->unique()->after('name');
            $table->string('email')->nullable()->change();
        });

        UserNidCatalog::backfillUsersTable();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['nid']);
            $table->dropColumn('nid');
        });
    }
};
