<?php

namespace App\Http\Controllers;

use App\Models\JenisPupuk;
use App\Models\MusimTanam;
use App\Services\EstimasiPupuk;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstimasiController extends Controller
{
    /**
     * Menampilkan hasil estimasi kebutuhan pupuk untuk satu musim tanam.
     */
    public function index(Request $request, EstimasiPupuk $estimasiPupuk): View
    {
        $daftarMusimTanam = MusimTanam::orderByDesc('tahun')->orderBy('periode')->get();

        $musimTanam = $daftarMusimTanam->firstWhere('id', $request->integer('musim_tanam_id'))
            ?? $daftarMusimTanam->first();

        $hasilEstimasi = $musimTanam ? $estimasiPupuk->hitung($musimTanam) : collect();

        $daftarJenisPupuk = $musimTanam
            ? JenisPupuk::query()
                ->whereHas('aturanDosis', fn ($query) => $query
                    ->where('kecamatan', $musimTanam->poktan->kecamatan)
                    ->where('tahun', $musimTanam->tahun))
                ->orderBy('id')
                ->get()
            : collect();

        $totalPerPupuk = $daftarJenisPupuk->mapWithKeys(fn (JenisPupuk $jenisPupuk) => [
            $jenisPupuk->id => $hasilEstimasi->sum(
                fn (array $hasil) => $hasil['rincian']->sum(fn (array $rincian) => $rincian['pupuk']->get($jenisPupuk->id)['kebutuhan_kg'] ?? 0)
            ),
        ]);

        return view('estimasi.index', [
            'daftarMusimTanam' => $daftarMusimTanam,
            'musimTanam' => $musimTanam,
            'hasilEstimasi' => $hasilEstimasi,
            'daftarJenisPupuk' => $daftarJenisPupuk,
            'totalPerPupuk' => $totalPerPupuk,
        ]);
    }
}