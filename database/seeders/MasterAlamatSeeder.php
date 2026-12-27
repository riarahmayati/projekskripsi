<?php

namespace Database\Seeders;

use App\Models\Desa;
use Illuminate\Database\Seeder;

/**
 * Master alamat wilayah penelitian (hasil konfirmasi ke Ketua Poktan Cangkringmalang):
 *  - Desa Carangrejo terdiri dari 6 dusun; setiap dusun punya satu poktan.
 *  - Dusun Gongseng termasuk Desa Pojokrejo. Sebagian petani beralamat di sana tetapi
 *    menjadi anggota Poktan Cangkringmalang karena lahannya di hamparan Cangkringmalang.
 */
class MasterAlamatSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const DUSUN_PER_DESA = [
        'Carangrejo' => ['Carangrejo', 'Cangkringmalang', 'Carangpranti', 'Carangpuspo', 'Kandangan', 'Kedungmulyo'],
        'Pojokrejo' => ['Gongseng'],
    ];

    public function run(): void
    {
        foreach (self::DUSUN_PER_DESA as $namaDesa => $daftarDusun) {
            $desa = Desa::firstOrCreate(
                ['nama' => $namaDesa, 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang'],
                ['provinsi' => 'Jawa Timur'],
            );

            foreach ($daftarDusun as $namaDusun) {
                $desa->dusun()->firstOrCreate(['nama' => $namaDusun]);
            }
        }
    }
}