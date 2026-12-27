<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DusunRequest;
use App\Models\Desa;
use App\Models\Dusun;
use Illuminate\Http\RedirectResponse;

class DusunController extends Controller
{
    public function store(DusunRequest $request, Desa $desa): RedirectResponse
    {
        $dusun = $desa->dusun()->create($request->validated());

        return redirect()
            ->route('admin.desa.edit', $desa)
            ->with('status', "Dusun {$dusun->nama} berhasil ditambahkan.");
    }

    /**
     * Mengganti nama dusun, misalnya karena salah ketik. Alamat petani ikut berubah otomatis.
     */
    public function update(DusunRequest $request, Dusun $dusun): RedirectResponse
    {
        $dusun->update($request->validated());

        return redirect()
            ->route('admin.desa.edit', $dusun->desa_id)
            ->with('status', "Nama dusun diubah menjadi {$dusun->nama}.");
    }

    /**
     * Dusun yang sudah dipakai sebagai alamat petani tidak boleh dihapus.
     */
    public function destroy(Dusun $dusun): RedirectResponse
    {
        if ($dusun->petani()->withoutGlobalScopes()->exists() || $dusun->poktan()->exists()) {
            return back()->with('error', "Dusun {$dusun->nama} tidak dapat dihapus karena sudah dipakai sebagai alamat petani atau wilayah poktan.");
        }

        $dusun->delete();

        return redirect()
            ->route('admin.desa.edit', $dusun->desa_id)
            ->with('status', "Dusun {$dusun->nama} berhasil dihapus.");
    }
}