<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PoktanRequest;
use App\Models\Desa;
use App\Models\Gapoktan;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PoktanController extends Controller
{
    /**
     * Daftar poktan, bisa disaring per gapoktan.
     */
    public function index(Request $request): View
    {
        $gapoktanTerpilih = $request->filled('gapoktan_id') ? Gapoktan::find($request->integer('gapoktan_id')) : null;

        return view('admin.poktan.index', [
            'daftarPoktan' => Poktan::query()
                ->with('gapoktan')
                ->withCount(['petani', 'users'])
                ->when($gapoktanTerpilih, fn ($query) => $query->where('gapoktan_id', $gapoktanTerpilih->id))
                ->orderBy('nama')
                ->get(),
            'daftarGapoktan' => Gapoktan::orderBy('nama')->get(),
            'gapoktanTerpilih' => $gapoktanTerpilih,
        ]);
    }

    public function create(): View
    {
        return view('admin.poktan.create', [
            'poktan' => new Poktan,
            'daftarGapoktan' => Gapoktan::orderBy('nama')->get(),
            'daftarDesa' => $this->daftarDesa(),
        ]);
    }

    /**
     * Membuat poktan baru sekaligus akun ketuanya dan data master awalnya
     * (komoditas, jenis pupuk, musim tanam tahun berjalan).
     */
    public function store(PoktanRequest $request): RedirectResponse
    {
        $poktan = DB::transaction(function () use ($request) {
            $poktan = Poktan::create($request->safe()->except(['username', 'password']));
            $poktan->buatDataAwal(now()->year);

            User::create([
                'peran' => User::PERAN_POKTAN,
                'poktan_id' => $poktan->id,
                'name' => $poktan->nama_ketua,
                'username' => $request->validated('username'),
                'password' => $request->validated('password'),
            ]);

            return $poktan;
        });

        return redirect()
            ->route('admin.poktan.index')
            ->with('status', "Poktan {$poktan->nama} dan akun ketuanya ({$request->validated('username')}) berhasil dibuat.");
    }

    public function edit(Poktan $poktan): View
    {
        return view('admin.poktan.edit', [
            'poktan' => $poktan,
            'daftarGapoktan' => Gapoktan::orderBy('nama')->get(),
            'daftarDesa' => $this->daftarDesa(),
        ]);
    }

    public function update(PoktanRequest $request, Poktan $poktan): RedirectResponse
    {
        $poktan->update($request->validated());

        return redirect()
            ->route('admin.poktan.index')
            ->with('status', "Poktan {$poktan->nama} berhasil diperbarui.");
    }

    /**
     * Poktan hanya dapat dihapus jika belum punya data petani.
     * Musim tanam, catatan RDKK, dan akun ketuanya ikut dihapus.
     * Komoditas, jenis pupuk, aturan dosis, dan kios adalah master umum sehingga tidak ikut dihapus.
     */
    public function destroy(Poktan $poktan): RedirectResponse
    {
        if ($poktan->petani()->exists()) {
            return back()->with('error', "Poktan {$poktan->nama} sudah memiliki data petani sehingga tidak dapat dihapus. Nonaktifkan akun ketuanya jika poktan tidak dipakai lagi.");
        }

        DB::transaction(function () use ($poktan) {
            $poktan->rdkk()->delete();
            $poktan->musimTanam()->delete();
            $poktan->users()->delete();
            $poktan->delete();
        });

        return redirect()
            ->route('admin.poktan.index')
            ->with('status', "Poktan {$poktan->nama} berhasil dihapus.");
    }

    /**
     * Master alamat untuk pilihan wilayah hamparan, dikelompokkan per desa.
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