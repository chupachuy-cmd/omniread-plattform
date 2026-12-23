<?php

namespace Database\Factories;

use App\Models\User;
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
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_CLIENT,
            'client_type' => User::CLIENT_TYPE_AUTHOR_SIMPLE,
            'organization_name' => null,
            'country_code' => 'ES',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Configure the user as an internal OmniRead Studio administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_ADMIN,
            'client_type' => null,
            'organization_name' => 'OmniRead Studio',
        ]);
    }

    /**
     * Configure the user as an express/simple author client.
     */
    public function authorSimple(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_CLIENT,
            'client_type' => User::CLIENT_TYPE_AUTHOR_SIMPLE,
            'organization_name' => null,
        ]);
    }

    /**
     * Configure the user as a publisher client.
     */
    public function publisher(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_CLIENT,
            'client_type' => User::CLIENT_TYPE_PUBLISHER,
            'organization_name' => fake()->company().' Ediciones',
        ]);
    }
}
