<?php

namespace App\Models\Scopes;

use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\PenggunaanLahan;
use App\Models\Poktan;
use App\Models\RealisasiTanam;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use App\Services\PantauPoktan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Pemisah data menurut peran pengguna (global scope).
 *
 *  - Ketua poktan : hanya data poktannya sendiri.
 *  - Gapoktan     : data semua poktan anggotanya.
 *  - Super Admin  : semua data; dalam mode pantau hanya data poktan yang dipilih.
 *
 * Tabel yang punya kolom poktan_id disaring langsung; tabel turunannya
 * (lahan, penggunaan lahan, kuota, transaksi) disaring lewat rantai relasinya.
 */
class MilikPoktanPengguna implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        /** @var User|null $pengguna */
        $pengguna = Auth::user();

        if ($pengguna === null) {
            return;
        }

        $poktanId = $pengguna->adalahSuperAdmin()
            ? request()->attributes->get(PantauPoktan::SARINGAN)
            : $pengguna->poktan_id;

        // Super Admin di luar mode pantau (dashboard, halaman pengelolaan) melihat semua data.
        if ($pengguna->adalahSuperAdmin() && $poktanId === null) {
            return;
        }

        match (true) {
            $model instanceof Lahan, $model instanceof KuotaResmi => $builder->whereHas('petani'),
            $model instanceof PenggunaanLahan, $model instanceof RealisasiTanam => $builder->whereHas('lahan'),
            $model instanceof TransaksiPenebusan => $builder->whereHas('kuotaResmi'),
            $pengguna->adalahGapoktan() => $builder->whereIn(
                $model->qualifyColumn('poktan_id'),
                Poktan::query()->select('id')->where('gapoktan_id', $pengguna->gapoktan_id),
            ),
            default => $builder->where($model->qualifyColumn('poktan_id'), $poktanId),
        };
    }
}