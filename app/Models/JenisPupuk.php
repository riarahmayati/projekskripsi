<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master umum jenis pupuk, dikelola Super Admin dan dipakai semua poktan.
 */
#[Table('jenis_pupuk')]
#[Fillable(['nama'])]
class JenisPupuk extends Model
{
    public const DAFTAR_AWAL = ['Urea', 'NPK', 'NPK Formula', 'Organik', 'ZA'];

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
     * @return HasMany<KuotaResmi, $this>
     */
    public function kuotaResmi(): HasMany
    {
        return $this->hasMany(KuotaResmi::class);
    }

    /**
     * Jenis pupuk yang sudah dipakai data lain tidak boleh dihapus.
     */
    public function sedangDipakai(): bool
    {
        return $this->aturanDosis()->exists() || $this->kuotaResmi()->exists();
    }
}