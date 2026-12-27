<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenggunaanLahanRequest;
use App\Http\Requests\TerapkanPolaRequest;
use App\Models\Komoditas;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Services\PolaTanam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenggunaanLahanController extends Controller
{
    /**
     * Rekap rencana tanam (penggunaan lahan untuk ajuan RDKK) seluruh petani.
     */
    public function index(Request $request): View
    {
        $daftarMusimTanam = MusimTanam::orderByDesc('tahun')->orderBy('periode')->get();

        $musimTanam = $daftarMusimTanam->firstWhere('id', $request->integer('musim_tanam_id'))
            ?? $daftarMusimTanam->first();

        $daftarPetani = collect();

        if ($musimTanam) {
            $saringMusim = fn ($query) => $query->where('penggunaan_lahan.musim_tanam_id', $musimTanam->id);

            $daftarPetani = Petani::query()
                ->where('aktif', true)
                ->withCount('lahan')
                ->withSum(['penggunaanLahan as total_luas_tanam_m2' => $saringMusim], 'luas_tanam_m2')
                ->with(['penggunaanLahan' => fn ($query) => $saringMusim($query)->with('komoditas')])
                ->orderBy('nama')
                ->get();
        }

        return view('penggunaan-lahan.index', [
            'daftarMusimTanam' => $daftarMusimTanam,
            'musimTanam' => $musimTanam,
            'daftarPetani' => $daftarPetani,
            'batasLuasM2' => (int) config('poktan.batas_luas_m2'),
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
            'polaBawaan' => collect(config('poktan.pola_tanam_bawaan'))
                ->map(fn (string $nama) => Komoditas::where('nama', $nama)->value('id')),
        ]);
    }

    /**
     * Mengisi rencana tanam semua petani sekaligus dengan satu pola (misalnya Padi–Padi–Jagung).
     * Setelah itu ketua cukup mengubah petani yang rencananya berbeda.
     */
    public function terapkanPola(TerapkanPolaRequest $request, PolaTanam $polaTanam): RedirectResponse
    {
        $tahun = $request->integer('tahun');
        $hasil = $polaTanam->terapkanPola($tahun, $request->pola(), $request->boolean('timpa'), $request->boolean('ikuti_realisasi'));

        $pesan = "Pola tanam {$tahun} diterapkan pada {$hasil['diisi']} isian bidang per musim tanam.";

        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} isian dilewati karena sudah diisi sebelumnya.";
        }

        $redirect = redirect()
            ->route('penggunaan-lahan.index', ['musim_tanam_id' => MusimTanam::where('tahun', $tahun)->orderBy('periode')->value('id')])
            ->with('status', $pesan);

        if ($hasil['musim_tidak_ada'] !== []) {
            $redirect->with('peringatan', 'MT '.implode(', MT ', $hasil['musim_tidak_ada'])." {$tahun} belum dibuat di menu Musim Tanam, sehingga tidak diisi.");
        }

        return $redirect;
    }

    /**
     * Formulir penggunaan semua bidang lahan seorang petani pada satu musim tanam.
     */
    public function edit(MusimTanam $musimTanam, Petani $petani): View
    {
        $petani->load('lahan');

        $penggunaanPerLahan = PenggunaanLahan::query()
            ->whereIn('lahan_id', $petani->lahan->pluck('id'))
            ->where('musim_tanam_id', $musimTanam->id)
            ->get()
            ->keyBy('lahan_id');

        return view('penggunaan-lahan.edit', [
            'musimTanam' => $musimTanam,
            'petani' => $petani,
            'penggunaanPerLahan' => $penggunaanPerLahan,
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
            'batasLuasM2' => (int) config('poktan.batas_luas_m2'),
        ]);
    }

    /**
     * Menyimpan penggunaan lahan. Bidang yang dicentang disimpan, yang tidak dicentang dihapus.
     * Total di atas batas tetap disimpan; luas perhitungannya dipotong saat menghitung pupuk.
     */
    public function update(PenggunaanLahanRequest $request, MusimTanam $musimTanam, Petani $petani): RedirectResponse
    {
        $isianBidang = $request->validated('bidang', []);

        DB::transaction(function () use ($petani, $musimTanam, $isianBidang) {
            foreach ($petani->lahan as $lahan) {
                $isian = $isianBidang[$lahan->id] ?? null;

                if ($isian !== null && (bool) $isian['ditanam']) {
                    PenggunaanLahan::updateOrCreate(
                        ['lahan_id' => $lahan->id, 'musim_tanam_id' => $musimTanam->id],
                        ['komoditas_id' => $isian['komoditas_id'], 'luas_tanam_m2' => $isian['luas_tanam_m2']],
                    );
                } else {
                    PenggunaanLahan::query()
                        ->where('lahan_id', $lahan->id)
                        ->where('musim_tanam_id', $musimTanam->id)
                        ->delete();
                }
            }
        });

        $luasTanamM2 = $petani->luasTanamM2($musimTanam);
        $redirect = redirect()
            ->route('penggunaan-lahan.index', ['musim_tanam_id' => $musimTanam->id])
            ->with('status', "Rencana tanam {$petani->nama} pada {$musimTanam->label()} berhasil disimpan.");

        if ($luasTanamM2 > (int) config('poktan.batas_luas_m2')) {
            $luasHa = number_format($luasTanamM2 / 10000, 4, ',', '.');

            $redirect->with('peringatan', "Total luas tanam {$petani->nama} {$luasHa} ha melebihi batas 2 ha. Data tetap disimpan, tetapi luas untuk perhitungan pupuk dipotong menjadi 2 ha.");
        }

        return $redirect;
    }
}