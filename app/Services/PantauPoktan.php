<?php

namespace App\Services;

use App\Models\Poktan;
use Illuminate\Http\Request;

/**
 * Mode pantau Super Admin: melihat data satu poktan seperti yang dilihat ketuanya, tanpa bisa mengubah.
 *
 * Dasar: Super Admin dalam penerapan nyata adalah PPL/BPP, yang mendampingi poktan menyusun RDKK
 * dan ikut menyetujui rekap RDKK tingkat desa, sehingga perlu bisa melihat data poktan.
 * Pengisian dan perubahan data tetap tanggung jawab ketua poktan (pemisahan tugas).
 */
class PantauPoktan
{
    /** Kunci session untuk poktan yang sedang dipantau. */
    public const SESSION = 'pantau_poktan_id';

    /** Kunci atribut request: id poktan yang dipakai global scope untuk menyaring data. */
    public const SARINGAN = 'pantau_poktan_id';

    /** Kunci atribut request: model poktan yang ditampilkan di spanduk halaman. */
    public const POKTAN = 'pantau_poktan';

    /**
     * Menyiapkan konteks poktan untuk satu permintaan Super Admin.
     * Rekap RDKK tingkat desa mencakup semua poktan satu gapoktan, jadi datanya tidak disaring ke satu poktan.
     */
    public function masuk(Request $request, string $fitur): void
    {
        $poktan = Poktan::with('gapoktan')->find($request->session()->get(self::SESSION))
            ?? Poktan::with('gapoktan')->orderBy('nama')->first();

        abort_if($poktan === null, 404, 'Belum ada poktan yang dapat dipantau.');

        // Relasi hanya diisi di memori untuk permintaan ini; data akun Super Admin tidak berubah.
        $pengguna = $request->user();
        $pengguna->setRelation('poktan', $poktan);
        $pengguna->setRelation('gapoktan', $poktan->gapoktan);

        $request->attributes->set(self::POKTAN, $poktan);

        if ($fitur !== 'rekap_rdkk') {
            $request->attributes->set(self::SARINGAN, $poktan->id);
        }
    }
}