<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PantauPoktan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PantauPoktanController extends Controller
{
    /**
     * Mengganti poktan yang sedang dipantau Super Admin, lalu kembali ke halaman sebelumnya.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'poktan_id' => ['required', 'integer', Rule::exists('poktan', 'id')],
        ]);

        $request->session()->put(PantauPoktan::SESSION, (int) $data['poktan_id']);

        return back();
    }
}