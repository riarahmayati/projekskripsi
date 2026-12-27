<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PenggunaRequest;
use App\Models\Gapoktan;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    /**
     * Daftar semua akun, bisa disaring per peran.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'peran' => ['nullable', Rule::in(array_keys(User::LABEL_PERAN))],
        ]);

        return view('admin.pengguna.index', [
            'daftarPengguna' => User::query()
                ->with(['poktan', 'gapoktan'])
                ->when($request->input('peran'), fn ($query, $peran) => $query->where('peran', $peran))
                ->orderBy('peran')
                ->orderBy('name')
                ->get(),
            'peranTerpilih' => $request->input('peran'),
        ]);
    }

    public function create(): View
    {
        return view('admin.pengguna.create', [
            'pengguna' => new User(['peran' => User::PERAN_POKTAN]),
            'daftarGapoktan' => Gapoktan::orderBy('nama')->get(),
            'daftarPoktan' => Poktan::with('gapoktan')->orderBy('nama')->get(),
        ]);
    }

    public function store(PenggunaRequest $request): RedirectResponse
    {
        $pengguna = User::create($request->validated());

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', "Akun {$pengguna->username} ({$pengguna->labelPeran()}) berhasil dibuat.");
    }

    public function edit(User $pengguna): View
    {
        return view('admin.pengguna.edit', [
            'pengguna' => $pengguna,
            'daftarGapoktan' => Gapoktan::orderBy('nama')->get(),
            'daftarPoktan' => Poktan::with('gapoktan')->orderBy('nama')->get(),
        ]);
    }

    public function update(PenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $pengguna->update($request->validated());

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', "Akun {$pengguna->username} berhasil diperbarui.");
    }

    /**
     * Mengaktifkan atau menonaktifkan akun. Akun nonaktif tidak bisa login,
     * tetapi datanya tetap tersimpan. Super Admin tidak dapat menonaktifkan dirinya sendiri.
     */
    public function ubahStatus(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        $keadaan = $pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$pengguna->username} berhasil {$keadaan}.");
    }

    /**
     * Mengganti password akun lain, misalnya ketua poktan yang lupa password.
     */
    public function resetPassword(Request $request, User $pengguna): RedirectResponse
    {
        $request->validateWithBag('resetPassword', [
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Ulangi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $pengguna->update(['password' => $request->input('password')]);

        return redirect()
            ->route('admin.pengguna.edit', $pengguna)
            ->with('status', "Password akun {$pengguna->username} berhasil diganti. Sampaikan password baru kepada pemilik akun.");
    }
}