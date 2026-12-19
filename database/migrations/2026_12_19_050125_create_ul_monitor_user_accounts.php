<?php

use Database\Seeders\UlMonitorUserSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tests build their own users; UlMonitoringTest runs the seeder directly.
        if (app()->runningUnitTests() && ! app()->bound('migrations.force-ul-monitor-accounts')) {
            return;
        }

        (new UlMonitorUserSeeder)->run();
    }

    /**
     * Reverse the migrations.
     *
     * Accounts are kept so audit references remain intact.
     */
    public function down(): void
    {
        //
    }
};
