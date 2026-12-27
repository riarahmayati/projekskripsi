<?php

namespace App\Http\Controllers;

use App\Http\Requests\RealisasiTanamRequest;
use App\Models\Komoditas;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\RealisasiTanam;
use App\Services\PerbandinganTanam;
use App\Services\PolaTanam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RealisasiTanamController extends Controller
{
    /**
     * Rencana tanam (ajuan) dibandingkan realisasi tanam di lapangan pada satu musim tanam.
     */
    public function index(Request $request, PerbandinganTanam $perbandingan): View
    {
        $daftarMusimTanam = MusimTanam::orderByDesc('tahun')->orderBy('periode')->get();
        $musimTanam = $daftarMusimTanam->firstWhere('id', $request->integer('musim_tanam_id'))
            ?? $daftarMusimTanam->first();

        $daftarPerbandingan = $musimTanam ? $perbandingan->perPetani($musimTanam) : collect();
        $jumlahPerStatus = $daftarPerbandingan->countBy('status');
        $sudahDibandingkan = $jumlahPerStatus->get(PerbandinganTanam::SESUAI, 0) + $jumlahPerStatus->get(PerbandinganTanam::BERBEDA, 0);

        return view('realisasi-tanam.index', [
            'daftarMusimTanam' => $daftarMusimTanam,
            'musimTanam' => $musimTanam,
            'daftarPerbandingan' => $daftarPerbandingan,
            'jumlahPerStatus' => $jumlahPerStatus,
            'persenSesuai' => $sudahDibandingkan > 0
                ? round($jumlahPerStatus->get(PerbandinganTanam::SESUAI, 0) / $sudahDibandingkan * 100, 1)
                : null,
            'luasPerKomoditas' => $musimTanam ? $perbandingan->luasPerKomoditas($musimTanam) : collect(),
        ]);
    }

    /**
     * Formulir realisasi semua bidang lahan seorang petani pada satu musim tanam.
     * Isian awal mengikuti realisasi yang sudah dicatat, atau rencananya jika belum.
     */
    public function edit(MusimTanam $musimTanam, Petani $petani): View
    {
        $petani->load('lahan');
        $idLahan = $petani->lahan->pluck('id');

        return view('realisasi-tanam.edit', [
            'musimTanam' => $musimTanam,
            'petani' => $petani,
            'rencanaPerLahan' => PenggunaanLahan::whereIn('lahan_id', $idLahan)->where('musim_tanam_id', $musimTanam->id)->with('komoditas')->get()->keyBy('lahan_id'),
            'realisasiPerLahan' => RealisasiTanam::whereIn('lahan_id', $idLahan)->where('musim_tanam_id', $musimTanam->id)->get()->keyBy('lahan_id'),
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
        ]);
    }

    /**
     * Menyimpan realisasi semua bidang lahan petani pada musim tanam ini.
     */
    public function update(RealisasiTanamRequest $request, MusimTanam $musimTanam, Petani $petani): RedirectResponse
    {
        $isianBidang = $request->validated('bidang');

        DB::transaction(function () use ($petani, $musimTanam, $isianBidang) {
            foreach ($petani->lahan as $lahan) {
                $isian = $isianBidang[$lahan->id];
                $ditanam = (bool) $isian['ditanam'];

                RealisasiTanam::updateOrCreate(
                    ['lahan_id' => $lahan->id, 'musim_tanam_id' => $musimTanam->id],
                    [
                        'ditanam' => $ditanam,
                        'komoditas_id' => $ditanam ? $isian['komoditas_id'] : null,
                        'luas_tanam_m2' => $ditanam ? $isian['luas_tanam_m2'] : null,
                        'keterangan' => $isian['keterangan'] ?? null,
                    ],
                );
            }
        });

        return redirect()
            ->route('realisasi-tanam.index', ['musim_tanam_id' => $musimTanam->id])
            ->with('status', "Realisasi tanam {$petani->nama} pada {$musimTanam->label()} berhasil disimpan.");
    }

    /**
     * Mencatat realisasi sama dengan rencana untuk semua bidang yang belum dicatat.
     */
    public function samakan(MusimTanam $musimTanam, PolaTanam $polaTanam): RedirectResponse
    {
        $jumlah = $polaTanam->samakanRealisasiDenganRencana($musimTanam);

        return redirect()
            ->route('realisasi-tanam.index', ['musim_tanam_id' => $musimTanam->id])
            ->with('status', "{$jumlah} bidang lahan dicatat sesuai rencana pada {$musimTanam->label()}. Ubah petani yang kenyataannya berbeda.");
    }
}