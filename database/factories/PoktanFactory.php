<?php

namespace Database\Factories;

use App\Models\Poktan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data poktan palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Poktan>
 */
class PoktanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Poktan '.fake()->unique()->lastName(),
            'dusun' => 'Cangkringmalang',
            'desa' => 'Carangrejo',
            'kecamatan' => 'Kesamben',
            'kabupaten' => 'Jombang',
            'nama_ketua' => fake()->name(),
            'nama_ppl' => fake()->name(),
        ];
    }
}