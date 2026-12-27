<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HakAksesRequest;
use App\Models\HakAkses;
use App\Services\HakAksesPeran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HakAksesController extends Controller
{
    /**
     * Tabel fitur × peran. Setiap sel berisi tingkat akses yang berlaku sekarang.
     */
    public function index(HakAksesPeran $hakAkses): View
    {
        return view('admin.hak-akses.index', [
            'daftarKelompok' => collect(HakAkses::FITUR)->groupBy('kelompok', preserveKeys: true),
            'hakAkses' => $hakAkses,
        ]);
    }

    /**
     * Menyimpan pengaturan. Berlaku untuk semua akun dengan peran tersebut.
     */
    public function update(HakAksesRequest $request, HakAksesPeran $hakAkses): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated('akses') as $peran => $daftarFitur) {
                foreach ($daftarFitur as $fitur => $tingkat) {
                    HakAkses::updateOrCreate(['peran' => $peran, 'fitur' => $fitur], ['tingkat' => $tingkat]);
                }
            }
        });

        $hakAkses->lupakan();

        return redirect()
            ->route('admin.hak-akses.index')
            ->with('status', 'Pengaturan hak akses berhasil disimpan dan langsung berlaku untuk semua akun.');
    }
}