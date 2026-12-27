<?php

namespace App\Models;

use App\Models\Scopes\MilikPoktanPengguna;
use Database\Factories\LahanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('lahan')]
#[Fillable(['petani_id', 'nomor_sppt', 'luas_m2', 'status_kepemilikan', 'koordinat', 'batas_utara', 'batas_selatan', 'batas_barat', 'batas_timur', 'keterangan'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class Lahan extends Model
{
    /** @use HasFactory<LahanFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'luas_m2' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Petani, $this>
     */
    public function petani(): BelongsTo
    {
        return $this->belongsTo(Petani::class);
    }

    /**
     * @return HasMany<PenggunaanLahan, $this>
     */
    public function penggunaan(): HasMany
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
     * Luas dalam hektare, hanya untuk tampilan. Perhitungan tetap memakai luas_m2.
     */
    public function luasHektare(): float
    {
        return $this->luas_m2 / 10000;
    }
}