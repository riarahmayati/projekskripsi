<?php

namespace App\Services;

use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\Poktan;
use App\Models\TransaksiPenebusan;
use Illuminate\Support\Collection;

class GrafikDashboard
{
    public const WARNA_AJUAN = '#2a78d6';

    public const WARNA_KUOTA = '#eb6834';

    public const WARNA_REALISASI = '#1baf7a';

    public const NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function __construct(private PerbandinganTanam $perbandinganTanam) {}

    /**
     * Satu grafik per jenis pupuk: ajuan, kuota resmi, dan realisasi setiap tahun.
     *
     * @param  Collection<int, array<string, mixed>>  $perbandingan  hasil RekapTahunan::perbandingan()
     * @return array<string, array<string, mixed>> nama pupuk => grafik
     */
    public function perbandinganTahunan(Collection $perbandingan): array
    {
        $daftarPupuk = array_keys($perbandingan->first()['pupuk'] ?? []);
        $label = $perbandingan->pluck('tahun')->map(fn (int $tahun) => (string) $tahun)->all();

        return collect($daftarPupuk)->mapWithKeys(fn (string $pupuk) => [$pupuk => $this->grafik(
            "Ajuan, kuota resmi, dan realisasi {$pupuk} per tahun",
            'kg',
            $label,
            [
                $this->seri('Ajuan (estimasi)', self::WARNA_AJUAN, $perbandingan->map(fn (array $baris) => $baris['pupuk'][$pupuk]['ajuan'])),
                $this->seri('Kuota resmi', self::WARNA_KUOTA, $perbandingan->map(fn (array $baris) => $baris['pupuk'][$pupuk]['kuota'])),
                $this->seri('Realisasi', self::WARNA_REALISASI, $perbandingan->map(fn (array $baris) => $baris['pupuk'][$pupuk]['realisasi'])),
            ],
        )])->all();
    }

    /**
     * Penebusan terverifikasi per bulan pada satu tahun kalender (semua jenis pupuk).
     *
     * @return array<string, mixed>
     */
    public function penebusanPerBulan(int $tahun): array
    {
        $perBulan = TransaksiPenebusan::query()
            ->where('status', 'terverifikasi')
            ->whereYear('tanggal', $tahun)
            ->get(['tanggal', 'jumlah_kg'])
            ->groupBy(fn (TransaksiPenebusan $transaksi) => (int) $transaksi->tanggal->format('n'))
            ->map->sum('jumlah_kg');

        return $this->grafik(
            "Penebusan terverifikasi per bulan tahun {$tahun}",
            'kg',
            self::NAMA_BULAN,
            [$this->seri('Realisasi', self::WARNA_REALISASI, collect(range(1, 12))->map(fn (int $bulan) => (int) $perBulan->get($bulan, 0)))],
        );
    }

    /**
     * Satu grafik per musim tanam: luas rencana (ajuan) dibandingkan luas realisasi per komoditas.
     * Musim tanam yang belum punya rencana maupun realisasi dilewati.
     *
     * @return array<string, array<string, mixed>> label MT => grafik
     */
    public function tanamPerMusim(int $tahun): array
    {
        return MusimTanam::query()
            ->where('tahun', $tahun)
            ->orderBy('periode')
            ->get()
            ->mapWithKeys(function (MusimTanam $musimTanam) {
                $luas = $this->perbandinganTanam->luasPerKomoditas($musimTanam);

                if ($luas->isEmpty()) {
                    return [];
                }

                $hektare = fn (string $kunci) => $luas->map(fn (array $baris) => round($baris[$kunci] / 10000, 2))->values();

                return [$musimTanam->label() => $this->grafik(
                    "Luas rencana dan realisasi tanam per komoditas {$musimTanam->label()}",
                    'ha',
                    $luas->keys()->all(),
                    [
                        $this->seri('Rencana (ajuan)', self::WARNA_AJUAN, $hektare('rencana_m2')),
                        $this->seri('Realisasi', self::WARNA_REALISASI, $hektare('realisasi_m2')),
                    ],
                )];
            })
            ->all();
    }

    /**
     * Kuota resmi dan realisasi penebusan per tahun untuk semua data yang boleh dilihat pengguna
     * (gapoktan: semua poktan anggotanya).
     *
     * @return array<string, mixed>
     */
    public function kuotaRealisasiTahunan(): array
    {
        $perTahun = KuotaResmi::query()
            ->denganRekapPenebusan()
            ->with('musimTanam')
            ->get()
            ->groupBy(fn (KuotaResmi $kuota) => $kuota->musimTanam->tahun)
            ->sortKeys();

        return $this->grafik(
            'Kuota resmi dan realisasi penebusan per tahun',
            'kg',
            $perTahun->keys()->map(fn (int $tahun) => (string) $tahun)->all(),
            [
                $this->seri('Kuota resmi', self::WARNA_KUOTA, $perTahun->map(fn (Collection $daftar) => (int) $daftar->sum('jumlah_kg'))),
                $this->seri('Realisasi', self::WARNA_REALISASI, $perTahun->map(fn (Collection $daftar) => $daftar->sum(fn (KuotaResmi $kuota) => $kuota->totalDitebus()))),
            ],
        );
    }

    /**
     * Kuota resmi dan realisasi per poktan (dashboard gapoktan).
     *
     * @param  Collection<int, array<string, mixed>>  $daftarPoktan  baris rekap per poktan
     * @return array<string, mixed>
     */
    public function kuotaRealisasiPerPoktan(Collection $daftarPoktan, int $tahun): array
    {
        return $this->grafik(
            "Kuota resmi dan realisasi penebusan per poktan tahun {$tahun}",
            'kg',
            $daftarPoktan->map(fn (array $baris) => $baris['poktan']->nama)->all(),
            [
                $this->seri('Kuota resmi', self::WARNA_KUOTA, $daftarPoktan->pluck('kuota_kg')),
                $this->seri('Realisasi', self::WARNA_REALISASI, $daftarPoktan->pluck('realisasi_kg')),
            ],
            mendatar: true,
        );
    }

    /**
     * Jumlah petani per poktan (dashboard Super Admin).
     *
     * @param  Collection<int, Poktan>  $daftarPoktan  sudah membawa petani_count
     * @return array<string, mixed>
     */
    public function petaniPerPoktan(Collection $daftarPoktan): array
    {
        return $this->grafik(
            'Jumlah petani per poktan',
            'petani',
            $daftarPoktan->pluck('nama')->all(),
            [$this->seri('Petani', self::WARNA_AJUAN, $daftarPoktan->pluck('petani_count'))],
            mendatar: true,
        );
    }

    /**
     * @param  list<string>  $label
     * @param  list<array<string, mixed>>  $seri
     * @return array<string, mixed>
     */
    private function grafik(string $judul, string $satuan, array $label, array $seri, bool $mendatar = false): array
    {
        return ['judul' => $judul, 'satuan' => $satuan, 'label' => $label, 'seri' => $seri, 'mendatar' => $mendatar];
    }

    /**
     * @param  Collection<array-key, int|float>  $data
     * @return array{nama: string, warna: string, data: list<int|float>}
     */
    private function seri(string $nama, string $warna, Collection $data): array
    {
        return ['nama' => $nama, 'warna' => $warna, 'data' => $data->values()->all()];
    }
}