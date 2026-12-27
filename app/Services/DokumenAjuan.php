<?php

namespace App\Services;

use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use Illuminate\Support\Collection;

/**
 * Menyiapkan isi dua dokumen ajuan yang dicetak poktan:
 *  1. Blangko Pengajuan Pupuk Bersubsidi (satu lembar per petani).
 *  2. Tabel RDKK poktan (satu tabel per komoditas), dengan angka dari
 *     estimasi sistem (untuk ajuan) atau dari kuota resmi (untuk arsip).
 */
class DokumenAjuan
{
    public const SUMBER_ESTIMASI = 'estimasi';

    public const SUMBER_KUOTA = 'kuota';

    /** Kolom pupuk pada tabel RDKK, sesuai PDF kuota resmi 2026. */
    public const PUPUK_DICETAK = ['Urea', 'NPK'];

    /** Musim tanam yang dicetak: MT I, MT II, MT III. */
    public const PERIODE = [1, 2, 3];

    /** Pengelompokan komoditas menurut subsektor, sesuai keterangan pada blangko. */
    public const SUBSEKTOR = [
        'Tanaman Pangan' => ['Padi', 'Jagung', 'Kedelai', 'Ubi Kayu'],
        'Hortikultura' => ['Cabai', 'Bawang Merah', 'Bawang Putih'],
        'Perkebunan' => ['Tebu', 'Kakao', 'Kopi'],
    ];

    public function __construct(private EstimasiPupuk $estimasiPupuk) {}

    /**
     * Daftar kekurangan data petani untuk blangko. Kosong berarti lengkap.
     *
     * @return list<string>
     */
    public function kekuranganData(Petani $petani, int $jumlahLahan, bool $adaPenggunaanLahan): array
    {
        $wajib = [
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'nama_ibu_kandung' => 'nama ibu kandung',
            'no_hp' => 'nomor HP',
        ];

        $kekurangan = [];

        foreach ($wajib as $kolom => $label) {
            if (blank($petani->{$kolom})) {
                $kekurangan[] = $label;
            }
        }

        // Alamat KTP: dusun dari master alamat, lalu RT/RW.
        if ($petani->dusun_id === null) {
            $kekurangan[] = 'alamat KTP (dusun)';
        }

        if (blank($petani->rt) || blank($petani->rw)) {
            $kekurangan[] = 'RT/RW';
        }

        if ($jumlahLahan === 0) {
            $kekurangan[] = 'bidang lahan';
        }

        if (! $adaPenggunaanLahan) {
            $kekurangan[] = 'penggunaan lahan (komoditas per musim tanam)';
        }

        return $kekurangan;
    }

    /**
     * Isi blangko satu petani pada satu tahun.
     *
     * @return array<string, mixed>
     */
    public function isiBlangko(Petani $petani, int $tahun): array
    {
        $daftarLahan = $petani->lahan()->orderBy('id')->get();

        $daftarPenggunaan = PenggunaanLahan::query()
            ->with(['komoditas', 'musimTanam'])
            ->whereIn('lahan_id', $daftarLahan->pluck('id'))
            ->whereHas('musimTanam', fn ($query) => $query->where('tahun', $tahun))
            ->get();

        // Satu kolom per MT: daftar komoditas beserta jumlah luas tanamnya.
        $perMusim = collect(self::PERIODE)->mapWithKeys(function (int $periode) use ($daftarPenggunaan) {
            $penggunaanMusim = $daftarPenggunaan->filter(
                fn (PenggunaanLahan $penggunaan) => (int) $penggunaan->musimTanam->periode === $periode
            );

            return [$periode => $penggunaanMusim
                ->groupBy('komoditas_id')
                ->map(fn (Collection $kelompok) => [
                    'komoditas' => $kelompok->first()->komoditas->nama,
                    'luas_m2' => (int) $kelompok->sum('luas_tanam_m2'),
                ])
                ->sortBy('komoditas')
                ->values()];
        });

        // Keterangan R-01: musim yang total luas tanamnya melebihi 2 ha.
        $batasLuasM2 = (int) config('poktan.batas_luas_m2');
        $keterangan = $perMusim
            ->filter(fn (Collection $baris) => $baris->sum('luas_m2') > $batasLuasM2)
            ->keys()
            ->map(fn (int $periode) => "MT {$periode} melebihi 2 ha, dihitung maksimal 2 ha")
            ->values();

        return [
            'petani' => $petani,
            'tahun' => $tahun,
            'lahan' => $daftarLahan,
            'status_kepemilikan' => $petani->statusKepemilikanBlangko(),
            'luas_diusahakan_m2' => $petani->luasDiusahakanM2(),
            'luas_dimiliki_m2' => $petani->luasDimilikiM2(),
            'per_musim' => $perMusim,
            'jumlah_baris' => max(1, $perMusim->max(fn (Collection $baris) => $baris->count())),
            'total_luas_tanam_m2' => (int) $daftarPenggunaan->sum('luas_tanam_m2'),
            'keterangan' => $keterangan,
            'kekurangan' => $this->kekuranganData($petani, $daftarLahan->count(), $daftarPenggunaan->isNotEmpty()),
        ];
    }

