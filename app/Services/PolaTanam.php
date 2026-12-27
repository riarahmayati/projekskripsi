<?php

namespace App\Services;

use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\RealisasiTanam;
use Illuminate\Support\Facades\DB;

/**
 * Pengisian cepat rencana tanam dan realisasi tanam.
 *
 * Latar belakang (wawancara ketua poktan): dalam pengajuan, komoditas semua petani
 * disamaratakan (Padi–Padi–Jagung) agar mudah, padahal di lapangan tiap petani bisa berbeda.
 * Sistem tetap menyediakan cara cepat itu, lalu ketua cukup mengubah petani yang berbeda.
 */
class PolaTanam
{
    /**
     * Mengisi rencana tanam semua bidang lahan petani aktif pada satu tahun.
     *
     * @param  array<int, int|null>  $polaPerPeriode  periode musim tanam => komoditas_id (null = periode itu tidak diisi)
     * @param  bool  $timpa  true = rencana yang sudah ada ikut diganti; false = hanya bidang yang belum diisi
     * @param  bool  $ikutiRealisasi  true = bidang yang punya realisasi pada periode yang sama tahun sebelumnya
     *                                mengikuti realisasi itu; bidang lain memakai pola
     * @return array{diisi: int, dilewati: int, musim_tidak_ada: list<int>}
     */
    public function terapkanPola(int $tahun, array $polaPerPeriode, bool $timpa, bool $ikutiRealisasi): array
    {
        $hasil = ['diisi' => 0, 'dilewati' => 0, 'musim_tidak_ada' => []];

        $musimTahunIni = MusimTanam::where('tahun', $tahun)->get()->keyBy('periode');
        $musimTahunLalu = MusimTanam::where('tahun', $tahun - 1)->get()->keyBy('periode');
        $daftarLahan = Lahan::query()->whereHas('petani', fn ($query) => $query->where('aktif', true))->get();

        DB::transaction(function () use (&$hasil, $polaPerPeriode, $timpa, $ikutiRealisasi, $musimTahunIni, $musimTahunLalu, $daftarLahan) {
            foreach ($polaPerPeriode as $periode => $komoditasId) {
                if ($komoditasId === null) {
                    continue;
                }

                $musimTanam = $musimTahunIni->get($periode);

                if ($musimTanam === null) {
                    $hasil['musim_tidak_ada'][] = (int) $periode;

                    continue;
                }

                $sudahDiisi = PenggunaanLahan::where('musim_tanam_id', $musimTanam->id)->pluck('lahan_id')->flip();
                $realisasiLalu = $ikutiRealisasi && $musimTahunLalu->has($periode)
                    ? RealisasiTanam::where('musim_tanam_id', $musimTahunLalu->get($periode)->id)->get()->keyBy('lahan_id')
                    : collect();

                foreach ($daftarLahan as $lahan) {
                    if ($sudahDiisi->has($lahan->id) && ! $timpa) {
                        $hasil['dilewati']++;

                        continue;
                    }

                    $realisasi = $realisasiLalu->get($lahan->id);

                    // Tahun lalu bidang ini tidak ditanami: rencananya dikosongkan.
                    if ($realisasi !== null && ! $realisasi->ditanam) {
                        PenggunaanLahan::where('lahan_id', $lahan->id)->where('musim_tanam_id', $musimTanam->id)->delete();

                        continue;
                    }

                    PenggunaanLahan::updateOrCreate(
                        ['lahan_id' => $lahan->id, 'musim_tanam_id' => $musimTanam->id],
                        [
                            'komoditas_id' => $realisasi?->komoditas_id ?? $komoditasId,
                            'luas_tanam_m2' => min($realisasi?->luas_tanam_m2 ?? $lahan->luas_m2, $lahan->luas_m2),
                        ],
                    );
                    $hasil['diisi']++;
                }
            }
        });

        return $hasil;
    }

    /**
     * Mencatat realisasi "sama dengan rencana" untuk bidang yang punya rencana tetapi belum dicatat realisasinya.
     * Realisasi yang sudah dicatat tidak diubah. Mengembalikan jumlah bidang yang dicatat.
     */
    public function samakanRealisasiDenganRencana(MusimTanam $musimTanam): int
    {
        $sudahDicatat = RealisasiTanam::where('musim_tanam_id', $musimTanam->id)->pluck('lahan_id')->flip();
        $jumlah = 0;

        DB::transaction(function () use ($musimTanam, $sudahDicatat, &$jumlah) {
            foreach (PenggunaanLahan::where('musim_tanam_id', $musimTanam->id)->get() as $rencana) {
                if ($sudahDicatat->has($rencana->lahan_id)) {
                    continue;
                }

                RealisasiTanam::create([
                    'lahan_id' => $rencana->lahan_id,
                    'musim_tanam_id' => $musimTanam->id,
                    'ditanam' => true,
                    'komoditas_id' => $rencana->komoditas_id,
                    'luas_tanam_m2' => $rencana->luas_tanam_m2,
                ]);
                $jumlah++;
            }
        });

        return $jumlah;
    }
}