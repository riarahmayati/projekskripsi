<?php

namespace Database\Factories;

use App\Models\Desa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data desa palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Desa>
 */
class DesaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Desa '.fake()->unique()->numberBetween(1, 99999),
            'kecamatan' => 'Kesamben',
            'kabupaten' => 'Jombang',
            'provinsi' => 'Jawa Timur',
        ];
    }
}