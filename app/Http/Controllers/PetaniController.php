<?php

namespace App\Http\Controllers;

use App\Http\Requests\PetaniRequest;
use App\Models\Desa;
use App\Models\Dusun;
use App\Models\Petani;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetaniController extends Controller
{
    /**
     * Menampilkan daftar petani, dengan pencarian berdasarkan nama atau NIK
     * dan saringan per dusun.
     */
    public function index(Request $request): View
    {
        $kataKunci = $request->string('cari')->trim()->toString();
        $dusunTerpilih = $request->filled('dusun_id') ? Dusun::find($request->integer('dusun_id')) : null;

        $daftarPetani = Petani::query()
            ->with('dusun.desa')
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($query) use ($kataKunci) {
                    $query->where('nama', 'like', "%{$kataKunci}%")
                        ->orWhere('nik', 'like', "%{$kataKunci}%");
                });
            })
            ->when($dusunTerpilih, fn ($query) => $query->where('dusun_id', $dusunTerpilih->id))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('petani.index', [
            'daftarPetani' => $daftarPetani,
            'kataKunci' => $kataKunci,
            'daftarDesa' => $this->daftarDesa(),
            'dusunTerpilih' => $dusunTerpilih,
            'dusunPoktan' => $request->user()->poktan->dusun_id,
        ]);
    }

    /**
     * Menampilkan formulir tambah petani.
     */
    public function create(): View
    {
        return view('petani.create', [
            'petani' => new Petani(['aktif' => true]),
            'daftarDesa' => $this->daftarDesa(),
        ]);
    }

    /**
     * Menyimpan petani baru.
     */
    public function store(PetaniRequest $request): RedirectResponse
    {
        $petani = Petani::create($request->validated());

        return redirect()
            ->route('petani.index')
            ->with('status', "Petani {$petani->nama} berhasil ditambahkan.");
    }

    /**
     * Menampilkan formulir ubah petani.
     */
    public function edit(Petani $petani): View
    {
        return view('petani.edit', [
            'petani' => $petani,
            'daftarDesa' => $this->daftarDesa(),
        ]);
    }

    /**
     * Menyimpan perubahan data petani.
     */
    public function update(PetaniRequest $request, Petani $petani): RedirectResponse
    {
        $petani->update($request->validated());

        return redirect()
            ->route('petani.index')
            ->with('status', "Data petani {$petani->nama} berhasil diperbarui.");
    }

    /**
     * Menghapus petani, hanya jika belum punya lahan atau kuota resmi.
     */
    public function destroy(Petani $petani): RedirectResponse
    {
        if ($petani->lahan()->exists() || $petani->kuotaResmi()->exists()) {
            return back()->with(
                'error',
                "Petani {$petani->nama} tidak dapat dihapus karena masih memiliki data lahan atau kuota. Ubah statusnya menjadi tidak aktif."
            );
        }

        $petani->delete();

        return redirect()
            ->route('petani.index')
            ->with('status', "Petani {$petani->nama} berhasil dihapus.");
    }

    /**
     * Master alamat untuk pilihan dusun, dikelompokkan per desa.
     *
     * @return Collection<int, Desa>
     */
    private function daftarDesa(): Collection
    {
        return Desa::query()
            ->with(['dusun' => fn ($query) => $query->orderBy('nama')])
            ->whereHas('dusun')
            ->orderBy('nama')
            ->get();
    }
}