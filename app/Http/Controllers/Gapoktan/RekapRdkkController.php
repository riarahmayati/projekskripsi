<?php

namespace App\Http\Controllers\Gapoktan;

use App\Http\Controllers\Controller;
use App\Models\MusimTanam;
use App\Services\DokumenAjuan;
use App\Services\RekapRdkkDesa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RekapRdkkController extends Controller
{
    /**
     * Rekapitulasi RDKK Tingkat Desa/Gapoktan, siap cetak (Lampiran 2 Pedoman Penyusunan RDKK).
     */
    public function index(Request $request, RekapRdkkDesa $rekapRdkkDesa): View
    {
        $request->validate([
            'tahun' => ['nullable', 'integer'],
            'sumber' => ['nullable', Rule::in([DokumenAjuan::SUMBER_ESTIMASI, DokumenAjuan::SUMBER_KUOTA])],
        ]);

        $gapoktan = $request->user()->gapoktan;
        abort_if($gapoktan === null, 403, 'Akun gapoktan ini belum dihubungkan ke gapoktan. Hubungi Super Admin.');

        $daftarTahun = MusimTanam::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = $request->integer('tahun', (int) ($daftarTahun->first() ?? now()->year));
        $sumber = $request->input('sumber', DokumenAjuan::SUMBER_ESTIMASI);

        return view('gapoktan.rekap-rdkk', [
            'gapoktan' => $gapoktan,
            'tahun' => $tahun,
            'sumber' => $sumber,
            'daftarTahun' => $daftarTahun,
            'rekap' => $rekapRdkkDesa->susun($gapoktan, $tahun, $sumber),
        ]);
    }
}