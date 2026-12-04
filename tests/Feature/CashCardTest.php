<?php

namespace Tests\Feature;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\BudgetPlan;
use App\Models\CashCard;
use App\Models\CashCardItem;
use App\Models\CoaRequest;
use App\Models\User;
use App\Support\CashCardSettings;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/**
 * Cash card: the pengusul UL raises it for its UL, its Manager UL approves
 * it, the PIC Keuangan the Super Admin set for that UL gives it a PRK and a
 * COA, and TL Keuangan processes it. The Manager UL and pengusul UL see
 * nothing else of the application.
 */
class CashCardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $proposer;

    protected User $financeLead;

    protected User $financeStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->administrator()->create();
        $this->manager = User::factory()->managerUl(UlGroup::Kolaka)->create();
        $this->proposer = User::factory()->pengusulUl($this->manager)->create();
        $this->financeLead = User::factory()->role(UserRole::Keuangan)->create(['position' => 'TL Keuangan']);
        $this->financeStaff = User::factory()->role(UserRole::Keuangan)->create(['team_leader_id' => $this->financeLead->id]);
    }

    public function test_a_card_goes_from_the_pengusul_through_the_manager_and_keuangan_to_tl_keuangan(): void
    {
        // The location is limited to the UL of the pengusul's Manager UL.
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['location' => 'PLTD Wua Wua'], submit: true))
            ->assertSessionHasErrors('location');

        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(submit: true))
            ->assertSessionHasNoErrors();

        $card = CashCard::query()->sole();
        $this->assertSame(CashCardState::MenungguManager, $card->state);
        $this->assertSame('12500000.00', $card->value);
        $this->assertCount(2, $card->items);
        $this->assertSame(UlGroup::Kolaka, $card->ul_group);
        $this->assertSame($this->manager->id, $card->manager_id);
        $this->assertSame('CC/'.now()->format('Y').'/0001', $card->number);

        // Another UL's manager may not decide it.
        $otherManager = User::factory()->managerUl(UlGroup::BauBau)->create();
        $this->actingAs($otherManager)->post(route('cash-cards.approve', $card))->assertForbidden();

        // Without a PIC Keuangan set for the UL, it cannot move on.
        $this->actingAs($this->manager)
            ->post(route('cash-cards.approve', $card))
            ->assertSessionHasErrors('note');

        // Only the Super Admin sets the PIC Keuangan, and only a Keuangan user.
        $this->actingAs($this->financeStaff)
            ->put(route('cash-cards.settings'), ['pics' => [UlGroup::Kolaka->value => $this->financeStaff->id]])
            ->assertForbidden();
        $this->actingAs($this->admin)
            ->put(route('cash-cards.settings'), ['pics' => [UlGroup::Kolaka->value => $this->proposer->id]])
            ->assertSessionHasErrors('pics.'.UlGroup::Kolaka->value);
        $this->actingAs($this->admin)
            ->put(route('cash-cards.settings'), ['pics' => [UlGroup::Kolaka->value => $this->financeStaff->id]])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->manager)
            ->post(route('cash-cards.approve', $card), ['note' => 'Lanjut'])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(CashCardState::DiKeuangan, $card->state);
        $this->assertSame($this->financeStaff->id, $card->finance_pic_id);

        // The PIC Keuangan picks a PRK and an active COA; their descriptions follow.
        $plan = BudgetPlan::factory()->create(['prk_induk' => '2026.KD.1.01.001', 'prk_induk_description' => 'Pemeliharaan PLTD']);
        $coa = CoaRequest::factory()->active()->create(['description' => 'Belanja jasa pemeliharaan']);

        $this->actingAs($this->financeLead)
            ->put(route('cash-cards.finance', $card), ['prk_number' => $plan->prk_induk, 'coa_code' => $coa->coa_code, 'submit' => true])
            ->assertForbidden();
        $this->actingAs($this->financeStaff)
            ->put(route('cash-cards.finance', $card), ['prk_number' => 'TIDAK-ADA', 'coa_code' => $coa->coa_code, 'submit' => true])
            ->assertSessionHasErrors('prk_number');
        $this->actingAs($this->financeStaff)
            ->put(route('cash-cards.finance', $card), ['prk_number' => $plan->prk_induk, 'coa_code' => $coa->coa_code, 'submit' => true])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(CashCardState::MenungguTlKeuangan, $card->state);
        $this->assertSame($plan->description(), $card->prk_description);
        $this->assertSame('Belanja jasa pemeliharaan', $card->coa_description);

        // TL Keuangan, above the PIC, hands it back with a note ...
        $this->actingAs($this->financeStaff)->post(route('cash-cards.process', $card))->assertForbidden();
        $this->actingAs($this->financeLead)
            ->post(route('cash-cards.return-finance', $card), ['note' => ''])
            ->assertSessionHasErrors('note');
        $this->actingAs($this->financeLead)
            ->post(route('cash-cards.return-finance', $card), ['note' => 'COA salah'])
            ->assertSessionHasNoErrors();
        $this->assertSame(CashCardState::DiKeuangan, $card->refresh()->state);
        $this->assertSame('COA salah', $card->finance_return_note);

        // ... the PIC submits it again, and TL Keuangan processes it: the end.
        $this->actingAs($this->financeStaff)
            ->put(route('cash-cards.finance', $card), ['prk_number' => $plan->prk_induk, 'coa_code' => $coa->coa_code, 'submit' => true])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->financeLead)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('cash-cards/index')
                ->where('counts.awaiting', 1)
                ->where('cards.data.0.can.process', true));
        $this->actingAs($this->financeLead)
            ->post(route('cash-cards.process', $card))
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(CashCardState::Selesai, $card->state);
        $this->assertSame($this->financeLead->id, $card->processed_by);
        $this->assertNull($card->finance_return_note);
    }

    public function test_the_manager_returns_a_card_and_the_pengusul_corrects_and_resubmits_it(): void
    {
        $this->actingAs($this->proposer)->post(route('cash-cards.store'), $this->card());
        $card = CashCard::query()->sole();
        $this->assertSame(CashCardState::Draft, $card->state);
        $this->assertNull($card->number);

        // A draft stays with its pengusul.
        $this->actingAs($this->manager)
            ->get(route('cash-cards.index', ['view' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->where('counts.all', 0));

        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(['title' => 'Ganti oli'], submit: true))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->manager)
            ->post(route('cash-cards.return', $card), ['note' => ''])
            ->assertSessionHasErrors('note');
        $this->actingAs($this->manager)
            ->post(route('cash-cards.return', $card), ['note' => 'Volume kurang jelas'])
            ->assertSessionHasNoErrors();
        $this->assertSame(CashCardState::Dikembalikan, $card->refresh()->state);

        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(submit: true))
            ->assertSessionHasNoErrors();
        $card->refresh();
        $this->assertSame(CashCardState::MenungguManager, $card->state);
        $this->assertSame('CC/'.now()->format('Y').'/0001', $card->number);

        // Waiting on the manager, it is no longer the pengusul's to change or delete.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card())
            ->assertForbidden();
        $this->actingAs($this->proposer)
            ->delete(route('cash-cards.destroy', $card))
            ->assertForbidden();
    }

    public function test_each_user_sees_only_the_cards_of_their_part(): void
    {
        $other = User::factory()->pengusulUl($this->manager)->create();
        $otherUl = User::factory()->managerUl(UlGroup::Poasia)->create();

        CashCard::factory()->create(['proposed_by' => $this->proposer->id, 'ul_group' => UlGroup::Kolaka, 'manager_id' => $this->manager->id, 'state' => CashCardState::MenungguManager]);
        CashCard::factory()->create(['proposed_by' => $other->id, 'ul_group' => UlGroup::Kolaka, 'manager_id' => $this->manager->id, 'state' => CashCardState::MenungguManager]);

        $this->actingAs($this->proposer)
            ->get(route('cash-cards.index', ['view' => 'all']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.all', 1)
                ->where('locations', UlGroup::Kolaka->locations())
                ->where('canCreate', true));
        $this->actingAs($this->manager)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.awaiting', 2)
                ->where('canCreate', false)
                ->where('cards.data.0.can.decide', true));
        $this->actingAs($otherUl)
            ->get(route('cash-cards.index', ['view' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->where('counts.all', 0));
        $this->actingAs($this->admin)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.all', 2)
                ->has('settings.groups', 4));

        // A role outside the flow does not open the menu.
        $this->actingAs(User::factory()->planner()->create())
            ->get(route('cash-cards.index'))
            ->assertForbidden();
    }

    public function test_the_manager_ul_and_pengusul_ul_only_reach_the_cash_card_menu(): void
    {
        foreach ([$this->manager, $this->proposer] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('cash-cards.index'));
            $this->actingAs($user)
                ->get(route('cash-cards.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('auth.permissions.cashCardOnly', true)
                    ->where('auth.permissions.cashCards', true));
            $this->actingAs($user)->get(route('profile.edit'))->assertOk();

            foreach (['procurements.index', 'proposals.index', 'approvals.index', 'monitoring.index', 'coa-requests.index'] as $page) {
                $this->actingAs($user)->get(route($page))->assertForbidden();
            }
        }

        // Others keep their own dashboard, and Keuangan gets the menu too.
        $this->actingAs($this->financeStaff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions.cashCardOnly', false)
                ->where('auth.permissions.cashCards', true));
    }

    public function test_the_administrator_creates_manager_ul_and_pengusul_ul_accounts(): void
    {
        $account = fn (array $attributes): array => [
            'name' => 'Akun UL',
            'email' => fake()->unique()->safeEmail(),
            'position' => null,
            'is_active' => true,
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
            ...$attributes,
        ];

        // A Manager UL leads one UL.
        $this->actingAs($this->admin)
            ->post(route('users.store'), $account(['role' => UserRole::ManagerUl->value]))
            ->assertSessionHasErrors('ul_group');
        $this->actingAs($this->admin)
            ->post(route('users.store'), $account(['email' => 'mgr.wuawua@upkendari.test', 'role' => UserRole::ManagerUl->value, 'ul_group' => UlGroup::WuaWua->value]))
            ->assertSessionHasNoErrors();
        $manager = User::query()->where('email', 'mgr.wuawua@upkendari.test')->sole();
        $this->assertSame(UlGroup::WuaWua, $manager->ul_group);

        // A pengusul UL sits under a Manager UL.
        $this->actingAs($this->admin)
            ->post(route('users.store'), $account(['role' => UserRole::PengusulUl->value]))
            ->assertSessionHasErrors('team_leader_id');
        $this->actingAs($this->admin)
            ->post(route('users.store'), $account(['role' => UserRole::PengusulUl->value, 'team_leader_id' => $this->financeLead->id]))
            ->assertSessionHasErrors('team_leader_id');
        $this->actingAs($this->admin)
            ->post(route('users.store'), $account(['email' => 'staf.wuawua@upkendari.test', 'role' => UserRole::PengusulUl->value, 'team_leader_id' => $manager->id, 'ul_group' => UlGroup::BauBau->value]))
            ->assertSessionHasNoErrors();

        $proposer = User::query()->where('email', 'staf.wuawua@upkendari.test')->sole();
        // Only a Manager UL keeps a UL; the pengusul follows its manager's.
        $this->assertNull($proposer->ul_group);
        $this->assertSame(UlGroup::WuaWua, $proposer->cashCardGroup());
    }

    public function test_the_rincian_pekerjaan_sets_the_value_and_is_kept_in_order(): void
    {
        // An item missing its volume, unit or price.
        // Group headings are not used on a cash card.
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['item_rows' => [
                ['kind' => 'group', 'description' => 'Material'],
                ['kind' => 'item', 'description' => 'Filter oli', 'volume' => 1, 'unit' => 'Pcs', 'unit_price' => 100_000],
            ]]))
            ->assertSessionHasErrors('item_rows.0.kind');
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['item_rows' => [['kind' => 'item', 'description' => 'Filter oli', 'volume' => null, 'unit' => '', 'unit_price' => null]]]))
            ->assertSessionHasErrors(['item_rows.0.volume', 'item_rows.0.unit', 'item_rows.0.unit_price']);
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['item_rows' => [['kind' => 'item', 'description' => 'Gratis', 'volume' => 1, 'unit' => 'Ls', 'unit_price' => 0]]]))
            ->assertSessionHasErrors('item_rows');
        $this->assertSame(0, CashCard::query()->count());

        // A value, volume and unit typed by hand are ignored: the total of the
        // items wins, and the card keeps no volume or unit of its own.
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['value' => 1, 'volume' => 3, 'unit_of_measure' => 'Ls']))
            ->assertSessionHasNoErrors();

        $card = CashCard::query()->sole();
        $this->assertNull($card->volume);
        $this->assertNull($card->unit_of_measure);
        $this->assertSame(CashCardState::Draft, $card->state);
        $this->assertSame('12500000.00', $card->value);
        $this->assertSame(
            [['item', 'Filter oli', '2000000.00'], ['item', 'Jasa penggantian', '2500000.00']],
            $card->items->map(fn ($item) => [$item->kind, $item->description, $item->unit_price])->all(),
        );

        // Changing the card replaces its items, and the value follows.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(['item_rows' => [
                ['kind' => 'item', 'description' => 'Oli mesin', 'volume' => 2.5, 'unit' => 'Liter', 'unit_price' => 100_000],
            ]]))
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame('250000.00', $card->value);
        $this->assertSame(['Oli mesin'], $card->items->pluck('description')->all());
        $this->assertSame(1, CashCardItem::query()->count());

        // The page hands the items over; deleting the card takes them along.
        $this->actingAs($this->proposer)
            ->get(route('cash-cards.index', ['view' => 'all']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cards.data.0.items.0.description', 'Oli mesin')
                ->where('cards.data.0.items.0.volume', 2.5)
                ->where('cards.data.0.items.0.unit_price', 100000));

        $this->actingAs($this->proposer)->delete(route('cash-cards.destroy', $card))->assertSessionHasNoErrors();
        $this->assertSame(0, CashCardItem::query()->count());
    }

    public function test_a_card_without_rincian_takes_its_own_value_volume_and_unit(): void
    {
        $plain = ['title' => 'Jasa kebersihan', 'location' => 'Central', 'period_year' => 2026, 'period_month' => 11, 'submit' => false];

        // Without a Rincian Pekerjaan, the value, volume and unit are required.
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), [...$plain, 'item_rows' => []])
            ->assertSessionHasErrors(['value', 'volume', 'unit_of_measure']);
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), [...$plain, 'value' => 0, 'volume' => 1, 'unit_of_measure' => 'Ls'])
            ->assertSessionHasErrors('value');
        $this->assertSame(0, CashCard::query()->count());

        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), [...$plain, 'value' => 3_000_000, 'volume' => 2, 'unit_of_measure' => 'Bulan', 'item_rows' => []])
            ->assertSessionHasNoErrors();

        $card = CashCard::query()->sole();
        $this->assertSame('3000000.00', $card->value);
        $this->assertSame('2.00', $card->volume);
        $this->assertSame('Bulan', $card->unit_of_measure);
        $this->assertCount(0, $card->items);

        // Adding a Rincian later switches it over to the items' total.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), [...$plain, 'item_rows' => [
                ['kind' => 'item', 'description' => 'Petugas', 'volume' => 2, 'unit' => 'Orang', 'unit_price' => 750_000],
            ]])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame('1500000.00', $card->value);
        $this->assertNull($card->volume);

        // And removing it asks for the card's own figures again.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), [...$plain, 'item_rows' => []])
            ->assertSessionHasErrors(['value', 'volume', 'unit_of_measure']);
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), [...$plain, 'value' => 900_000, 'volume' => 1, 'unit_of_measure' => 'Ls'])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame('900000.00', $card->value);
        $this->assertSame('Ls', $card->unit_of_measure);
        $this->assertSame(0, CashCardItem::query()->count());

        $this->actingAs($this->proposer)
            ->get(route('cash-cards.index', ['view' => 'all']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cards.data.0.volume', 1)
                ->where('cards.data.0.unit_of_measure', 'Ls')
                ->where('cards.data.0.items', []));
    }

    public function test_each_role_exports_the_cards_it_sees_as_an_excel_table(): void
    {
        $withItems = CashCard::factory()->create([
            'number' => 'CC/2026/0001',
            'title' => 'Perbaikan pompa',
            'ul_group' => UlGroup::Kolaka,
            'location' => 'PLTM Mikuasi',
            'period_year' => 2026,
            'period_month' => 12,
            'value' => 1_250_000,
            'volume' => null,
            'unit_of_measure' => null,
            'state' => CashCardState::MenungguTlKeuangan,
            'proposed_by' => $this->proposer->id,
            'manager_id' => $this->manager->id,
            'finance_pic_id' => $this->financeStaff->id,
            'prk_number' => '2026.KD.1.01.001',
            'coa_code' => '5.1.01',
        ]);
        CashCardItem::factory()->for($withItems)->create(['sort_order' => 0, 'description' => 'Seal pompa', 'volume' => 2, 'unit' => 'Pcs', 'unit_price' => 500_000]);
        CashCardItem::factory()->for($withItems)->create(['sort_order' => 1, 'description' => 'Jasa', 'volume' => 1, 'unit' => 'Ls', 'unit_price' => 250_000]);

        $otherManager = User::factory()->managerUl(UlGroup::BauBau)->create();
        $otherProposer = User::factory()->pengusulUl($otherManager)->create();
        CashCard::factory()->create([
            'title' => 'Sewa genset',
            'ul_group' => UlGroup::BauBau,
            'location' => 'Central',
            'period_year' => 2025,
            'period_month' => 3,
            'value' => 4_000_000,
            'volume' => 2,
            'unit_of_measure' => 'Bulan',
            'proposed_by' => $otherProposer->id,
        ]);

        // Pengusul, Manager UL, staf keuangan and TL keuangan each get the card they work on.
        foreach ([$this->proposer, $this->manager, $this->financeStaff, $this->financeLead] as $user) {
            [$cards, $items] = $this->exported($user, ['view' => 'all']);

            $this->assertCount(3, $cards, $user->role->label());
            $this->assertSame(['NO', 'NOMOR', 'JUDUL PEKERJAAN'], array_slice($cards[0], 0, 3));
            $this->assertSame(['CC/2026/0001', 'Perbaikan pompa', 'Kolaka'], [$cards[1][1], $cards[1][2], substr((string) $cards[1][3], -6)]);
            $this->assertSame('Desember 2026', $cards[1][5]);
            $this->assertSame('Rincian (2 item)', $cards[1][7]);
            $this->assertEquals(1_250_000, $cards[1][8]);
            $this->assertSame('TOTAL (1 cash card)', $cards[2][7]);

            $this->assertCount(4, $items);
            $this->assertSame(['Desember 2026', 'Seal pompa', 'Jasa'], [$items[1][4], $items[1][5], $items[2][5]]);
            $this->assertEquals(1_000_000, $items[1][9]);
            $this->assertEquals(1_250_000, $items[3][9]);
        }

        // Another UL's Manager sees nothing (its card is still a draft); its pengusul sees its own.
        $this->assertCount(2, $this->exported($otherManager, ['view' => 'all'])[0]);
        [$cards] = $this->exported($otherProposer, ['view' => 'all']);
        $this->assertSame(['Sewa genset', 2, 'Bulan'], [$cards[1][2], $cards[1][6], $cards[1][7]]);

        // The filters on screen apply, and the administrator gets every card.
        $this->assertCount(2, $this->exported($this->proposer, ['view' => 'all', 'search' => 'genset'])[0]);
        $this->assertCount(2, $this->exported($this->financeLead, ['view' => 'all', 'state' => CashCardState::Selesai->value])[0]);
        $this->assertCount(3, $this->exported($this->financeLead, ['view' => 'mine'])[0]);
        $this->assertCount(4, $this->exported($this->admin, ['view' => 'all'])[0]);

        // The period picks the cards: by year, by month, or both.
        $this->assertCount(3, $this->exported($this->admin, ['view' => 'all', 'year' => '2026'])[0]);
        $this->assertCount(3, $this->exported($this->admin, ['view' => 'all', 'year' => '2025', 'month' => '3'])[0]);
        $this->assertCount(2, $this->exported($this->admin, ['view' => 'all', 'year' => '2025', 'month' => '12'])[0]);
        // The period is in the file's name.
        $this->assertStringContainsString(
            'cash-card-2026-12-',
            (string) $this->actingAs($this->admin)
                ->get(route('cash-cards.export', ['view' => 'all', 'year' => '2026', 'month' => '12']))
                ->headers->get('content-disposition'),
        );
        $this->actingAs($this->admin)
            ->get(route('cash-cards.index', ['view' => 'all', 'month' => '3']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.month', 3)
                ->where('cards.data.0.title', 'Sewa genset')
                ->where('cards.data.0.period_label', 'Maret 2025')
                ->has('cards.data', 1)
                ->where('filterYears', fn ($years) => collect($years)->contains(2025)));

        // Without the Cash Card menu, no export.
        $this->actingAs(User::factory()->role(UserRole::PicPerencana)->create())
            ->get(route('cash-cards.export'))
            ->assertForbidden();
    }

    /**
     * The rows of both sheets of the user's Excel export.
     *
     * @param  array<string, string>  $query
     * @return array{0: list<list<mixed>>, 1: list<list<mixed>>}
     */
    protected function exported(User $user, array $query): array
    {
        $response = $this->actingAs($user)
            ->get(route('cash-cards.export', $query))
            ->assertOk()
            ->assertDownload();

        $reader = new Reader;
        $reader->open($response->baseResponse->getFile()->getPathname());
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];

            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }

            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();

        $this->assertSame(['Cash Card', 'Rincian Pekerjaan'], array_keys($sheets));

        return [$sheets['Cash Card'], $sheets['Rincian Pekerjaan']];
    }

    public function test_a_card_is_raised_for_a_period(): void
    {
        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['period_year' => null, 'period_month' => 13]))
            ->assertSessionHasErrors(['period_year', 'period_month']);
        $this->assertSame(0, CashCard::query()->count());

        $this->actingAs($this->proposer)
            ->post(route('cash-cards.store'), $this->card(['period_year' => 2027, 'period_month' => 1]))
            ->assertSessionHasNoErrors();

        $card = CashCard::query()->sole();
        $this->assertSame([2027, 1, 'Januari 2027'], [$card->period_year, $card->period_month, $card->periodLabel()]);

        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(['period_year' => 2026, 'period_month' => 12]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Desember 2026', $card->refresh()->periodLabel());

        // The form offers last year to next year.
        $year = (int) now()->format('Y');
        $this->actingAs($this->proposer)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page->where('periodYears', [$year - 1, $year, $year + 1]));
    }

    public function test_keuangan_and_tl_keuangan_return_an_approved_card_to_its_pengusul_to_be_fixed(): void
    {
        CashCardSettings::update([UlGroup::Kolaka->value => $this->financeStaff->id], $this->admin);
        $plan = BudgetPlan::factory()->create(['prk_induk' => '2026.KD.1.01.001']);
        $coa = CoaRequest::factory()->active()->create();

        $this->actingAs($this->proposer)->post(route('cash-cards.store'), $this->card(submit: true))->assertSessionHasNoErrors();
        $card = CashCard::query()->sole();
        $this->actingAs($this->manager)->post(route('cash-cards.approve', $card))->assertSessionHasNoErrors();

        // At Staf Keuangan: the PIC (and still the Manager UL) may hand it back; TL Keuangan not yet.
        $card->refresh();
        $this->assertTrue($this->financeStaff->can('returnToProposer', $card));
        $this->assertTrue($this->manager->can('returnToProposer', $card));
        $this->assertFalse($this->financeLead->can('returnToProposer', $card));
        $this->assertFalse($this->proposer->can('returnToProposer', $card));
        $this->actingAs($this->financeLead)
            ->post(route('cash-cards.return', $card), ['note' => 'x'])
            ->assertForbidden();

        $this->actingAs($this->financeStaff)
            ->post(route('cash-cards.return', $card), ['note' => ''])
            ->assertSessionHasErrors('note');
        $this->actingAs($this->financeStaff)
            ->post(route('cash-cards.return', $card), ['note' => 'Unit salah, mohon diperbaiki'])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(CashCardState::Dikembalikan, $card->state);
        $this->assertSame([$this->financeStaff->id, CashCardState::DiKeuangan->value, 'Unit salah, mohon diperbaiki'], [$card->returned_by, $card->returned_from, $card->return_note]);
        $this->assertTrue($this->proposer->can('update', $card));
        $this->actingAs($this->proposer)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cards.data.0.returned_from', 'Staf Keuangan')
                ->where('cards.data.0.return_note', 'Unit salah, mohon diperbaiki')
                ->where('cards.data.0.can.update', true));

        // Fixed and raised again, it starts the whole road anew from the Manager UL.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(['location' => 'PLTD Lanipa Nipa'], submit: true))
            ->assertSessionHasNoErrors();
        $card->refresh();
        $this->assertSame(CashCardState::MenungguManager, $card->state);
        $this->assertNull($card->manager_decided_at);

        $this->actingAs($this->manager)->post(route('cash-cards.approve', $card))->assertSessionHasNoErrors();
        $this->actingAs($this->financeStaff)
            ->put(route('cash-cards.finance', $card), ['prk_number' => $plan->prk_induk, 'coa_code' => $coa->coa_code, 'submit' => true])
            ->assertSessionHasNoErrors();

        // At TL Keuangan: TL Keuangan, the PIC and the Manager UL may still hand it back.
        $card->refresh();
        $this->assertSame(CashCardState::MenungguTlKeuangan, $card->state);
        $this->assertTrue($this->financeLead->can('returnToProposer', $card));
        $this->assertTrue($this->financeStaff->can('returnToProposer', $card));
        $this->assertTrue($this->manager->can('returnToProposer', $card));

        // Even processed, TL Keuangan (and the administrator) may return it; the others no longer.
        $this->actingAs($this->financeLead)->post(route('cash-cards.process', $card))->assertSessionHasNoErrors();
        $card->refresh();
        $this->assertSame(CashCardState::Selesai, $card->state);
        $this->assertFalse($this->financeStaff->can('returnToProposer', $card));
        $this->assertFalse($this->manager->can('returnToProposer', $card));
        $this->assertTrue($this->admin->can('returnToProposer', $card));

        $this->actingAs($this->financeLead)
            ->post(route('cash-cards.return', $card), ['note' => 'Nilai keliru'])
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(CashCardState::Dikembalikan, $card->state);
        $this->assertSame([$this->financeLead->id, CashCardState::Selesai->value], [$card->returned_by, $card->returned_from]);

        // Raised again, the earlier processing is cleared; the PRK and COA stay for Keuangan to check.
        $this->actingAs($this->proposer)
            ->put(route('cash-cards.update', $card), $this->card(submit: true))
            ->assertSessionHasNoErrors();
        $card->refresh();
        $this->assertSame(CashCardState::MenungguManager, $card->state);
        $this->assertNull($card->processed_at);
        $this->assertNull($card->finance_submitted_at);
        $this->assertSame($plan->prk_induk, $card->prk_number);

        // The hand-back is in the Excel too.
        $this->assertStringContainsString('Nilai keliru', (string) $this->exported($this->admin, ['view' => 'all'])[0][1][23]);
    }

    public function test_the_seeder_creates_the_four_manager_ul_accounts(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertSame(
            [UlGroup::BauBau, UlGroup::Kolaka, UlGroup::Poasia, UlGroup::WuaWua],
            User::query()->where('email', 'like', 'manager.ul.%')->orderBy('ul_group')->get()->pluck('ul_group')->all(),
        );
        $this->assertSame(4, User::query()->where('role', UserRole::ManagerUl->value)->where('email', 'like', 'manager.ul.%')->count());
    }

    public function test_the_seeder_creates_a_pengusul_cash_card_under_each_manager_ul(): void
    {
        $this->seed(UserSeeder::class);
        // Seeding twice keeps the accounts and their manager in place.
        $this->seed(UserSeeder::class);

        $proposers = User::query()->where('email', 'like', 'pengusul.ul.%')->with('teamLeader')->get()->keyBy('email');

        $this->assertCount(4, $proposers);

        foreach (['wuawua' => UlGroup::WuaWua, 'poasia' => UlGroup::Poasia, 'kolaka' => UlGroup::Kolaka, 'baubau' => UlGroup::BauBau] as $slug => $group) {
            $proposer = $proposers["pengusul.ul.{$slug}@upkendari.test"];

            $this->assertSame(UserRole::PengusulUl, $proposer->role);
            $this->assertSame("manager.ul.{$slug}@upkendari.test", $proposer->teamLeader?->email);
            $this->assertSame($group, $proposer->cashCardGroup());
            $this->assertTrue($proposer->can('create', CashCard::class));
        }
    }

    /**
     * A cash card's fields, at a plant of the Kolaka UL.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function card(array $overrides = [], bool $submit = false): array
    {
        return [
            'title' => 'Pembelian filter oli',
            'location' => 'PLTM Mikuasi',
            'period_year' => 2026,
            'period_month' => 12,
            // 5 x 2.000.000 + 1 x 2.500.000 = 12.500.000.
            'item_rows' => [
                ['kind' => 'item', 'description' => 'Filter oli', 'volume' => 5, 'unit' => 'Pcs', 'unit_price' => 2_000_000],
                ['kind' => 'item', 'description' => 'Jasa penggantian', 'volume' => 1, 'unit' => 'Ls', 'unit_price' => 2_500_000],
            ],
            'submit' => $submit,
            ...$overrides,
        ];
    }
}
