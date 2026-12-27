<?php

namespace App\Http\Controllers;

use App\Http\Requests\KiosRequest;
use App\Models\Kios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KiosController extends Controller
{
    /**
     * Daftar kios (titik serah). Super Admin mengelola; ketua poktan hanya melihat.
     */
    public function index(Request $request): View
    {
        return view('kios.index', [
            'daftarKios' => Kios::withCount('transaksi')->orderBy('nama')->get(),
            'bolehKelola' => $request->user()->bolehKelola('kios'),
        ]);
    }

    /**
     * Menyimpan kios baru.
     */
    public function store(KiosRequest $request): RedirectResponse
    {
        $kios = Kios::create($request->validated());

        return redirect()
            ->route('kios.index')
            ->with('status', "Kios {$kios->nama} berhasil ditambahkan.");
    }

    /**
     * Formulir ubah kios.
     */
    public function edit(Kios $kios): View
    {
        return view('kios.edit', [
            'kios' => $kios,
        ]);
    }

    /**
     * Menyimpan perubahan kios.
     */
    public function update(KiosRequest $request, Kios $kios): RedirectResponse
    {
        $kios->update($request->validated());

        return redirect()
            ->route('kios.index')
            ->with('status', "Kios {$kios->nama} berhasil diperbarui.");
    }

    /**
     * Menghapus kios yang belum pernah dipakai transaksi.
     */
    public function destroy(Kios $kios): RedirectResponse
    {
        if ($kios->sedangDipakai()) {
            return back()->with('error', "Kios {$kios->nama} tidak dapat dihapus karena sudah tercatat pada RDKK atau transaksi penebusan.");
        }

        $kios->delete();

        return redirect()
            ->route('kios.index')
            ->with('status', "Kios {$kios->nama} berhasil dihapus.");
    }
}