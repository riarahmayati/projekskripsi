<?php

namespace App\Http\Controllers;

use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Services\LaporanPoktan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private LaporanPoktan $laporanPoktan) {}

    /**
     * Halaman pilihan laporan beserta isian tahun, MT, dan rentang tanggal.
     */
    public function index(): View
    {
        $daftarTahun = MusimTanam::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = (int) ($daftarTahun->first() ?? now()->year);

        return view('laporan.index', [
            'daftarTahun' => $daftarTahun->isEmpty() ? collect([$tahun]) : $daftarTahun,
            'tahun' => $tahun,
            'dariBawaan' => "{$tahun}-01-01",
            'sampaiBawaan' => now()->toDateString(),
        ]);
    }

    /**
     * Laporan 1: rekap penebusan per musim tanam.
     */
    public function penebusan(Request $request): View
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer'],
            'periode' => ['nullable', 'integer', 'between:1,3'],
        ]);

        $tahun = (int) $data['tahun'];
        $periode = isset($data['periode']) ? (int) $data['periode'] : null;

        return view('laporan.penebusan', [
            'tahun' => $tahun,
            'periode' => $periode,
            'daftarMusim' => $this->laporanPoktan->rekapPenebusan($tahun, $periode),
            'batasSisa' => KuotaResmi::batasPengambilanSisaTahun($tahun),
            'poktan' => $request->user()->poktan,
        ]);
    }

    /**
     * Laporan 2: estimasi (ajuan) dibandingkan kuota resmi.
     */
    public function perbandingan(Request $request): View
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer'],
        ]);

        return view('laporan.perbandingan', [
            'tahun' => (int) $data['tahun'],
            'laporan' => $this->laporanPoktan->estimasiVsKuota((int) $data['tahun']),
            'poktan' => $request->user()->poktan,
        ]);
    }

    /**
     * Laporan 3: riwayat transaksi penebusan pada rentang tanggal.
     */
    public function transaksi(Request $request): View
    {
        $data = $request->validate([
            'dari' => ['required', 'date'],
            'sampai' => ['required', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', 'in:menunggu,terverifikasi'],
        ], [
            'sampai.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal dari.',
        ]);

        return view('laporan.transaksi', [
            'dari' => Carbon::parse($data['dari']),
            'sampai' => Carbon::parse($data['sampai']),
            'status' => $data['status'] ?? null,
            'daftarTransaksi' => $this->laporanPoktan->riwayatTransaksi($data['dari'], $data['sampai'], $data['status'] ?? null),
            'poktan' => $request->user()->poktan,
        ]);
    }
}