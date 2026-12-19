<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Official PLN Nusantara Power UP Kendari NID directory, spelling aliases for
 * seeded accounts, Asman position account mappings, and default login codes
 * for system/UL accounts that do not carry a personal NID.
 */
final class UserNidCatalog
{
    /**
     * All 67 official employee NIDs keyed by normalized uppercase full name.
     *
     * @var array<string, string>
     */
    public const DIRECTORY = [
        'HUBERTUS TRI ADI NUGROHO' => '8410392Z',
        'MUSLIM' => '7294044F',
        'PAULUS LEME BOKE' => '7394061F',
        'SOFYAR' => '7294048F',
        'LAJUMA' => '7194062F',
        'SUHARMAN MADJID' => '7394070F',
        'WAYAN KARTA' => '7294060F',
        'PETRUS' => '7494045F',
        'MUHAMMAD ASGAR' => '7494049F',
        'EDISON' => '7394047F',
        'ARDILLA TRI NUR HUSAIN' => '9116124ZY',
        'INGGRID NOVELA PITALOKA' => '94163499ZY',
        'MUHAMMAD JAYA JUNAID' => '9818128FBY',
        'AGUS SALIM' => '9110029F',
        'NOVA SANG JAYA' => '9212023FY',
        'ICHSANUDDIN AKBAR' => '8208002F',
        'FAUZHI RIDWAN' => '9413066FY',
        'CHARISMA' => '9818125FBY',
        'MUSRIYADI' => '8306057F',
        'IBRAHIM NAWIR' => '9111019FY',
        'ERI KURNIA SATYA NUGRAHA' => '9618719ZY',
        'MUHAMMAD AMRULLAH' => '92162576ZY',
        'SABRIN MANURANI' => '9211035FY',
        'SUPRIYADI' => '9513123FY',
        'AHMAD BUKHORI' => '9817008FBY',
        'SADRI' => '8306058F',
        'YAHSAN SULAIMAN' => '9211033FY',
        'MUH. RICKY HERMAWAN' => '9212032FY',
        'MIRAD MARANU' => '9717056FBY',
        'EKO YULI WIDYATMOKO' => '89111429Z',
        'AKMAL HIDAYAT' => '8006032F',
        'ROHMAT HIDAYAT' => '9519826ZY',
        'ANGGA PRASETYA WAHYUDA' => '9213079FY',
        'LA ODE MUHAMAD KASMAN' => '9008046F',
        'BUDI BACHRUN' => '8308016F',
        'BENNY DWI NOFRIANTO' => '8710037F',
        'DEWA TRIARYA GANESHA' => '9717032FBY',
        'DIKA ANGGARA' => '9918169FBY',
        'ROBY FIRMANSYAH' => '8610074JA',
        'GALIH PRIMA YOGA' => '9318632ZY',
        'FAISAL HERMAN' => '9313093FY',
        'HASKAR UDIN' => '8106039F',
        'ANDIKA NUGROHO' => '94161698ZY',
        'ARYAN PRAMANA' => '0024045ZJY',
        'ALFANDI NURDIANSYAH' => '8909037F',
        'FIRMANSYAH' => '9211029FY',
        'SAMSUL' => '9011004FY',
        'BASTIAL' => '8208003F',
        'IKLAN NANO SAPUTRA' => '9313026FY',
        'ARDIAN PERIARDA SUMALONG' => '9211028FY',
        'PUTU WISNA ADNYANA' => '9717085FBY',
        'HIKMATULLAH' => '9413119FY',
        'RUDI HENDAR RAHADIAN' => '87111321Z',
        'ZUL FIKAR' => '9318651ZY',
        'MUHAMMAD EKO SANTOSO' => '9313102FY',
        'ANTONIUS HARNANTO S' => '8003005F',
        'LAODE DENY' => '9413027FY',
        'FIRMAN' => '9118589ZY',
        'MUHAMAD IMAM ISMAIL' => '8810035F',
        'DEDI SAPUTRA' => '9111013FY',
        'WIGUNG TRI FEBRIANTO' => '9317714ZY',
        'IRSYAD' => '9011008FY',
        'SABAN LABABU' => '9210022F',
        'RASID' => '8306062F',
        'ZULKIFLIN' => '7494051F',
        'SUKRI PENSI' => '8709015E',
        'ABDUL RAHMAN KADIR' => '8908060F',
    ];

