<?php

namespace Database\Seeders;

use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\TargetUnit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the 41 read-only UL procurement monitoring accounts (Pemantau Pengadaan UL)
 * across ULPL Bau-Bau, Kolaka, Poasia, and Wua-Wua.
 *
 * Existing accounts (matched by NID) keep their password; only missing accounts
 * are created with initial password "password".
 */
class UlMonitorUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Special unit marker giving an account (e.g. Admin UL) all plants in its UL.
     */
    public const ALL_UL = 'ALL_UL';

    /**
     * All 41 UL monitoring accounts with exact NID, name, UL group, position, status, and tagged units.
     *
     * @var list<array{nid: string, name: string, ul_group: UlGroup, position: string, is_active: bool, units: 'ALL_UL'|list<string>}>
     */
    public const ACCOUNTS = [
        // ULPL Bau-Bau (12: 8 aktif, 4 non aktif)
        ['nid' => '9817030FBY', 'name' => 'DANDI PRADANA DAING', 'ul_group' => UlGroup::BauBau, 'position' => 'ADMIN BAU BAU', 'is_active' => true, 'units' => self::ALL_UL],
        ['nid' => '9313054FY', 'name' => 'ATA TAYEB', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER PEMELIHARAAN PLTD BAU BAU', 'is_active' => true, 'units' => ['PLTD Bau Bau']],
        ['nid' => '9817028FBY', 'name' => 'BAKRI WAHID', 'ul_group' => UlGroup::BauBau, 'position' => 'Bau Bau', 'is_active' => false, 'units' => ['PLTD Bau Bau']],
        ['nid' => '0124129ZJY', 'name' => 'MUHAMMAD FAIZ JAZA', 'ul_group' => UlGroup::BauBau, 'position' => 'Bau Bau', 'is_active' => false, 'units' => ['PLTD Bau Bau']],
        ['nid' => '91162362ZY', 'name' => 'ARIF RAHMAD SIDIQ DUGRO', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER OPERASI PLTD BAU BAU', 'is_active' => true, 'units' => ['PLTD Bau Bau']],
        ['nid' => '9211031FY', 'name' => 'ZUL SHAFAR SARIAH', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER K3L PLTD BAU BAU', 'is_active' => true, 'units' => ['PLTD Bau Bau']],
        ['nid' => '9216244TA', 'name' => 'AHMAD RAMADHAN', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER OPHAR PLTD EREKE', 'is_active' => true, 'units' => ['PLTD Ereke']],
        ['nid' => '9213024FY', 'name' => 'SUWANDI PRASATIA', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER OPHAR PLTD RAHA', 'is_active' => true, 'units' => ['PLTD Raha']],
        ['nid' => '9112045FY', 'name' => 'ANVIKTELJI HARUN', 'ul_group' => UlGroup::BauBau, 'position' => 'Bau Bau', 'is_active' => false, 'units' => ['PLTD Bau Bau']],
        ['nid' => '9111017FY', 'name' => 'MUHAMMAD RAMLY HALIM', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER OPHAR PLTD WANGI WANGI', 'is_active' => true, 'units' => ['PLTD Wangi Wangi']],
        ['nid' => '9615038FY', 'name' => 'ASFAR ADRIN ASLI', 'ul_group' => UlGroup::BauBau, 'position' => 'TEAM LEADER OPHAR PLTM WINNING', 'is_active' => true, 'units' => ['PLTD Winning']],
        ['nid' => '7394077F', 'name' => 'ALI RAHMAD', 'ul_group' => UlGroup::BauBau, 'position' => 'Bau Bau', 'is_active' => false, 'units' => ['PLTD Bau Bau']],

        // ULPL Kolaka (11: 8 aktif, 3 non aktif)
        ['nid' => '9617052FBY', 'name' => 'KADEK SRI WIDYANA', 'ul_group' => UlGroup::Kolaka, 'position' => 'ADMIN KOLAKA', 'is_active' => true, 'units' => self::ALL_UL],
        ['nid' => '9213082FY', 'name' => 'I PUTU AGUS SAPUTRA', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER PEMELIHARAAN PLTD KOLAKA', 'is_active' => true, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '8103022F', 'name' => 'FRANS BONGGA', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER OPERASI PLTD KOLAKA', 'is_active' => true, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '93162809ZY', 'name' => 'PANGERAN', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER K3L PLTD KOLAKA', 'is_active' => true, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '9616005FY', 'name' => 'WAHYU MOHAMMAD FADILLAH', 'ul_group' => UlGroup::Kolaka, 'position' => 'Kolaka', 'is_active' => false, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '9313025FY', 'name' => 'ANTONIUS FIAN SARANGA', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER OPHAR PLTM WINNING', 'is_active' => true, 'units' => ['PLTD Winning']],
        ['nid' => '89161063ZY', 'name' => 'ADI REDINA CAHYO NUGROHO', 'ul_group' => UlGroup::Kolaka, 'position' => 'Kolaka', 'is_active' => false, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '8909038F', 'name' => 'ANDRIAWAN AMIR', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER OPHAR PLTD LANIPA NIPA', 'is_active' => true, 'units' => ['PLTD Lanipa']],
        ['nid' => '0124048ZJY', 'name' => 'RICKY OKTOVIANUS MONEKE', 'ul_group' => UlGroup::Kolaka, 'position' => 'Kolaka', 'is_active' => false, 'units' => ['PLTD/G Kolaka']],
        ['nid' => '8104002F', 'name' => 'BAHARUDDIN', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER OPHAR PLTM SABILAMBO', 'is_active' => true, 'units' => ['PLTM Sabilambo']],
        ['nid' => '8810054F', 'name' => 'RIZAL JHON', 'ul_group' => UlGroup::Kolaka, 'position' => 'TEAM LEADER OPHAR PLTG KOLAKA', 'is_active' => true, 'units' => ['PLTG KOLAKA']],

        // ULPL Poasia (6: 4 aktif, 2 non aktif)
        ['nid' => '9616075FY', 'name' => 'RAMLIN JAMALUDIN', 'ul_group' => UlGroup::Poasia, 'position' => 'ADMIN POASIA', 'is_active' => true, 'units' => self::ALL_UL],
        ['nid' => '8908078F', 'name' => 'MUH. ISYAK', 'ul_group' => UlGroup::Poasia, 'position' => 'TEAM LEADER PEMELIHARAAN POASIA', 'is_active' => true, 'units' => ['PLTD Poasia', 'PLTD Poasia Containerized']],
        ['nid' => '9211034FY', 'name' => 'ADI YUSUF SANJANI NABA', 'ul_group' => UlGroup::Poasia, 'position' => 'TEAM LEADER OPERASI PLTD POASIA', 'is_active' => true, 'units' => ['PLTD Poasia', 'PLTD Poasia Containerized']],
        ['nid' => '9717094FBY', 'name' => 'YOYONG HERAWAN', 'ul_group' => UlGroup::Poasia, 'position' => 'Poasia', 'is_active' => false, 'units' => ['PLTD Poasia']],
        ['nid' => '8203029F', 'name' => 'MUH. AMIN', 'ul_group' => UlGroup::Poasia, 'position' => 'TEAM LEADER K3L PLTD POASIA', 'is_active' => true, 'units' => ['PLTD Poasia', 'PLTD Poasia Containerized']],
        ['nid' => '7703030F', 'name' => 'SYARIFUDDIN SUPARDY', 'ul_group' => UlGroup::Poasia, 'position' => 'Poasia', 'is_active' => false, 'units' => ['PLTD Poasia']],

        // ULPL Wua-Wua (12: 5 aktif, 7 non aktif)
        ['nid' => '9011002FY', 'name' => 'JUMARDIN', 'ul_group' => UlGroup::WuaWua, 'position' => 'ADMIN WUA WUA', 'is_active' => true, 'units' => self::ALL_UL],
        ['nid' => '9011003FY', 'name' => 'SURYADI PRATAMA', 'ul_group' => UlGroup::WuaWua, 'position' => 'TEAM LEADER PEMELIHARAAN PLTD WUA WUA', 'is_active' => true, 'units' => ['PLTD Wua Wua']],
        ['nid' => '9616074FY', 'name' => 'RAHMAT RAHIM FAISAL', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '9716073FY', 'name' => 'MUHAMMAD ABDUL RIZAL', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '94161702ZY', 'name' => 'SUHARTADI DWI PARMIDIKO', 'ul_group' => UlGroup::WuaWua, 'position' => 'TEAM LEADER OPERASI PLTD WUA WUA', 'is_active' => true, 'units' => ['PLTD Wua Wua']],
        ['nid' => '9615065FY', 'name' => 'INDRA MULYADI', 'ul_group' => UlGroup::WuaWua, 'position' => 'TEAM LEADER OPHAR PLTD LANGARA', 'is_active' => true, 'units' => ['PLTD Langara']],
        ['nid' => '9111026FY', 'name' => 'CHOIRI ASTA GANDHI', 'ul_group' => UlGroup::WuaWua, 'position' => 'TEAM LEADER K3L PLTD WUA WUA', 'is_active' => true, 'units' => ['PLTD Wua Wua']],
        ['nid' => '7603024F', 'name' => 'BAHTIAR AKIL', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '8203033F', 'name' => 'UNTUNG PRAYITNO', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '7203027F', 'name' => 'SABARUDDIN', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '8809040F', 'name' => 'GOLKAR', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
        ['nid' => '8208004F', 'name' => 'IRWAN A', 'ul_group' => UlGroup::WuaWua, 'position' => 'Wua Wua', 'is_active' => false, 'units' => ['PLTD Wua Wua']],
    ];

    /**
     * Known lowercase aliases for plant names across environments.
     *
     * @var array<string, list<string>>
     */
    private const UNIT_ALIASES = [
        'pltd winning' => ['pltd winning', 'pltm winning'],
        'pltd lanipa' => ['pltd lanipa', 'pltd lanipa nipa'],
        'pltd/g kolaka' => ['pltd/g kolaka', 'pltd kolaka'],
        'pltd pasar wajo' => ['pltd pasar wajo', 'pltd pasarwajo'],
        'pltm rongi' => ['pltm rongi', 'pltd rongi'],
    ];

    /**
     * Create or sync the 41 UL monitoring accounts, leaving existing passwords intact.
     */
    public function run(): void
    {
        foreach (self::ACCOUNTS as $account) {
            $user = User::query()->where('nid', $account['nid'])->first();

            if ($user === null) {
                User::query()->create([
                    'nid' => $account['nid'],
                    'name' => $account['name'],
                    'email' => null,
                    'role' => UserRole::PemantauUl,
                    'position' => $account['position'],
                    'ul_group' => $account['ul_group'],
                    'is_active' => $account['is_active'],
                    'password' => Hash::make('password'),
                ])->forceFill(['email_verified_at' => now()])->save();
            }
        }

        $this->syncMonitoredUnits();
    }

    /**
     * Tag every Pemantau UL account that does not yet have any unit assigned.
     *
     * Manual unit edits made later by an administrator are left untouched.
     */
    public function syncMonitoredUnits(): void
    {
        $unitsByLowerName = TargetUnit::withTrashed()
            ->get(['id', 'name'])
            ->mapWithKeys(fn (TargetUnit $unit): array => [mb_strtolower(trim($unit->name)) => (int) $unit->id])
            ->all();

        foreach (self::ACCOUNTS as $account) {
            $user = User::query()
                ->where('nid', $account['nid'])
                ->where('role', UserRole::PemantauUl->value)
                ->first();

            if ($user === null || $user->monitoredTargetUnits()->exists()) {
                continue;
            }

            $unitIds = $account['units'] === self::ALL_UL
                ? $account['ul_group']->targetUnitIds()
                : $this->resolveUnitIds($account['units'], $unitsByLowerName);

            if ($unitIds !== []) {
                $user->monitoredTargetUnits()->sync($unitIds);
            }
        }
    }

    /**
     * Resolve exact plant names (with known aliases) to TargetUnit IDs.
     *
     * @param  list<string>  $names
     * @param  array<string, int>  $unitsByLowerName
     * @return list<int>
     */
    private function resolveUnitIds(array $names, array $unitsByLowerName): array
    {
        $ids = [];

        foreach ($names as $name) {
            $key = mb_strtolower(trim($name));
            $candidates = self::UNIT_ALIASES[$key] ?? [$key];

            foreach ($candidates as $candidate) {
                if (isset($unitsByLowerName[$candidate])) {
                    $ids[] = $unitsByLowerName[$candidate];
                    break;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
