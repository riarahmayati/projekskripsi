<?php

namespace Database\Factories;

use App\Models\Gapoktan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data gapoktan palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Gapoktan>
 */
class GapoktanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Gapoktan '.fake()->unique()->lastName(),
            'desa' => 'Carangrejo',
            'kecamatan' => 'Kesamben',
            'kabupaten' => 'Jombang',
            'nama_ketua' => fake()->name(),
        ];
    }
}