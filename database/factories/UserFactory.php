<?php

namespace Database\Factories;

use App\Models\Gapoktan;
use App\Models\Poktan;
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
     * Bawaannya ketua poktan; setiap pengguna palsu otomatis dibuatkan poktannya sendiri.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'peran' => User::PERAN_POKTAN,
            'poktan_id' => Poktan::factory(),
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'aktif' => true,
        ];
    }

    /**
     * Akun Super Admin (tidak terikat poktan maupun gapoktan).
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'peran' => User::PERAN_SUPER_ADMIN,
            'poktan_id' => null,
            'gapoktan_id' => null,
        ]);
    }

    /**
     * Akun pengurus gapoktan. Tanpa argumen, gapoktannya dibuatkan otomatis.
     */
    public function gapoktan(?Gapoktan $gapoktan = null): static
    {
        return $this->state(fn () => [
            'peran' => User::PERAN_GAPOKTAN,
            'poktan_id' => null,
            'gapoktan_id' => $gapoktan?->id ?? Gapoktan::factory(),
        ]);
    }

    /**
     * Akun yang dinonaktifkan.
     */
    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}