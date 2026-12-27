<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master umum komoditas, dikelola Super Admin dan dipakai semua poktan.
 */
#[Table('komoditas')]
#[Fillable(['nama'])]
class Komoditas extends Model
{
    /** Komoditas penerima pupuk bersubsidi menurut Permentan 15/2025. */
    public const DAFTAR_AWAL = [
        'Padi', 'Jagung', 'Kedelai', 'Ubi Kayu',
        'Cabai', 'Bawang Merah', 'Bawang Putih',
        'Tebu', 'Kakao', 'Kopi',
    ];

    /**
     * Membuat daftar awal jika belum ada (aman dipanggil berulang kali).
     */
    public static function pastikanDaftarAwal(): void
    {
        foreach (self::DAFTAR_AWAL as $nama) {
            self::firstOrCreate(['nama' => $nama]);
        }
    }

    /**
     * @return HasMany<AturanDosis, $this>
     */
    public function aturanDosis(): HasMany
    {
        return $this->hasMany(AturanDosis::class);
    }

    /**
     * @return HasMany<PenggunaanLahan, $this>
     */
    public function penggunaanLahan(): HasMany
    {
        return $this->hasMany(PenggunaanLahan::class);
    }

    /**
     * @return HasMany<RealisasiTanam, $this>
     */
    public function realisasiTanam(): HasMany
    {
        return $this->hasMany(RealisasiTanam::class);
    }

    /**
     * @return HasMany<KuotaResmi, $this>
     */
    public function kuotaResmi(): HasMany
    {
        return $this->hasMany(KuotaResmi::class);
    }

    /**
     * Komoditas yang sudah dipakai data lain tidak boleh dihapus.
     */
    public function sedangDipakai(): bool
    {
        return $this->aturanDosis()->exists()
            || $this->penggunaanLahan()->exists()
            || $this->realisasiTanam()->exists()
            || $this->kuotaResmi()->exists();
    }
}