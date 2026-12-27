<?php

namespace App\Services;

use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\RealisasiTanam;
use Illuminate\Support\Collection;

/**
 * Membandingkan rencana tanam (ajuan RDKK) dengan realisasi tanam di lapangan.
 * Sistem hanya menandai perbedaan; tidak mengubah rencana atau kuota.
 */
class PerbandinganTanam
{
    public const SESUAI = 'sesuai';

    public const BERBEDA = 'berbeda';

    public const SEBAGIAN = 'sebagian';

    public const BELUM = 'belum';

    /** Nama status untuk ditampilkan. */
    public const LABEL_STATUS = [
        self::SESUAI => 'Sesuai rencana',
        self::BERBEDA => 'Berbeda dari rencana',
        self::SEBAGIAN => 'Belum lengkap',
        self::BELUM => 'Belum dicatat',
    ];

    /**
     * Perbandingan per petani aktif yang memiliki bidang lahan.
     *
     * @return Collection<int, array{petani: Petani, status: string, bidang: Collection<int, array<string, mixed>>}>
     */
    public function perPetani(MusimTanam $musimTanam): Collection
    {
        $rencanaPerLahan = PenggunaanLahan::where('musim_tanam_id', $musimTanam->id)->with('komoditas')->get()->keyBy('lahan_id');
        $realisasiPerLahan = RealisasiTanam::where('musim_tanam_id', $musimTanam->id)->with('komoditas')->get()->keyBy('lahan_id');

        return Petani::query()
            ->where('aktif', true)
            ->whereHas('lahan')
            ->with('lahan')
            ->orderBy('nama')
            ->get()
            ->map(function (Petani $petani) use ($rencanaPerLahan, $realisasiPerLahan) {
                $bidang = $petani->lahan->map(fn (Lahan $lahan) => $this->bandingkanBidang(
                    $lahan,
                    $rencanaPerLahan->get($lahan->id),
                    $realisasiPerLahan->get($lahan->id),
                ));

                return ['petani' => $petani, 'status' => $this->statusPetani($bidang), 'bidang' => $bidang];
            });
    }

    /**
     * Total luas (m²) per komoditas: rencana dibandingkan realisasi.
     *
     * @return Collection<string, array{rencana_m2: int, realisasi_m2: int}>
     */
    public function luasPerKomoditas(MusimTanam $musimTanam): Collection
    {
        $rencana = PenggunaanLahan::where('musim_tanam_id', $musimTanam->id)->with('komoditas')->get()
            ->groupBy('komoditas.nama')->map->sum('luas_tanam_m2');
        $realisasi = RealisasiTanam::where('musim_tanam_id', $musimTanam->id)->where('ditanam', true)->with('komoditas')->get()
            ->groupBy('komoditas.nama')->map->sum('luas_tanam_m2');

        return $rencana->keys()->merge($realisasi->keys())->unique()->sort()->values()
            ->mapWithKeys(fn (string $komoditas) => [$komoditas => [
                'rencana_m2' => (int) $rencana->get($komoditas, 0),
                'realisasi_m2' => (int) $realisasi->get($komoditas, 0),
            ]]);
    }

    /**
     * IF realisasi belum dicatat THEN belum
     * ELSE IF komoditas dan luas realisasi sama dengan rencana
     *      (atau tidak diajukan dan memang tidak ditanami) THEN sesuai
     * ELSE berbeda
     *
     * @return array{lahan: Lahan, rencana: PenggunaanLahan|null, realisasi: RealisasiTanam|null, status: string}
     */
    private function bandingkanBidang(Lahan $lahan, ?PenggunaanLahan $rencana, ?RealisasiTanam $realisasi): array
    {
        $status = match (true) {
            $realisasi === null => self::BELUM,
            $rencana === null => $realisasi->ditanam ? self::BERBEDA : self::SESUAI,
            ! $realisasi->ditanam => self::BERBEDA,
            $realisasi->komoditas_id === $rencana->komoditas_id
                && $realisasi->luas_tanam_m2 === $rencana->luas_tanam_m2 => self::SESUAI,
            default => self::BERBEDA,
        };

        return ['lahan' => $lahan, 'rencana' => $rencana, 'realisasi' => $realisasi, 'status' => $status];
    }

    /**
     * Status petani dari status semua bidangnya.
     *
     * @param  Collection<int, array<string, mixed>>  $bidang
     */
    private function statusPetani(Collection $bidang): string
    {
        $daftarStatus = $bidang->pluck('status');

        return match (true) {
            $daftarStatus->every(fn (string $status) => $status === self::BELUM) => self::BELUM,
            $daftarStatus->contains(self::BELUM) => self::SEBAGIAN,
            $daftarStatus->contains(self::BERBEDA) => self::BERBEDA,
            default => self::SESUAI,
        };
    }
}