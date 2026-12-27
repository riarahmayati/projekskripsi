<?php

namespace App\Http\Middleware;

use App\Models\HakAkses;
use App\Services\PantauPoktan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman menurut hak akses peran yang diatur Super Admin.
 *
 * Pemakaian di routes: ->middleware('akses:petani')
 *  - Membuka halaman (GET), misalnya daftar petani      → butuh tingkat "lihat".
 *  - Membuka formulir tambah/ubah (route *.create, *.edit)
 *    atau menyimpan, mengubah, menghapus (POST, PUT, PATCH, DELETE) → butuh tingkat "kelola".
 */
class PastikanAkses
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $fitur): Response
    {
        $boleh = $this->butuhKelola($request)
            ? $request->user()?->bolehKelola($fitur)
            : $request->user()?->bolehLihat($fitur);

        if (! $boleh) {
            abort(403, 'Fitur ini tidak tersedia untuk peran Anda.');
        }

        // Super Admin membuka data poktan dalam mode pantau: satu poktan pilihan, hanya lihat.
        if ($request->user()->adalahSuperAdmin() && in_array($fitur, HakAkses::PANTAU_SUPER_ADMIN, true)) {
            app(PantauPoktan::class)->masuk($request, $fitur);
        }

        return $next($request);
    }

    private function butuhKelola(Request $request): bool
    {
        if (! $request->isMethodSafe()) {
            return true;
        }

        return Str::endsWith((string) $request->route()?->getName(), ['.create', '.edit']);
    }
}