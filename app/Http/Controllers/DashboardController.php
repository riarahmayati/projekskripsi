<?php

namespace App\Http\Controllers;

use App\Models\Gapoktan;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use App\Services\GrafikDashboard;
use App\Services\RekapTahunan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{

    public function index(Request $request, RekapTahunan $rekapTahunan, GrafikDashboard $grafik): View
    {
        $pengguna = $request->user();

        if ($pengguna->adalahSuperAdmin()) {
            return $this->dashboardSuperAdmin($grafik);
        }

        if ($pengguna->adalahGapoktan()) {
            abort_if($pengguna->gapoktan === null, 403, 'Akun gapoktan ini belum dihubungkan ke gapoktan. Hubungi Super Admin.');

            return $this->dashboardGapoktan($pengguna->gapoktan, $grafik);
        }

        $tahun = (int) (MusimTanam::query()->max('tahun') ?? now()->year);
        $perbandingan = $rekapTahunan->perbandingan();

        return view('dashboard', [
            'jumlahPetani' => Petani::where('aktif', true)->count(),
            'jumlahLahan' => Lahan::count(),
            'totalLuasLahanM2' => (int) Lahan::sum('luas_m2'),
            'jumlahAturanDosis' => $pengguna->poktan->aturanDosis()->count(),
            'jumlahMenunggu' => TransaksiPenebusan::where('status', 'menunggu')->count(),
            'tahun' => $tahun,
            'jadwal' => $this->jadwalPenebusan($tahun),
            'perbandingan' => $perbandingan,
            'grafikTahunan' => $grafik->perbandinganTahunan($perbandingan),
            'grafikBulanan' => $grafik->penebusanPerBulan($tahun),
            'grafikTanam' => $grafik->tanamPerMusim($tahun),
        ]);
    }

    /**
     * Dashboard Super Admin: jumlah akun per peran, daftar gapoktan, dan daftar poktan.
     */
    private function dashboardSuperAdmin(GrafikDashboard $grafik): View
    {
        $daftarPoktan = Poktan::with('gapoktan')->withCount('petani')->orderBy('nama')->get();

        return view('admin.dashboard', [
            'jumlahPengguna' => User::query()
                ->selectRaw('peran, count(*) as jumlah')
                ->groupBy('peran')
                ->pluck('jumlah', 'peran'),
            'daftarGapoktan' => Gapoktan::withCount('poktan')->orderBy('nama')->get(),
            'daftarPoktan' => $daftarPoktan,
            'grafikPetani' => $grafik->petaniPerPoktan($daftarPoktan),
        ]);
    }

    /**
     * Dashboard Gapoktan: rekap setiap poktan anggota pada tahun terbaru
     * (jumlah petani, kuota resmi, realisasi penebusan, dan persentasenya).
     */
    private function dashboardGapoktan(Gapoktan $gapoktan, GrafikDashboard $grafik): View
    {
        $tahun = (int) (MusimTanam::query()->max('tahun') ?? now()->year);

        // Kuota semua poktan anggota diambil sekaligus, lalu dikelompokkan per poktan.
        $kuotaPerPoktan = KuotaResmi::query()
            ->denganRekapPenebusan()
            ->with('petani:id,poktan_id')
            ->whereHas('musimTanam', fn ($query) => $query->where('tahun', $tahun))
            ->get()
            ->groupBy(fn (KuotaResmi $kuota) => $kuota->petani->poktan_id);

        $daftarPoktan = $gapoktan->poktan()
            ->withCount(['petani as jumlah_petani' => fn ($query) => $query->where('aktif', true)])
            ->orderBy('nama')
            ->get()
            ->map(function (Poktan $poktan) use ($kuotaPerPoktan) {
                $daftarKuota = $kuotaPerPoktan->get($poktan->id, collect());
                $kuotaKg = (int) $daftarKuota->sum('jumlah_kg');
                $realisasiKg = $daftarKuota->sum(fn (KuotaResmi $kuota) => $kuota->totalDitebus());

                return [
                    'poktan' => $poktan,
                    'kuota_kg' => $kuotaKg,
                    'realisasi_kg' => $realisasiKg,
                    'menunggu_kg' => $daftarKuota->sum(fn (KuotaResmi $kuota) => $kuota->totalMenunggu()),
                    'persen' => $kuotaKg > 0 ? round($realisasiKg / $kuotaKg * 100, 1) : null,
                ];
            });

        $totalKuotaKg = $daftarPoktan->sum('kuota_kg');

        return view('gapoktan.dashboard', [
            'gapoktan' => $gapoktan,
            'tahun' => $tahun,
            'daftarPoktan' => $daftarPoktan,
            'total' => [
                'jumlah_petani' => $daftarPoktan->sum(fn (array $baris) => $baris['poktan']->jumlah_petani),
                'kuota_kg' => $totalKuotaKg,
                'realisasi_kg' => $daftarPoktan->sum('realisasi_kg'),
                'menunggu_kg' => $daftarPoktan->sum('menunggu_kg'),
                'persen' => $totalKuotaKg > 0 ? round($daftarPoktan->sum('realisasi_kg') / $totalKuotaKg * 100, 1) : null,
            ],
            'grafikPerPoktan' => $grafik->kuotaRealisasiPerPoktan($daftarPoktan, $tahun),
            'grafikTahunan' => $grafik->kuotaRealisasiTahunan(),
        ]);
    }

    /**
     * Empat tahap penebusan dalam setahun beserta keadaannya hari ini:
     * selesai, berlangsung, atau akan datang.
     *
     * @return list<array{nama: string, waktu: string, keadaan: string}>
     */
    private function jadwalPenebusan(int $tahun): array
    {
        $tahap = [];

        // MT 1 Januari (bulan ke-1), MT 2 April (ke-4), MT 3 Juli (ke-7): masing-masing sebulan penuh.
        $bulanKe = [1 => 1, 2 => 4, 3 => 7];

        foreach (PemantauanController::BULAN_PENEBUSAN as $periode => $namaBulan) {
            $mulai = CarbonImmutable::create($tahun, $bulanKe[$periode], 1);

            $tahap[] = [
                'nama' => "Penebusan MT {$periode}",
                'waktu' => "{$namaBulan} {$tahun}",
                'mulai' => $mulai,
                'akhir' => $mulai->endOfMonth(),
            ];
        }

        // Sisa kuota: sepanjang bulan batas (November) sampai tanggal batas (R-08).
        $batasSisa = KuotaResmi::batasPengambilanSisaTahun($tahun);
        $tahap[] = [
            'nama' => 'Pengambilan sisa kuota',
            'waktu' => 'sampai '.$batasSisa->locale('id')->translatedFormat('d F Y'),
            'mulai' => $batasSisa->startOfMonth(),
            'akhir' => $batasSisa,
        ];

        return array_map(fn (array $baris) => [
            'nama' => $baris['nama'],
            'waktu' => $baris['waktu'],
            'keadaan' => match (true) {
                now()->greaterThan($baris['akhir']) => 'selesai',
                now()->greaterThanOrEqualTo($baris['mulai']) => 'berlangsung',
                default => 'akan datang',
            },
        ], $tahap);
    }
}