<?php

namespace Database\Factories;

use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkDirector;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nid' => strtoupper(fake()->unique()->bothify('########??')),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::PicPerencana,
            'position' => null,
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user holds the given role.
     */
    public function role(UserRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }

    /**
     * Indicate that the user is the Manager UP, who monitors every job.
     */
    public function manager(): static
    {
        return $this->role(UserRole::Manager);
    }

    /**
     * Indicate that the user is the Manager UL of the given UL.
     */
    public function managerUl(UlGroup $group): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::ManagerUl,
            'ul_group' => $group,
        ]);
    }

    /**
     * Indicate that the user monitors procurements for the given UL without file access.
     *
     * @param  list<int>  $targetUnitIds
     */
    public function pemantauUl(UlGroup $group, array $targetUnitIds = []): static
    {
        $factory = $this->state(fn (array $attributes) => [
            'role' => UserRole::PemantauUl,
            'ul_group' => $group,
        ]);

        if ($targetUnitIds === []) {
            return $factory;
        }

        return $factory->afterCreating(function (User $user) use ($targetUnitIds): void {
            $user->monitoredTargetUnits()->sync($targetUnitIds);
        });
    }

    /**
     * Indicate that the user raises cash cards under the given Manager UL.
     */
    public function pengusulUl(User $manager): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::PengusulUl,
            'team_leader_id' => $manager->id,
        ]);
    }

    /**
     * Indicate that the user manages the system configuration.
     */
    public function administrator(): static
    {
        return $this->role(UserRole::Administrator);
    }

    /**
     * Indicate that the user leads the procurement team.
     */
    public function teamLeaderPengadaan(): static
    {
        return $this->role(UserRole::TeamLeaderPengadaan);
    }

    /**
     * Indicate that the user leads the ICC team.
     */
    public function teamLeaderIcc(): static
    {
        return $this->role(UserRole::TeamLeaderIcc);
    }

    /**
     * Alias for backward compatibility in tests.
     */
    public function teamLeader(): static
    {
        return $this->teamLeaderPengadaan();
    }

    /**
     * Indicate that the user is a planning PIC.
     */
    public function planner(): static
    {
        return $this->role(UserRole::PicPerencana);
    }

    /**
     * Indicate that the user is an execution PIC.
     */
    public function executor(): static
    {
        return $this->role(UserRole::PicPelaksana);
    }

    /**
     * Indicate that the user proposes work for a division.
     */
    public function proposer(WorkDirector $division): static
    {
        return $this->role(UserRole::Pengusul)->state(['work_director_id' => $division->id]);
    }

    /**
     * Indicate that the user approves the work proposals of a division.
     */
    public function workDirector(WorkDirector $division): static
    {
        return $this->role(UserRole::DireksiPekerjaan)->state(['work_director_id' => $division->id]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
