<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesaRequest;
use App\Models\Desa;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DesaController extends Controller
{
    /**
     * Daftar desa beserta dusunnya, dan formulir tambah desa.
     */
    public function index(): View
    {
        return view('admin.desa.index', [
            'daftarDesa' => Desa::query()
                ->with(['dusun' => fn ($query) => $query->withCount('petani')->orderBy('nama')])
                ->orderBy('kabupaten')
                ->orderBy('kecamatan')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(DesaRequest $request): RedirectResponse
    {
        $desa = Desa::create($request->validated());

        return redirect()
            ->route('admin.desa.edit', $desa)
            ->with('status', "Desa {$desa->nama} berhasil ditambahkan. Sekarang tambahkan dusun-dusunnya.");
    }

    /**
     * Formulir ubah desa sekaligus pengelolaan dusun di dalamnya.
     */
    public function edit(Desa $desa): View
    {
        return view('admin.desa.edit', [
            'desa' => $desa,
            'daftarDusun' => $desa->dusun()->withCount('petani')->orderBy('nama')->get(),
        ]);
    }

    public function update(DesaRequest $request, Desa $desa): RedirectResponse
    {
        $desa->update($request->validated());

        return redirect()
            ->route('admin.desa.index')
            ->with('status', "Desa {$desa->nama} berhasil diperbarui.");
    }

    /**
     * Desa hanya dapat dihapus jika belum memiliki dusun.
     */
    public function destroy(Desa $desa): RedirectResponse
    {
        if ($desa->dusun()->exists()) {
            return back()->with('error', "Desa {$desa->nama} masih memiliki dusun. Hapus dusunnya terlebih dahulu.");
        }
        
        if ($desa->gapoktan()->exists()) {
            return back()->with('error', "Desa {$desa->nama} masih menjadi wilayah gapoktan sehingga tidak dapat dihapus.");
        }

        $desa->delete();

        return redirect()
            ->route('admin.desa.index')
            ->with('status', "Desa {$desa->nama} berhasil dihapus.");
    }
}