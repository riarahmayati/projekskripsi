<?php

namespace Database\Factories;

use App\Models\Desa;
use App\Models\Dusun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data dusun palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Dusun>
 */
class DusunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'nama' => 'Dusun '.fake()->unique()->numberBetween(1, 99999),
        ];
    }
}