    /**
     * Alternate spellings used by existing seeded accounts.
     *
     * @var array<string, string>
     */
    public const ALIASES = [
        'HIMATULLAH' => '9413119FY',
        'IKLAN NANO' => '9313026FY',
        'PUTU WISNA' => '9717085FBY',
        'SABRIN' => '9211035FY',
        'AHMAD BUKHARI' => '9817008FBY',
        'SUPRIADI' => '9513123FY',
        'BUDI BAHRUN' => '8308016F',
        'DEWA TRIARYA GANEHSA' => '9717032FBY',
        'BENNY DWI NOVRIANTO' => '8710037F',
        'MUHAMMAD IMAM ISMAIL' => '8810035F',
        'DEDYY SAPUTRA' => '9111013FY',
        'LA ODE DENY' => '9413027FY',
        'MUSRIADI' => '8306057F',
        'MUHAMMAD RICKY HERMAWAN' => '9212032FY',
        'MUH RICKY HERMAWAN' => '9212032FY',
        'MUHAMAD AMRULLAH' => '92162576ZY',
        'LA ODE MUHAMMAD KASMAN' => '9008046F',
        'EKO YULI WIDIYATMOKO' => '89111429Z',
        'RASYID' => '8306062F',
    ];

    /**
     * Position-based accounts (Asman, Manager UP, Manager UL) paired with the acting official's NID.
     *
     * @var array<string, array{email: string, nid: string, fallback: string}>
     */
    public const POSITION_ACCOUNTS = [
        'ASMAN OPERASI' => [
            'email' => 'asman.operasi@upkendari.go.id',
            'nid' => '89111429Z',
            'fallback' => 'ASMAN.OPERASI',
        ],
        'ASMAN BUSINESS SUPPORT' => [
            'email' => 'asman.bs@upkendari.go.id',
            'nid' => '9110029F',
            'fallback' => 'ASMAN.BS',
        ],
        'ASMAN PEMELIHARAAN' => [
            'email' => 'asman.pemeliharaan@upkendari.go.id',
            'nid' => '8610074JA',
            'fallback' => 'ASMAN.PEMELIHARAAN',
        ],
        'ASMAN ENGINEERING' => [
            'email' => 'asman.engineering@upkendari.go.id',
            'nid' => '87111321Z',
            'fallback' => 'ASMAN.ENGINEERING',
        ],
        'MANAGER UP KENDARI' => [
            'email' => 'manager.up@upkendari.test',
            'nid' => '8410392Z',
            'fallback' => 'MANAGER.UP',
        ],
        'MANAGER ULPLTD BAU BAU' => [
            'email' => 'manager.ul.baubau@upkendari.test',
            'nid' => '8306062F',
            'fallback' => 'MANAGER.UL.BAUBAU',
        ],
        'MANAGER ULPLTD POASIA' => [
            'email' => 'manager.ul.poasia@upkendari.test',
            'nid' => '7494051F',
            'fallback' => 'MANAGER.UL.POASIA',
        ],
        'MANAGER ULPLTD KOLAKA' => [
            'email' => 'manager.ul.kolaka@upkendari.test',
            'nid' => '8709015E',
            'fallback' => 'MANAGER.UL.KOLAKA',
        ],
        'MANAGER ULPLTD WUA WUA' => [
            'email' => 'manager.ul.wuawua@upkendari.test',
            'nid' => '8908060F',
            'fallback' => 'MANAGER.UL.WUAWUA',
        ],
    ];

    /**
     * Default login codes for system and Unit Layanan accounts without a personal NID.
     *
     * @var array<string, array{email: string, code: string}>
     */
    public const SYSTEM_ACCOUNTS = [
        'ADMINISTRATOR SISTEM' => ['email' => 'administrator.sistem@upkendari.test', 'code' => 'ADMIN'],
        'PENGUSUL ULPLTD WUA WUA' => ['email' => 'pengusul.ul.wuawua@upkendari.test', 'code' => 'PENGUSUL.UL.WUAWUA'],
        'PENGUSUL ULPLTD POASIA' => ['email' => 'pengusul.ul.poasia@upkendari.test', 'code' => 'PENGUSUL.UL.POASIA'],
        'PENGUSUL ULPLTD KOLAKA' => ['email' => 'pengusul.ul.kolaka@upkendari.test', 'code' => 'PENGUSUL.UL.KOLAKA'],
        'PENGUSUL ULPLTD BAU BAU' => ['email' => 'pengusul.ul.baubau@upkendari.test', 'code' => 'PENGUSUL.UL.BAUBAU'],
    ];

    /**
     * Normalize a display name for matching against the catalog.
     */
    public static function normalizeName(?string $name): string
    {
        return Str::upper((string) preg_replace('/\s+/', ' ', trim((string) $name)));
    }

    /**
     * Normalize a NID / username string (preserving leading zeroes).
     */
    public static function normalizeNid(?string $nid): ?string
    {
        $normalized = Str::upper(trim((string) $nid));

        return $normalized === '' ? null : $normalized;
    }

