<?php

namespace Database\Factories;

use App\Models\Lahan;
use App\Models\Petani;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data lahan palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Lahan>
 */
class LahanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'petani_id' => Petani::factory(),
            'nomor_sppt' => fake()->numerify('004.001-0###.0'),
            'luas_m2' => fake()->numberBetween(500, 5000),
            'status_kepemilikan' => 'pemilik',
            'koordinat' => '-7.480936,112.342861',
            'keterangan' => null,
        ];
    }
}