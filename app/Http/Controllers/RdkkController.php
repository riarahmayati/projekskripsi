<?php

namespace App\Http\Controllers;

use App\Http\Requests\RdkkRequest;
use App\Models\Kios;
use App\Models\Rdkk;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RdkkController extends Controller
{
    /**
     * Daftar dokumen RDKK per tahun beserta formulir tambah.
     */
    public function index(): View
    {
        return view('rdkk.index', [
            'daftarRdkk' => Rdkk::with('kios')->orderByDesc('tahun')->get(),
            'daftarKios' => Kios::orderBy('nama')->get(),
            'rdkk' => new Rdkk(['tahun' => now()->year, 'status' => 'disusun']),
        ]);
    }

    public function store(RdkkRequest $request): RedirectResponse
    {
        $rdkk = Rdkk::create($request->validated());

        return redirect()
            ->route('rdkk.index')
            ->with('status', "RDKK tahun {$rdkk->tahun} berhasil dicatat.");
    }

    public function edit(Rdkk $rdkk): View
    {
        return view('rdkk.edit', [
            'rdkk' => $rdkk,
            'daftarKios' => Kios::orderBy('nama')->get(),
        ]);
    }

    public function update(RdkkRequest $request, Rdkk $rdkk): RedirectResponse
    {
        $rdkk->update($request->validated());

        return redirect()
            ->route('rdkk.index')
            ->with('status', "RDKK tahun {$rdkk->tahun} berhasil diperbarui.");
    }

    public function destroy(Rdkk $rdkk): RedirectResponse
    {
        $rdkk->delete();

        return redirect()
            ->route('rdkk.index')
            ->with('status', "Catatan RDKK tahun {$rdkk->tahun} berhasil dihapus.");
    }
}