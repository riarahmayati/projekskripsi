<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiPasswordRequest;
use App\Http\Requests\ProfilPoktanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilPoktanController extends Controller
{
    /**
     * Menampilkan identitas poktan dan formulir ganti password.
     */
    public function edit(Request $request): View
    {
        return view('profil.edit', [
            'poktan' => $request->user()->poktan,
        ]);
    }

    /**
     * Menyimpan perubahan identitas poktan.
     */
    public function update(ProfilPoktanRequest $request): RedirectResponse
    {
        $request->user()->poktan->update($request->validated());
        $request->user()->update(['name' => $request->validated('nama_ketua')]);

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Profil poktan berhasil diperbarui.');
    }

    /**
     * Mengganti password akun yang sedang login.
     */
    public function updatePassword(GantiPasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Password berhasil diganti.');
    }
}