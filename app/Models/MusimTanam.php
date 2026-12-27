<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('musim_tanam')]
#[Fillable(['tahun', 'periode', 'tanggal_mulai', 'tanggal_selesai'])]
class MusimTanam extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'periode' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * Label musim tanam, contoh: "MT 1 2026".
     */
    public function label(): string
    {
        return "MT {$this->periode} {$this->tahun}";
    }

    /**
     * @return HasMany<PenggunaanLahan, $this>
     */
    public function penggunaanLahan(): HasMany
    {
        return $this->hasMany(PenggunaanLahan::class);
    }

    /**
     * @return HasMany<KuotaResmi, $this>
     */
    public function kuotaResmi(): HasMany
    {
        return $this->hasMany(KuotaResmi::class);
    }
}