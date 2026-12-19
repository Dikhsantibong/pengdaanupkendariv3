<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')->update([
            'password' => Hash::make('password'),
            'remember_token' => null,
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * Previous password hashes cannot be restored.
     */
    public function down(): void
    {
        //
    }
};
