<?php

namespace Database\Factories;

use App\Models\Dusun;
use App\Models\Petani;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data petani palsu, hanya untuk pengujian otomatis.
 *
 * @extends Factory<Petani>
 */
class PetaniFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('3517############'),
            'no_kk' => fake()->numerify('3517############'),
            'nama' => strtoupper(fake()->firstName()),
            'tempat_lahir' => 'Jombang',
            'tanggal_lahir' => fake()->date('Y-m-d', '1990-01-01'),
            'nama_ibu_kandung' => strtoupper(fake()->firstNameFemale()),
            'dusun_id' => Dusun::factory(),
            'rt' => '001',
            'rw' => '002',
            'alamat' => null,
            'no_hp' => fake()->numerify('08##########'),
            'aktif' => true,
        ];
    }
}