    /**
     * Look up an employee NID by full name or known alias.
     */
    public static function findByName(?string $name): ?string
    {
        $normalized = self::normalizeName($name);

        if ($normalized === '') {
            return null;
        }

        return self::DIRECTORY[$normalized] ?? self::ALIASES[$normalized] ?? null;
    }

    /**
     * Backfill NIDs for all non-deleted users currently lacking one.
     */
    public static function backfillUsersTable(): void
    {
        $users = DB::table('users')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'nid']);

        /** @var array<string, true> $usedNids */
        $usedNids = [];

        foreach ($users as $user) {
            $existing = self::normalizeNid($user->nid);

            if ($existing !== null) {
                $usedNids[$existing] = true;
            }
        }

        $remaining = [];

        // Pass 1: personal names and known spelling aliases.
        foreach ($users as $user) {
            if (self::normalizeNid($user->nid) !== null) {
                continue;
            }

            $candidate = self::findByName($user->name);

            if ($candidate !== null && ! isset($usedNids[$candidate])) {
                self::assignNid((int) $user->id, $candidate, $usedNids);

                continue;
            }

            $remaining[] = $user;
        }

        $afterPositions = [];

        // Pass 2: position-based accounts (Asman, Manager UP, Manager UL) use official NID if unused.
        foreach ($remaining as $user) {
            $positionAccount = self::matchPositionAccount($user->name, $user->email);

            if ($positionAccount !== null) {
                $candidate = ! isset($usedNids[$positionAccount['nid']]) ? $positionAccount['nid'] : $positionAccount['fallback'];
                $candidate = self::makeUnique($candidate, $usedNids);
                self::assignNid((int) $user->id, $candidate, $usedNids);

                continue;
            }

            $afterPositions[] = $user;
        }

        $unmatched = [];

        // Pass 3: system and remaining Unit Layanan accounts.
        foreach ($afterPositions as $user) {
            $systemCode = self::matchSystemCode($user->name, $user->email);

            if ($systemCode !== null) {
                $candidate = self::makeUnique($systemCode, $usedNids);
                self::assignNid((int) $user->id, $candidate, $usedNids);

                continue;
            }

            $unmatched[] = $user;
        }

        // Pass 4: any other active user without an NID.
        foreach ($unmatched as $user) {
            $base = self::fallbackFromEmailOrId($user->email, (int) $user->id);
            $candidate = self::makeUnique($base, $usedNids);
            self::assignNid((int) $user->id, $candidate, $usedNids);
        }
    }

    /**
     * @return array{email: string, nid: string, fallback: string}|null
     */
    private static function matchPositionAccount(?string $name, ?string $email): ?array
    {
        $normalizedName = self::normalizeName($name);
        $normalizedEmail = Str::lower(trim((string) $email));

        foreach (self::POSITION_ACCOUNTS as $accountName => $config) {
            if ($normalizedName === $accountName || ($normalizedEmail !== '' && $normalizedEmail === $config['email'])) {
                return $config;
            }
        }

        return null;
    }

    private static function matchSystemCode(?string $name, ?string $email): ?string
    {
        $normalizedName = self::normalizeName($name);
        $normalizedEmail = Str::lower(trim((string) $email));

        foreach (self::SYSTEM_ACCOUNTS as $accountName => $config) {
            if ($normalizedName === $accountName || ($normalizedEmail !== '' && $normalizedEmail === $config['email'])) {
                return $config['code'];
            }
        }

        return null;
    }

    private static function fallbackFromEmailOrId(?string $email, int $id): string
    {
        $prefix = trim((string) strtok((string) $email, '@'));
        $sanitized = Str::upper((string) preg_replace('/[^A-Za-z0-9._-]+/', '.', $prefix));
        $sanitized = trim($sanitized, '._-');

        if ($sanitized === '') {
            return 'USER.'.$id;
        }

        return substr($sanitized, 0, 40);
    }

    /**
     * @param  array<string, true>  $usedNids
     */
    private static function makeUnique(string $candidate, array $usedNids): string
    {
        $base = Str::upper(trim($candidate));
        $resolved = $base;
        $suffix = 2;

        while (isset($usedNids[$resolved])) {
            $resolved = substr($base, 0, 45).'.'.$suffix;
            $suffix++;
        }

        return $resolved;
    }

    /**
     * @param  array<string, true>  $usedNids
     */
    private static function assignNid(int $userId, string $nid, array &$usedNids): void
    {
        DB::table('users')
            ->where('id', $userId)
            ->update(['nid' => $nid]);

        $usedNids[$nid] = true;
    }
}
