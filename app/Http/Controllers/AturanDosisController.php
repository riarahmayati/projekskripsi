<?php

namespace App\Http\Controllers;

use App\Http\Requests\AturanDosisRequest;
use App\Models\AturanDosis;
use App\Models\Desa;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AturanDosisController extends Controller
{
    /**
     * Menampilkan basis aturan dosis. Super Admin mengelola semua kecamatan;
     * ketua poktan hanya melihat aturan kecamatan poktannya.
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $tahunTerpilih = $request->filled('tahun') ? $request->integer('tahun') : null;
        $kecamatanTerpilih = match (true) {
            $pengguna->adalahPoktan() => $pengguna->poktan->kecamatan,
            $pengguna->adalahGapoktan() => $pengguna->gapoktan->kecamatan,
            default => $request->filled('kecamatan') ? $request->string('kecamatan')->toString() : null,
        };

        $daftarAturan = AturanDosis::query()
            ->with(['komoditas', 'jenisPupuk'])
            ->when($kecamatanTerpilih, fn ($query) => $query->where('kecamatan', $kecamatanTerpilih))
            ->when($tahunTerpilih, fn ($query) => $query->where('tahun', $tahunTerpilih))
            ->orderBy('kecamatan')
            ->orderByDesc('tahun')
            ->orderBy(Komoditas::select('nama')->whereColumn('komoditas.id', 'aturan_dosis.komoditas_id'))
            ->orderBy('jenis_pupuk_id')
            ->get();

        return view('aturan-dosis.index', [
            'daftarAturan' => $daftarAturan,
            'daftarTahun' => AturanDosis::query()->distinct()->orderByDesc('tahun')->pluck('tahun'),
            'tahunTerpilih' => $tahunTerpilih,
            'kecamatanTerpilih' => $kecamatanTerpilih,
            'daftarKecamatan' => $this->daftarKecamatan(),
            'bolehKelola' => $pengguna->bolehKelola('aturan_dosis'),
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
            'daftarJenisPupuk' => JenisPupuk::orderBy('id')->get(),
        ]);
    }

    /**
     * Menyimpan aturan dosis baru.
     */
    public function store(AturanDosisRequest $request): RedirectResponse
    {
        $aturan = AturanDosis::create($request->validated());

        return redirect()
            ->route('aturan-dosis.index')
            ->with('status', "Aturan {$aturan->kode()} berhasil ditambahkan.");
    }

    /**
     * Menampilkan formulir ubah aturan dosis.
     */
    public function edit(AturanDosis $aturanDosis): View
    {
        return view('aturan-dosis.edit', [
            'aturan' => $aturanDosis,
            'daftarKecamatan' => $this->daftarKecamatan(),
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
            'daftarJenisPupuk' => JenisPupuk::orderBy('id')->get(),
        ]);
    }

    /**
     * Menyimpan perubahan aturan dosis.
     */
    public function update(AturanDosisRequest $request, AturanDosis $aturanDosis): RedirectResponse
    {
        $aturanDosis->update($request->validated());

        return redirect()
            ->route('aturan-dosis.index')
            ->with('status', "Aturan {$aturanDosis->kode()} berhasil diperbarui.");
    }

    /**
     * Menghapus aturan dosis.
     */
    public function destroy(AturanDosis $aturanDosis): RedirectResponse
    {
        $kode = $aturanDosis->kode();
        $aturanDosis->delete();

        return redirect()
            ->route('aturan-dosis.index')
            ->with('status', "Aturan {$kode} berhasil dihapus.");
    }

    /**
     * Kecamatan yang ada di master alamat, untuk pilihan dan saringan.
     *
     * @return Collection<int, string>
     */
    private function daftarKecamatan(): Collection
    {
        return Desa::query()->distinct()->orderBy('kecamatan')->pluck('kecamatan');
    }
}