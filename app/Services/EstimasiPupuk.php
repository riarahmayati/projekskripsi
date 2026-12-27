<?php

namespace App\Services;

use App\Models\AturanDosis;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use Illuminate\Support\Collection;

/**
 * Mesin inferensi Rule-Based System untuk estimasi kebutuhan pupuk.
 *
 * Urutan penalaran (forward chaining) untuk setiap petani pada satu musim tanam:
 *  1. Kumpulkan fakta: semua bidang yang ditanami, dikelompokkan per komoditas lalu dijumlahkan.
 *  2. R-01 batas luas: total ≤ 2 ha → normal; > 2 ha dengan satu komoditas → dipotong menjadi 2 ha;
 *     > 2 ha dengan lebih dari satu komoditas → perlu dicek, estimasi tidak dihitung.
 *  3. Cocokkan aturan dosis: kecamatan, komoditas, dan tahun yang sama.
 *  4. Hitung: kebutuhan = FLOOR(luas perhitungan × dosis), dibulatkan satu kali setelah agregasi.
 */
class EstimasiPupuk
{
    public const STATUS_NORMAL = 'normal';

    public const STATUS_DIPOTONG = 'dipotong';

    public const STATUS_PERLU_DICEK = 'perlu_dicek';

    /**
     * Menghitung estimasi seluruh petani aktif yang sudah diisi penggunaan lahannya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function hitung(MusimTanam $musimTanam): Collection
    {
        $daftarPenggunaan = PenggunaanLahan::query()
            ->with(['lahan.petani', 'komoditas'])
            ->where('musim_tanam_id', $musimTanam->id)
            ->whereHas('lahan.petani', fn ($query) => $query->where('aktif', true))
            ->get();

        $basisAturan = AturanDosis::query()
            ->with('jenisPupuk')
            ->where('kecamatan', $musimTanam->poktan->kecamatan)
            ->where('tahun', $musimTanam->tahun)
            ->orderBy('jenis_pupuk_id')
            ->get()
            ->groupBy('komoditas_id');

        return $daftarPenggunaan
            ->groupBy(fn (PenggunaanLahan $penggunaan) => $penggunaan->lahan->petani_id)
            ->map(fn (Collection $penggunaanPetani) => $this->hitungSatuPetani($penggunaanPetani, $basisAturan))
            ->sortBy(fn (array $hasil) => $hasil['petani']->nama)
            ->values();
    }

    /**
     * Rumus inti: kebutuhan (kg) = FLOOR(luas (m²) × dosis (kg/ha) ÷ 10.000).
     *
     * Luas dan dosis sama-sama bilangan bulat, sehingga pembagian bulat (intdiv)
     * menghasilkan pembulatan ke bawah yang tepat tanpa galat desimal.
     */
    public static function hitungKebutuhanKg(int $luasM2, int $dosisKgPerHa): int
    {
        return intdiv($luasM2 * $dosisKgPerHa, 10000);
    }

    /**
     * @param  Collection<int, PenggunaanLahan>  $penggunaanPetani
     * @param  Collection<int, Collection<int, AturanDosis>>  $basisAturan
     * @return array<string, mixed>
     */
    private function hitungSatuPetani(Collection $penggunaanPetani, Collection $basisAturan): array
    {
        $perKomoditas = $penggunaanPetani->groupBy('komoditas_id');
        $totalLuasTanamM2 = (int) $penggunaanPetani->sum('luas_tanam_m2');
        $melebihiBatas = $totalLuasTanamM2 > (int) config('poktan.batas_luas_m2');

        $status = match (true) {
            ! $melebihiBatas => self::STATUS_NORMAL,
            $perKomoditas->count() === 1 => self::STATUS_DIPOTONG,
            default => self::STATUS_PERLU_DICEK,
        };

        return [
            'petani' => $penggunaanPetani->first()->lahan->petani,
            'total_luas_tanam_m2' => $totalLuasTanamM2,
            'status' => $status,
            'rincian' => $perKomoditas
                ->map(fn (Collection $penggunaanKomoditas) => $this->hitungSatuKomoditas($penggunaanKomoditas, $status, $basisAturan))
                ->sortBy(fn (array $rincian) => $rincian['komoditas']->nama)
                ->values(),
        ];
    }

    /**
     * @param  Collection<int, PenggunaanLahan>  $penggunaanKomoditas
     * @param  Collection<int, Collection<int, AturanDosis>>  $basisAturan
     * @return array<string, mixed>
     */
    private function hitungSatuKomoditas(Collection $penggunaanKomoditas, string $status, Collection $basisAturan): array
    {
        $komoditas = $penggunaanKomoditas->first()->komoditas;
        $luasTanamM2 = (int) $penggunaanKomoditas->sum('luas_tanam_m2');
        $aturanYangCocok = $basisAturan->get($komoditas->id, collect());

        $luasPerhitunganM2 = $status === self::STATUS_PERLU_DICEK
            ? null
            : Petani::batasiLuasPerhitungan($luasTanamM2);

        $kebutuhanPerPupuk = $luasPerhitunganM2 === null
            ? collect()
            : $aturanYangCocok
                ->map(fn (AturanDosis $aturan) => [
                    'aturan' => $aturan,
                    'kebutuhan_kg' => self::hitungKebutuhanKg($luasPerhitunganM2, $aturan->dosis_kg_per_ha),
                ])
                ->keyBy(fn (array $hasil) => $hasil['aturan']->jenis_pupuk_id);

        return [
            'komoditas' => $komoditas,
            'bidang' => $penggunaanKomoditas
                ->map(fn (PenggunaanLahan $penggunaan) => [
                    'nomor_sppt' => $penggunaan->lahan->nomor_sppt,
                    'luas_tanam_m2' => $penggunaan->luas_tanam_m2,
                ])
                ->values(),
            'luas_tanam_m2' => $luasTanamM2,
            'luas_perhitungan_m2' => $luasPerhitunganM2,
            'aturan_tersedia' => $aturanYangCocok->isNotEmpty(),
            'pupuk' => $kebutuhanPerPupuk,
        ];
    }
}