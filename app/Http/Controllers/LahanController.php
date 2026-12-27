<?php

namespace App\Http\Controllers;

use App\Http\Requests\LahanRequest;
use App\Models\Lahan;
use App\Models\Petani;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LahanController extends Controller
{
    /**
     * Menampilkan daftar bidang lahan, bisa disaring per petani atau dicari.
     */
    public function index(Request $request): View
    {
        $petaniTerpilih = $request->filled('petani_id')
            ? Petani::find($request->integer('petani_id'))
            : null;
        $kataKunci = $request->string('cari')->trim()->toString();

        $daftarLahan = Lahan::query()
            ->with('petani')
            ->when($petaniTerpilih, fn ($query) => $query->where('petani_id', $petaniTerpilih->id))
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($query) use ($kataKunci) {
                    $query->where('nomor_sppt', 'like', "%{$kataKunci}%")
                        ->orWhereHas('petani', fn ($query) => $query->where('nama', 'like', "%{$kataKunci}%"));
                });
            })
            ->orderBy(Petani::select('nama')->whereColumn('petani.id', 'lahan.petani_id'))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('lahan.index', [
            'daftarLahan' => $daftarLahan,
            'daftarPetani' => Petani::orderBy('nama')->get(['id', 'nama']),
            'petaniTerpilih' => $petaniTerpilih,
            'totalLuasPetaniM2' => $petaniTerpilih?->lahan()->sum('luas_m2'),
            'kataKunci' => $kataKunci,
        ]);
    }

    /**
     * Menampilkan formulir tambah lahan. Petani bisa langsung terpilih lewat ?petani_id=.
     */
    public function create(Request $request): View
    {
        return view('lahan.create', [
            'lahan' => new Lahan([
                'petani_id' => $request->integer('petani_id') ?: null,
                'status_kepemilikan' => 'pemilik',
            ]),
            'daftarPetani' => Petani::orderBy('nama')->get(['id', 'nama', 'aktif']),
        ]);
    }

    /**
     * Menyimpan bidang lahan baru.
     */
    public function store(LahanRequest $request): RedirectResponse
    {
        $lahan = Lahan::create($request->validated());

        return redirect()
            ->route('lahan.index', ['petani_id' => $lahan->petani_id])
            ->with('status', 'Bidang lahan berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah lahan.
     */
    public function edit(Lahan $lahan): View
    {
        return view('lahan.edit', [
            'lahan' => $lahan,
            'daftarPetani' => Petani::orderBy('nama')->get(['id', 'nama', 'aktif']),
        ]);
    }

    /**
     * Menyimpan perubahan bidang lahan.
     */
    public function update(LahanRequest $request, Lahan $lahan): RedirectResponse
    {
        $lahan->update($request->validated());

        return redirect()
            ->route('lahan.index', ['petani_id' => $lahan->petani_id])
            ->with('status', 'Data bidang lahan berhasil diperbarui.');
    }

    /**
     * Menghapus bidang lahan, hanya jika belum pernah dicatat penggunaannya.
     */
    public function destroy(Lahan $lahan): RedirectResponse
    {
        if ($lahan->penggunaan()->exists() || $lahan->realisasiTanam()->exists()) {
            return back()->with(
                'error',
                'Bidang lahan ini tidak dapat dihapus karena sudah dicatat rencana atau realisasi tanamnya pada musim tanam.'
            );
        }

        $lahan->delete();

        return back()->with('status', 'Bidang lahan berhasil dihapus.');
    }
}