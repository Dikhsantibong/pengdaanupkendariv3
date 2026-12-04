<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Give the new Manager UP role the rights it starts with: seeing every job,
 * and the menus it monitors them through (Monitoring, Laporan, Arsip
 * Dokumen, Perencanaan Anggaran, Monitoring Publik). It acts on nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Permission::cases() as $permission) {
            if (! in_array(UserRole::Manager, $permission->defaultRoles(), true)) {
                continue;
            }

            DB::table('role_permissions')->insertOrIgnore([
                'role' => UserRole::Manager->value,
                'permission' => $permission->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('access-rights.grants');
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('role', UserRole::Manager->value)->delete();

        Cache::forget('access-rights.grants');
    }
};
