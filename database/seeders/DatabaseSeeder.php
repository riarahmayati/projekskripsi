<?php

namespace Database\Seeders;

use App\Models\AturanDosis;
use App\Models\Desa;
use App\Models\Gapoktan;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Mengisi data awal agar aplikasi bisa langsung dipakai:
     * master alamat, Gapoktan Carangrejo beserta 6 poktan (satu per dusun),
     * tiga akun (satu per peran), dan data master setiap poktan.
     *
     * Akun bawaan (password semuanya "password"):
     *  - admin    : Super Admin
     *  - gapoktan : pengurus Gapoktan Carangrejo
     *  - ketua    : Ketua Poktan Dusun Cangkringmalang
     *
     * Data real anggota (52 petani RDKK 2026, lahan, kuota, kios) hanya ada untuk
     * Poktan Dusun Cangkringmalang dan diisi oleh DataRealCangkringmalangSeeder.
     * Seeder aman dijalankan berulang kali.
     */
    public function run(): void
    {
        $this->call(MasterAlamatSeeder::class);

        $desa = Desa::query()->where('nama', 'Carangrejo')->where('kecamatan', 'Kesamben')->firstOrFail();

        // Desa Carangrejo punya satu gapoktan yang membawahi poktan di 6 dusunnya.
        $gapoktan = Gapoktan::firstOrCreate(
            ['nama' => 'Carangrejo', 'desa_id' => $desa->id],
            ['desa' => $desa->nama, 'kecamatan' => $desa->kecamatan, 'kabupaten' => $desa->kabupaten],
        );

        // Setiap dusun punya satu poktan yang namanya mengikuti nama dusun.
        // Nama ketua poktan selain Cangkringmalang belum diketahui; dilengkapi Super Admin.
        foreach ($desa->dusun()->orderBy('id')->get() as $dusun) {
            $poktan = Poktan::firstOrCreate(
                ['nama' => "Poktan Dusun {$dusun->nama}", 'desa' => $desa->nama, 'kecamatan' => $desa->kecamatan],
                [
                    'gapoktan_id' => $gapoktan->id,
                    'dusun_id' => $dusun->id,
                    'dusun' => $dusun->nama,
                    'kabupaten' => $desa->kabupaten,
                    'nama_ketua' => $dusun->nama === 'Cangkringmalang' ? 'Ketua Poktan' : 'Belum diisi',
                ],
            );

            $poktan->buatDataAwal(2026);
        }

        $this->isiAturanDosis2026($desa->kecamatan);

        User::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'password' => 'password', 'peran' => User::PERAN_SUPER_ADMIN],
        );

        User::firstOrCreate(
            ['username' => 'gapoktan'],
            ['name' => 'Pengurus Gapoktan Carangrejo', 'password' => 'password', 'peran' => User::PERAN_GAPOKTAN, 'gapoktan_id' => $gapoktan->id],
        );

        User::firstOrCreate(
            ['username' => 'ketua'],
            [
                'name' => 'Ketua Poktan',
                'password' => 'password',
                'peran' => User::PERAN_POKTAN,
                'poktan_id' => Poktan::query()->where('nama', 'Poktan Dusun Cangkringmalang')->value('id'),
            ],
        );

        $this->call(DataRealCangkringmalangSeeder::class);
    }

    /**
     * Dosis direkonstruksi dari PDF RDKK 2026 Poktan Cangkringmalang
     * (cocok untuk seluruh 52 petani Padi dan 52 petani Jagung).
     * Belum dicocokkan dengan lampiran regulasi.
     */
    private function isiAturanDosis2026(string $kecamatan): void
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
                    'kecamatan' => $kecamatan,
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