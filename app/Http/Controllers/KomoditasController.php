<?php

namespace App\Http\Controllers;

use App\Http\Requests\KomoditasRequest;
use App\Models\Komoditas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KomoditasController extends Controller
{
    /**
     * Menampilkan daftar komoditas beserta formulir tambah.
     */
    public function index(): View
    {
        return view('komoditas.index', [
            'daftarKomoditas' => Komoditas::orderBy('nama')->get(),
        ]);
    }

    /**
     * Menyimpan komoditas baru.
     */
    public function store(KomoditasRequest $request): RedirectResponse
    {
        $komoditas = Komoditas::create($request->validated());

        return redirect()
            ->route('komoditas.index')
            ->with('status', "Komoditas {$komoditas->nama} berhasil ditambahkan.");
    }

    /**
     * Menampilkan formulir ubah komoditas.
     */
    public function edit(Komoditas $komoditas): View
    {
        return view('komoditas.edit', [
            'komoditas' => $komoditas,
        ]);
    }

    /**
     * Menyimpan perubahan komoditas.
     */
    public function update(KomoditasRequest $request, Komoditas $komoditas): RedirectResponse
    {
        $komoditas->update($request->validated());

        return redirect()
            ->route('komoditas.index')
            ->with('status', "Komoditas {$komoditas->nama} berhasil diperbarui.");
    }

    /**
     * Menghapus komoditas yang belum dipakai.
     */
    public function destroy(Komoditas $komoditas): RedirectResponse
    {
        if ($komoditas->sedangDipakai()) {
            return back()->with('error', "Komoditas {$komoditas->nama} tidak dapat dihapus karena sudah dipakai pada aturan dosis, penggunaan lahan, atau kuota resmi.");
        }

        $komoditas->delete();

        return redirect()
            ->route('komoditas.index')
            ->with('status', "Komoditas {$komoditas->nama} berhasil dihapus.");
    }
}