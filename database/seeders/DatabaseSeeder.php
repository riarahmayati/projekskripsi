<?php

namespace Database\Seeders;

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\MusimTanam;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Mengisi data awal agar aplikasi bisa langsung dipakai.
     *
     * Data petani tidak diisi di sini karena memuat data pribadi (NIK, KK).
     * Seeder aman dijalankan berulang kali.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'ketua'],
            ['name' => 'Ketua Poktan', 'password' => 'password'],
        );

        foreach (['Padi', 'Jagung', 'Kedelai', 'Tebu'] as $namaKomoditas) {
            Komoditas::firstOrCreate(['nama' => $namaKomoditas]);
        }

        foreach (['Urea', 'NPK', 'NPK Formula', 'Organik', 'ZA'] as $namaPupuk) {
            JenisPupuk::firstOrCreate(['nama' => $namaPupuk]);
        }

        foreach ([1, 2, 3] as $periode) {
            MusimTanam::firstOrCreate(['tahun' => 2026, 'periode' => $periode]);
        }

        $this->isiAturanDosis2026();
    }

    /**
     * Dosis direkonstruksi dari PDF RDKK 2026 Poktan Cangkringmalang
     * (cocok untuk seluruh 52 petani Padi dan 52 petani Jagung).
     * Belum dicocokkan dengan lampiran regulasi.
     */
    private function isiAturanDosis2026(): void
    {
        /** @var array<int, array{0: string, 1: string, 2: int}> $daftarDosis */
        $daftarDosis = [
            ['Padi', 'Urea', 275],
            ['Padi', 'NPK', 250],
            ['Jagung', 'Urea', 250],
            ['Jagung', 'NPK', 300],
        ];

        foreach ($daftarDosis as [$namaKomoditas, $namaPupuk, $dosisKgPerHa]) {
            AturanDosis::updateOrCreate(
                [
                    'kecamatan' => config('poktan.kecamatan'),
                    'komoditas_id' => Komoditas::where('nama', $namaKomoditas)->value('id'),
                    'jenis_pupuk_id' => JenisPupuk::where('nama', $namaPupuk)->value('id'),
                    'tahun' => 2026,
                ],
                [
                    'dosis_kg_per_ha' => $dosisKgPerHa,
                    'sumber' => 'Rekonstruksi dari PDF RDKK 2026 (perlu dicocokkan dengan regulasi)',
                ],
            );
        }
    }
}