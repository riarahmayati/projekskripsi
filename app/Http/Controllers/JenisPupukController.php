<?php

namespace App\Http\Controllers;

use App\Http\Requests\JenisPupukRequest;
use App\Models\JenisPupuk;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JenisPupukController extends Controller
{
    /**
     * Menampilkan daftar jenis pupuk beserta formulir tambah.
     */
    public function index(): View
    {
        return view('jenis-pupuk.index', [
            'daftarJenisPupuk' => JenisPupuk::orderBy('id')->get(),
        ]);
    }

    /**
     * Menyimpan jenis pupuk baru.
     */
    public function store(JenisPupukRequest $request): RedirectResponse
    {
        $jenisPupuk = JenisPupuk::create($request->validated());

        return redirect()
            ->route('jenis-pupuk.index')
            ->with('status', "Jenis pupuk {$jenisPupuk->nama} berhasil ditambahkan.");
    }

    /**
     * Menampilkan formulir ubah jenis pupuk.
     */
    public function edit(JenisPupuk $jenisPupuk): View
    {
        return view('jenis-pupuk.edit', [
            'jenisPupuk' => $jenisPupuk,
        ]);
    }

    /**
     * Menyimpan perubahan jenis pupuk.
     */
    public function update(JenisPupukRequest $request, JenisPupuk $jenisPupuk): RedirectResponse
    {
        $jenisPupuk->update($request->validated());

        return redirect()
            ->route('jenis-pupuk.index')
            ->with('status', "Jenis pupuk {$jenisPupuk->nama} berhasil diperbarui.");
    }

    /**
     * Menghapus jenis pupuk yang belum dipakai.
     */
    public function destroy(JenisPupuk $jenisPupuk): RedirectResponse
    {
        if ($jenisPupuk->sedangDipakai()) {
            return back()->with('error', "Jenis pupuk {$jenisPupuk->nama} tidak dapat dihapus karena sudah dipakai pada aturan dosis atau kuota resmi.");
        }

        $jenisPupuk->delete();

        return redirect()
            ->route('jenis-pupuk.index')
            ->with('status', "Jenis pupuk {$jenisPupuk->nama} berhasil dihapus.");
    }
}