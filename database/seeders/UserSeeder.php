<?php

namespace Database\Seeders;

use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\Procurement;
use App\Models\ProcurementActivity;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the administrator, manager, cash card and PIC accounts listed in the spec.
     *
     * The login address is stated rather than derived from the name, so that
     * renaming an account never orphans the credentials behind it. A pengusul
     * cash card account follows its Manager UL, so it is listed after it.
     *
     * @var array<int, array{email: string, name: string, role: UserRole, position: string, ul_group?: UlGroup, team_leader_email?: string}>
     */
    protected const ACCOUNTS = [
        [
            'email' => 'administrator.sistem@upkendari.test',
            'name' => 'Administrator Sistem',
            'role' => UserRole::Administrator,
            'position' => 'Administrator',
        ],
        [
            'email' => 'manager.up@upkendari.test',
            'name' => 'Manager UP Kendari',
            'role' => UserRole::Manager,
            'position' => 'Manager UP',
        ],
        [
            'email' => 'manager.ul.wuawua@upkendari.test',
            'name' => 'Manager ULPLTD Wua Wua',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::WuaWua,
        ],
        [
            'email' => 'manager.ul.poasia@upkendari.test',
            'name' => 'Manager ULPLTD Poasia',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::Poasia,
        ],
        [
            'email' => 'manager.ul.kolaka@upkendari.test',
            'name' => 'Manager ULPLTD Kolaka',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::Kolaka,
        ],
        [
            'email' => 'manager.ul.baubau@upkendari.test',
            'name' => 'Manager ULPLTD Bau Bau',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::BauBau,
        ],
        [
            'email' => 'pengusul.ul.wuawua@upkendari.test',
            'name' => 'Pengusul ULPLTD Wua Wua',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.wuawua@upkendari.test',
        ],
        [
            'email' => 'pengusul.ul.poasia@upkendari.test',
            'name' => 'Pengusul ULPLTD Poasia',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.poasia@upkendari.test',
        ],
        [
            'email' => 'pengusul.ul.kolaka@upkendari.test',
            'name' => 'Pengusul ULPLTD Kolaka',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.kolaka@upkendari.test',
        ],
        [
            'email' => 'pengusul.ul.baubau@upkendari.test',
            'name' => 'Pengusul ULPLTD Bau Bau',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.baubau@upkendari.test',
        ],
        [
            'email' => 'himatullah@upkendari.test',
            'name' => 'Himatullah',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'email' => 'bastial@upkendari.test',
            'name' => 'Bastial',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'email' => 'iklan.nano@upkendari.test',
            'name' => 'Iklan Nano',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'email' => 'putu.wisna@upkendari.test',
            'name' => 'Putu Wisna',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'email' => 'sabrin@upkendari.test',
            'name' => 'Sabrin',
            'role' => UserRole::PicPelaksana,
            'position' => 'PIC Pelaksana',
        ],
        [
            'email' => 'ahmad.bukhari@upkendari.test',
            'name' => 'Ahmad Bukhari',
            'role' => UserRole::PicPelaksana,
            'position' => 'PIC Pelaksana',
        ],
        [
            'email' => 'supriadi@upkendari.test',
            'name' => 'Supriadi',
            'role' => UserRole::PicPelaksana,
            'position' => 'PIC Pelaksana',
        ],
    ];

    /**
     * Seed the accounts, keeping the password of an existing account intact.
     */
    public function run(): void
    {
        foreach (self::ACCOUNTS as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);

            $user->fill([
                'name' => $account['name'],
                'role' => $account['role'],
                'position' => $account['position'],
                'ul_group' => $account['ul_group'] ?? null,
                'is_active' => true,
            ]);

            if (isset($account['team_leader_email'])) {
                $user->team_leader_id = User::query()->where('email', $account['team_leader_email'])->value('id');
            }

            if (! $user->exists) {
                $user->password = Hash::make('password');
                $user->email_verified_at = now();
            }

            $user->save();
        }

        $admin = User::query()->where('role', UserRole::Administrator)->first();
        $dummyUsers = User::query()->whereIn('email', [
            'team.leader.pengadaan@upkendari.test',
            'team.leader.icc@upkendari.test',
        ])->get();

        if ($dummyUsers->isNotEmpty() && $admin) {
            $dummyIds = $dummyUsers->pluck('id')->all();
            Procurement::query()->whereIn('created_by', $dummyIds)->update(['created_by' => $admin->id]);
            Procurement::query()->whereIn('planning_reviewed_by', $dummyIds)->update(['planning_reviewed_by' => $admin->id]);
            ProcurementActivity::query()->whereIn('user_id', $dummyIds)->update(['user_id' => $admin->id]);
            User::query()->whereIn('id', $dummyIds)->delete();
        }
    }
}
