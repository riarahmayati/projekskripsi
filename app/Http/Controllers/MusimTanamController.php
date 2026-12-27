<?php

namespace App\Http\Controllers;

use App\Http\Requests\MusimTanamRequest;
use App\Models\MusimTanam;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MusimTanamController extends Controller
{
    /**
     * Menampilkan daftar musim tanam beserta formulir tambah.
     */
    public function index(): View
    {
        return view('musim-tanam.index', [
            'daftarMusimTanam' => MusimTanam::orderByDesc('tahun')->orderBy('periode')->get(),
        ]);
    }

    /**
     * Menyimpan musim tanam baru.
     */
    public function store(MusimTanamRequest $request): RedirectResponse
    {
        $musimTanam = MusimTanam::create($request->validated());

        return redirect()
            ->route('musim-tanam.index')
            ->with('status', "{$musimTanam->label()} berhasil ditambahkan.");
    }

    /**
     * Menampilkan formulir ubah musim tanam.
     */
    public function edit(MusimTanam $musimTanam): View
    {
        return view('musim-tanam.edit', [
            'musimTanam' => $musimTanam,
        ]);
    }

    /**
     * Menyimpan perubahan musim tanam.
     */
    public function update(MusimTanamRequest $request, MusimTanam $musimTanam): RedirectResponse
    {
        $musimTanam->update($request->validated());

        return redirect()
            ->route('musim-tanam.index')
            ->with('status', "{$musimTanam->label()} berhasil diperbarui.");
    }

    /**
     * Menghapus musim tanam yang belum dipakai.
     */
    public function destroy(MusimTanam $musimTanam): RedirectResponse
    {
        if ($musimTanam->sedangDipakai()) {
            return back()->with('error', "{$musimTanam->label()} tidak dapat dihapus karena sudah dipakai pada penggunaan lahan atau kuota resmi.");
        }

        $musimTanam->delete();

        return redirect()
            ->route('musim-tanam.index')
            ->with('status', "{$musimTanam->label()} berhasil dihapus.");
    }
}