    /**
     * Tabel RDKK satu tahun, dikelompokkan per komoditas.
     *
     * Rencana tanam (ha) = jumlah luas perhitungan seluruh MT, sama seperti PDF RDKK
     * (contoh: padi 0,340 ha di MT 1 dan MT 2 tercetak 0,680 ha).
     *
     * $daftarPupuk: kolom pupuk yang dihitung; bawaannya Urea dan NPK (seperti PDF RDKK 2026).
     *
     * @param  list<string>  $daftarPupuk
     * @return Collection<int, array<string, mixed>>
     */
    public function tabelRdkk(int $tahun, string $sumber, ?Poktan $poktan = null, array $daftarPupuk = self::PUPUK_DICETAK): Collection
    {
        // $poktan diisi saat gapoktan merekap: hitungan dibatasi pada satu poktan anggotanya.
        $daftarMusim = MusimTanam::query()
            ->when($poktan, fn ($query) => $query->where('poktan_id', $poktan->id))
            ->where('tahun', $tahun)
            ->whereIn('periode', self::PERIODE)
            ->orderBy('periode')
            ->get();

        $tabel = [];

        // 1. Rencana tanam dan angka estimasi, dari mesin inferensi tiap musim tanam.
        foreach ($daftarMusim as $musimTanam) {
            $periode = (int) $musimTanam->periode;

            foreach ($this->estimasiPupuk->hitung($musimTanam) as $hasil) {
                $perluDicek = $hasil['status'] === EstimasiPupuk::STATUS_PERLU_DICEK;

                foreach ($hasil['rincian'] as $rincian) {
                    $k = $rincian['komoditas']->id;
                    $p = $hasil['petani']->id;

                    $tabel[$k]['komoditas'] ??= $rincian['komoditas'];
                    $tabel[$k]['baris'][$p] ??= $this->barisKosong($hasil['petani'], $daftarPupuk);

                    $tabel[$k]['baris'][$p]['rencana_m2'] += $rincian['luas_perhitungan_m2'] ?? $rincian['luas_tanam_m2'];

                    if ($perluDicek) {
                        $tabel[$k]['baris'][$p]['perlu_dicek'] = true;
                    }

                    if ($sumber === self::SUMBER_ESTIMASI) {
                        foreach ($rincian['pupuk'] as $pupuk) {
                            $namaPupuk = $pupuk['aturan']->jenisPupuk->nama;

                            if (in_array($namaPupuk, $daftarPupuk, true)) {
                                $tabel[$k]['baris'][$p]['pupuk'][$namaPupuk][$periode] += $pupuk['kebutuhan_kg'];
                            }
                        }
                    }
                }
            }
        }

        // 2. Untuk arsip kuota resmi, angka pupuk diambil dari data kuota yang disalin dari PDF.
        if ($sumber === self::SUMBER_KUOTA) {
            $daftarKuota = KuotaResmi::query()
                ->with(['petani', 'komoditas', 'jenisPupuk', 'musimTanam'])
                ->whereIn('musim_tanam_id', $daftarMusim->pluck('id'))
                ->get();

            foreach ($daftarKuota as $kuota) {
                $k = $kuota->komoditas_id;
                $p = $kuota->petani_id;
                $namaPupuk = $kuota->jenisPupuk->nama;

                $tabel[$k]['komoditas'] ??= $kuota->komoditas;
                $tabel[$k]['baris'][$p] ??= $this->barisKosong($kuota->petani, $daftarPupuk);

                if (in_array($namaPupuk, $daftarPupuk, true)) {
                    $tabel[$k]['baris'][$p]['pupuk'][$namaPupuk][(int) $kuota->musimTanam->periode] += (int) $kuota->jumlah_kg;
                }
            }
        }

        return collect($tabel)
            ->map(function (array $kelompok) use ($daftarPupuk) {
                $kelompok['baris'] = collect($kelompok['baris'])->sortBy(fn (array $baris) => $baris['petani']->nama)->values();
                $kelompok['total'] = $this->hitungTotal($kelompok['baris'], $daftarPupuk);

                return $kelompok;
            })
            ->sortBy(fn (array $kelompok) => $kelompok['komoditas']->nama)
            ->values();
    }

    /**
     * Subsektor sebuah komoditas, misalnya Padi → Tanaman Pangan.
     */
    public static function subsektor(string $namaKomoditas): string
    {
        foreach (self::SUBSEKTOR as $subsektor => $daftarKomoditas) {
            if (in_array($namaKomoditas, $daftarKomoditas, true)) {
                return $subsektor;
            }
        }

        return '-';
    }

    /**
     * Baris baru untuk seorang petani: rencana tanam 0 dan semua kolom pupuk 0.
     *
     * @param  list<string>  $daftarPupuk
     * @return array<string, mixed>
     */
    private function barisKosong(Petani $petani, array $daftarPupuk): array
    {
        return [
            'petani' => $petani,
            'rencana_m2' => 0,
            'perlu_dicek' => false,
            'pupuk' => collect($daftarPupuk)
                ->mapWithKeys(fn (string $nama) => [$nama => array_fill_keys(self::PERIODE, 0)])
                ->all(),
        ];
    }

    /**
     * Baris "Total" di bawah tabel.
     *
     * @param  Collection<int, array<string, mixed>>  $daftarBaris
     * @param  list<string>  $daftarPupuk
     * @return array<string, mixed>
     */
    private function hitungTotal(Collection $daftarBaris, array $daftarPupuk): array
    {
        return [
            'rencana_m2' => $daftarBaris->sum('rencana_m2'),
            'pupuk' => collect($daftarPupuk)
                ->mapWithKeys(fn (string $nama) => [$nama => collect(self::PERIODE)
                    ->mapWithKeys(fn (int $periode) => [$periode => $daftarBaris->sum(fn (array $baris) => $baris['pupuk'][$nama][$periode])])
                    ->all()])
                ->all(),
        ];
    }
}