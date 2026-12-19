<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\UserNidCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_their_nid(): void
    {
        $user = User::factory()->create(['nid' => '9413119FY']);

        $response = $this->post(route('login.store'), [
            'nid' => $user->nid,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_nid_login_is_case_insensitive_and_trimmed(): void
    {
        $user = User::factory()->create(['nid' => '0024045ZJY']);

        $response = $this->post(route('login.store'), [
            'nid' => '  0024045zjy  ',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_cannot_authenticate_using_email_anymore(): void
    {
        $user = User::factory()->create(['nid' => '9413119FY']);

        $this->post(route('login.store'), [
            'nid' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_authenticate_with_valid_nid(): void
    {
        $user = User::factory()->create([
            'nid' => '9413119FY',
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'nid' => $user->nid,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login'), [
            'nid' => $user->nid,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'nid' => $user->nid,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_users_are_rate_limited(): void
    {
        $user = User::factory()->create(['nid' => '9413119FY']);

        RateLimiter::increment(md5('login'.implode('|', [strtolower($user->nid), '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'nid' => $user->nid,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }

    public function test_nid_catalog_contains_67_unique_employee_nids(): void
    {
        $this->assertCount(67, UserNidCatalog::DIRECTORY);
        $this->assertCount(67, array_unique(array_values(UserNidCatalog::DIRECTORY)));
        $this->assertSame('0024045ZJY', UserNidCatalog::findByName('ARYAN PRAMANA'));
        $this->assertSame('9413119FY', UserNidCatalog::findByName('Himatullah'));
        $this->assertSame('92162576ZY', UserNidCatalog::findByName('Muhammad Amrullah'));
        $this->assertSame('8410392Z', UserNidCatalog::findByName('HUBERTUS TRI ADI NUGROHO'));
        $this->assertSame('8306062F', UserNidCatalog::findByName('RASID'));
        $this->assertSame('7494051F', UserNidCatalog::findByName('ZULKIFLIN'));
        $this->assertSame('8709015E', UserNidCatalog::findByName('SUKRI PENSI'));
        $this->assertSame('8908060F', UserNidCatalog::findByName('ABDUL RAHMAN KADIR'));
    }

    public function test_password_reset_migration_sets_all_existing_user_passwords_to_password(): void
    {
        $first = User::factory()->create([
            'nid' => '9413119FY',
            'password' => Hash::make('rahasia-lama-1'),
        ]);
        $second = User::factory()->create([
            'nid' => '8208003F',
            'password' => Hash::make('rahasia-lama-2'),
        ]);

        $migration = require database_path('migrations/2026_12_19_060520_reset_all_user_passwords_to_default.php');
        $migration->up();

        $this->assertTrue(Hash::check('password', $first->refresh()->password));
        $this->assertTrue(Hash::check('password', $second->refresh()->password));

        $this->post(route('login.store'), [
            'nid' => $first->nid,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($first);
    }
}
