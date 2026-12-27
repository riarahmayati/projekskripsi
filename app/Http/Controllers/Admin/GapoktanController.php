<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GapoktanRequest;
use App\Models\Desa;
use App\Models\Gapoktan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GapoktanController extends Controller
{
    /**
     * Daftar gapoktan beserta formulir tambah.
     */
    public function index(): View
    {
        return view('admin.gapoktan.index', [
            'daftarGapoktan' => Gapoktan::withCount(['poktan', 'users'])->orderBy('nama')->get(),
            'daftarDesa' => Desa::orderBy('nama')->get(),
        ]);
    }

    public function store(GapoktanRequest $request): RedirectResponse
    {
        $gapoktan = Gapoktan::create($request->validated());

        return redirect()
            ->route('admin.gapoktan.index')
            ->with('status', "Gapoktan {$gapoktan->nama} berhasil ditambahkan. Buat akun pengurusnya lewat menu Pengguna & Peran.");
    }

    public function edit(Gapoktan $gapoktan): View
    {
        return view('admin.gapoktan.edit', [
            'gapoktan' => $gapoktan,
            'daftarDesa' => Desa::orderBy('nama')->get(),
        ]);
    }

    public function update(GapoktanRequest $request, Gapoktan $gapoktan): RedirectResponse
    {
        $gapoktan->update($request->validated());

        return redirect()
            ->route('admin.gapoktan.index')
            ->with('status', "Gapoktan {$gapoktan->nama} berhasil diperbarui.");
    }

    /**
     * Gapoktan hanya dapat dihapus jika tidak lagi membawahi poktan.
     * Akun pengurusnya ikut dihapus.
     */
    public function destroy(Gapoktan $gapoktan): RedirectResponse
    {
        if ($gapoktan->poktan()->exists()) {
            return back()->with('error', "Gapoktan {$gapoktan->nama} masih membawahi poktan. Pindahkan atau hapus poktannya terlebih dahulu.");
        }

        DB::transaction(function () use ($gapoktan) {
            $gapoktan->users()->delete();
            $gapoktan->delete();
        });

        return redirect()
            ->route('admin.gapoktan.index')
            ->with('status', "Gapoktan {$gapoktan->nama} berhasil dihapus.");
    }
}