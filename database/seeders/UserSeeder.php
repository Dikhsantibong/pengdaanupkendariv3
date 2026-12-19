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
     * @var array<int, array{nid: string, email: string, name: string, role: UserRole, position: string, ul_group?: UlGroup, team_leader_email?: string}>
     */
    protected const ACCOUNTS = [
        [
            'nid' => 'ADMIN',
            'email' => 'administrator.sistem@upkendari.test',
            'name' => 'Administrator Sistem',
            'role' => UserRole::Administrator,
            'position' => 'Administrator',
        ],
        [
            'nid' => '8410392Z',
            'email' => 'manager.up@upkendari.test',
            'name' => 'Manager UP Kendari',
            'role' => UserRole::Manager,
            'position' => 'Manager UP',
        ],
        [
            'nid' => '8908060F',
            'email' => 'manager.ul.wuawua@upkendari.test',
            'name' => 'Manager ULPLTD Wua Wua',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::WuaWua,
        ],
        [
            'nid' => '7494051F',
            'email' => 'manager.ul.poasia@upkendari.test',
            'name' => 'Manager ULPLTD Poasia',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::Poasia,
        ],
        [
            'nid' => '8709015E',
            'email' => 'manager.ul.kolaka@upkendari.test',
            'name' => 'Manager ULPLTD Kolaka',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::Kolaka,
        ],
        [
            'nid' => '8306062F',
            'email' => 'manager.ul.baubau@upkendari.test',
            'name' => 'Manager ULPLTD Bau Bau',
            'role' => UserRole::ManagerUl,
            'position' => 'Manager UL',
            'ul_group' => UlGroup::BauBau,
        ],
        [
            'nid' => 'PENGUSUL.UL.WUAWUA',
            'email' => 'pengusul.ul.wuawua@upkendari.test',
            'name' => 'Pengusul ULPLTD Wua Wua',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.wuawua@upkendari.test',
        ],
        [
            'nid' => 'PENGUSUL.UL.POASIA',
            'email' => 'pengusul.ul.poasia@upkendari.test',
            'name' => 'Pengusul ULPLTD Poasia',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.poasia@upkendari.test',
        ],
        [
            'nid' => 'PENGUSUL.UL.KOLAKA',
            'email' => 'pengusul.ul.kolaka@upkendari.test',
            'name' => 'Pengusul ULPLTD Kolaka',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.kolaka@upkendari.test',
        ],
        [
            'nid' => 'PENGUSUL.UL.BAUBAU',
            'email' => 'pengusul.ul.baubau@upkendari.test',
            'name' => 'Pengusul ULPLTD Bau Bau',
            'role' => UserRole::PengusulUl,
            'position' => 'Pengusul Cash Card',
            'team_leader_email' => 'manager.ul.baubau@upkendari.test',
        ],
        [
            'nid' => '9413119FY',
            'email' => 'himatullah@upkendari.test',
            'name' => 'Himatullah',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'nid' => '8208003F',
            'email' => 'bastial@upkendari.test',
            'name' => 'Bastial',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'nid' => '9313026FY',
            'email' => 'iklan.nano@upkendari.test',
            'name' => 'Iklan Nano',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'nid' => '9717085FBY',
            'email' => 'putu.wisna@upkendari.test',
            'name' => 'Putu Wisna',
            'role' => UserRole::PicPerencana,
            'position' => 'PIC Perencana',
        ],
        [
            'nid' => '9211035FY',
            'email' => 'sabrin@upkendari.test',
            'name' => 'Sabrin',
            'role' => UserRole::PicPelaksana,
            'position' => 'PIC Pelaksana',
        ],
        [
            'nid' => '9817008FBY',
            'email' => 'ahmad.bukhari@upkendari.test',
            'name' => 'Ahmad Bukhari',
            'role' => UserRole::PicPelaksana,
            'position' => 'PIC Pelaksana',
        ],
        [
            'nid' => '9513123FY',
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
            $user = User::query()
                ->where('nid', $account['nid'])
                ->orWhere('email', $account['email'])
                ->first() ?? new User(['email' => $account['email']]);

            if (! $user->nid) {
                $user->nid = $account['nid'];
            }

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
