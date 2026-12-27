<?php

namespace App\Services;

use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use Illuminate\Support\Collection;

/**
 * Perbandingan antar tahun untuk dashboard: ajuan (estimasi sistem), kuota resmi, dan realisasi penebusan.
 */
class RekapTahunan
{
    public function __construct(private DokumenAjuan $dokumenAjuan) {}

    /**
     * Hasil: satu baris per tahun (urut naik), berisi angka per jenis pupuk.
     *
     * Contoh satu baris:
     * ['tahun' => 2026, 'pupuk' => ['Urea' => ['ajuan' => 186, 'kuota' => 200, 'realisasi' => 150, 'persen' => 75.0], ...]]
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function perbandingan(): Collection
    {
        $daftarTahun = MusimTanam::query()->distinct()->orderBy('tahun')->pluck('tahun');

        // Kuota dan realisasi semua tahun diambil sekaligus, lalu dikelompokkan per tahun.
        $kuotaPerTahun = KuotaResmi::query()
            ->denganRekapPenebusan()
            ->with(['musimTanam', 'jenisPupuk'])
            ->get()
            ->groupBy(fn (KuotaResmi $kuota) => $kuota->musimTanam->tahun);

        return $daftarTahun->map(function (int $tahun) use ($kuotaPerTahun) {
            $ajuan = $this->ajuanPerPupuk($tahun);
            $kuotaTahunIni = $kuotaPerTahun->get($tahun, collect());

            $pupuk = collect(DokumenAjuan::PUPUK_DICETAK)->mapWithKeys(function (string $namaPupuk) use ($ajuan, $kuotaTahunIni) {
                $kuotaPupuk = $kuotaTahunIni->filter(fn (KuotaResmi $kuota) => $kuota->jenisPupuk->nama === $namaPupuk);
                $kuotaKg = (int) $kuotaPupuk->sum('jumlah_kg');
                $realisasiKg = $kuotaPupuk->sum(fn (KuotaResmi $kuota) => $kuota->totalDitebus());

                return [$namaPupuk => [
                    'ajuan' => $ajuan[$namaPupuk],
                    'kuota' => $kuotaKg,
                    'realisasi' => $realisasiKg,
                    'persen' => $kuotaKg > 0 ? round($realisasiKg / $kuotaKg * 100, 1) : null,
                ]];
            });

            return ['tahun' => $tahun, 'pupuk' => $pupuk->all()];
        });
    }

    /**
     * Total ajuan satu tahun per jenis pupuk, diambil dari tabel RDKK estimasi
     * sehingga angkanya sama persis dengan dokumen RDKK yang dicetak.
     *
     * @return array<string, int>
     */
    private function ajuanPerPupuk(int $tahun): array
    {
        $tabel = $this->dokumenAjuan->tabelRdkk($tahun, DokumenAjuan::SUMBER_ESTIMASI);

        return collect(DokumenAjuan::PUPUK_DICETAK)
            ->mapWithKeys(fn (string $namaPupuk) => [
                $namaPupuk => (int) $tabel->sum(fn (array $kelompok) => array_sum($kelompok['total']['pupuk'][$namaPupuk])),
            ])
            ->all();
    }
}