<?php

namespace App\Services;

use App\Models\KuotaResmi;
use App\Models\TransaksiPenebusan;
use Illuminate\Support\Collection;

/**
 * Menyiapkan isi tiga laporan siap cetak:
 *  1. Rekap penebusan per musim tanam (kuota, ditebus, sisa).
 *  2. Perbandingan estimasi (ajuan) dengan kuota resmi.
 *  3. Riwayat transaksi penebusan dalam rentang tanggal.
 */
class LaporanPoktan
{
    public function __construct(private DokumenAjuan $dokumenAjuan) {}

    /**
     * Laporan 1: satu tabel per MT, satu baris per petani + komoditas.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapPenebusan(int $tahun, ?int $periode): Collection
    {
        $daftarKuota = KuotaResmi::query()
            ->denganRekapPenebusan()
            ->with(['petani', 'musimTanam', 'komoditas', 'jenisPupuk'])
            ->whereHas('musimTanam', fn ($query) => $query
                ->where('tahun', $tahun)
                ->when($periode, fn ($query) => $query->where('periode', $periode)))
            ->get();

        return $daftarKuota
            ->groupBy(fn (KuotaResmi $kuota) => $kuota->musimTanam->periode)
            ->sortKeys()
            ->map(function (Collection $kuotaMusim) {
                $baris = $kuotaMusim
                    ->groupBy(fn (KuotaResmi $kuota) => $kuota->petani_id.'-'.$kuota->komoditas_id)
                    ->map(fn (Collection $kuotaBaris) => [
                        'petani' => $kuotaBaris->first()->petani,
                        'komoditas' => $kuotaBaris->first()->komoditas,
                        'pupuk' => $this->angkaPenebusanPerPupuk($kuotaBaris),
                    ])
                    ->sortBy([
                        fn (array $a, array $b) => $a['petani']->nama <=> $b['petani']->nama,
                        fn (array $a, array $b) => $a['komoditas']->nama <=> $b['komoditas']->nama,
                    ])
                    ->values();

                return [
                    'musim' => $kuotaMusim->first()->musimTanam,
                    'baris' => $baris,
                    'total' => $this->angkaPenebusanPerPupuk($kuotaMusim),
                ];
            })
            ->values();
    }

    /**
     * Laporan 2: ajuan (estimasi sistem) dibandingkan kuota resmi, setahun penuh,
     * satu baris per petani + komoditas.
     *
     * @return array{baris: Collection<int, array<string, mixed>>, total: array<string, array{ajuan: int, kuota: int}>}
     */
    public function estimasiVsKuota(int $tahun): array
    {
        $gabungan = [];

        foreach ([DokumenAjuan::SUMBER_ESTIMASI => 'ajuan', DokumenAjuan::SUMBER_KUOTA => 'kuota'] as $sumber => $kolom) {
            foreach ($this->dokumenAjuan->tabelRdkk($tahun, $sumber) as $kelompok) {
                foreach ($kelompok['baris'] as $baris) {
                    $kunci = $baris['petani']->id.'-'.$kelompok['komoditas']->id;

                    $gabungan[$kunci] ??= [
                        'petani' => $baris['petani'],
                        'komoditas' => $kelompok['komoditas'],
                        'perlu_dicek' => false,
                        'pupuk' => collect(DokumenAjuan::PUPUK_DICETAK)
                            ->mapWithKeys(fn (string $nama) => [$nama => ['ajuan' => 0, 'kuota' => 0]])
                            ->all(),
                    ];

                    foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk) {
                        $gabungan[$kunci]['pupuk'][$namaPupuk][$kolom] = array_sum($baris['pupuk'][$namaPupuk]);
                    }

                    if ($baris['perlu_dicek']) {
                        $gabungan[$kunci]['perlu_dicek'] = true;
                    }
                }
            }
        }

        $daftarBaris = collect($gabungan)
            ->sortBy([
                fn (array $a, array $b) => $a['petani']->nama <=> $b['petani']->nama,
                fn (array $a, array $b) => $a['komoditas']->nama <=> $b['komoditas']->nama,
            ])
            ->values();

        $total = collect(DokumenAjuan::PUPUK_DICETAK)
            ->mapWithKeys(fn (string $namaPupuk) => [$namaPupuk => [
                'ajuan' => $daftarBaris->sum(fn (array $baris) => $baris['pupuk'][$namaPupuk]['ajuan']),
                'kuota' => $daftarBaris->sum(fn (array $baris) => $baris['pupuk'][$namaPupuk]['kuota']),
            ]])
            ->all();

        return ['baris' => $daftarBaris, 'total' => $total];
    }

    /**
     * Laporan 3: semua transaksi penebusan pada rentang tanggal, urut tanggal.
     *
     * @return Collection<int, TransaksiPenebusan>
     */
    public function riwayatTransaksi(string $dari, string $sampai, ?string $status): Collection
    {
        return TransaksiPenebusan::query()
            ->with(['kuotaResmi.petani', 'kuotaResmi.musimTanam', 'kuotaResmi.komoditas', 'kuotaResmi.jenisPupuk'])
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
    }

    /**
     * Kuota, ditebus, dan sisa (kg) per jenis pupuk dari sekumpulan kuota.
     *
     * @param  Collection<int, KuotaResmi>  $daftarKuota
     * @return array<string, array{kuota: int, ditebus: int, sisa: int}>
     */
    private function angkaPenebusanPerPupuk(Collection $daftarKuota): array
    {
        return collect(DokumenAjuan::PUPUK_DICETAK)
            ->mapWithKeys(function (string $namaPupuk) use ($daftarKuota) {
                $kuotaPupuk = $daftarKuota->filter(fn (KuotaResmi $kuota) => $kuota->jenisPupuk->nama === $namaPupuk);
                $kuotaKg = (int) $kuotaPupuk->sum('jumlah_kg');
                $ditebusKg = $kuotaPupuk->sum(fn (KuotaResmi $kuota) => $kuota->totalDitebus());

                return [$namaPupuk => ['kuota' => $kuotaKg, 'ditebus' => $ditebusKg, 'sisa' => $kuotaKg - $ditebusKg]];
            })
            ->all();
    }
}