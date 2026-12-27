<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('lahan')]
#[Fillable(['petani_id', 'nomor_sppt', 'luas_m2', 'status_kepemilikan', 'koordinat', 'keterangan'])]
class Lahan extends Model
{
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
     * Luas dalam hektare, hanya untuk tampilan. Perhitungan tetap memakai luas_m2.
     */
    public function luasHektare(): float
    {
        return $this->luas_m2 / 10000;
    }
}