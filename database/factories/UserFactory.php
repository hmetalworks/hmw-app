<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => null,
            'gebruikersnaam' => fake()->unique()->userName(),
            'rol' => Rol::Medewerker,
            'actief' => true,
            'password' => static::$password ??= Hash::make('wachtwoord-test'),
            'remember_token' => Str::random(10),
        ];
    }

    public function kantoor(): static
    {
        return $this->state(fn () => [
            'rol' => Rol::Kantoor,
            'email' => fake()->unique()->safeEmail(),
            'gebruikersnaam' => null,
        ]);
    }

    public function werkplaats(): static
    {
        return $this->state(fn () => ['rol' => Rol::Werkplaats]);
    }

    public function medewerker(): static
    {
        return $this->state(fn () => ['rol' => Rol::Medewerker]);
    }

    public function inactief(): static
    {
        return $this->state(fn () => ['actief' => false]);
    }
}
