<?php

namespace App\Models;

use Database\Factories\DesaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master alamat tingkat desa. Berlaku untuk semua poktan (tidak dipisah per poktan).
 */
#[Table('desa')]
#[Fillable(['nama', 'kecamatan', 'kabupaten', 'provinsi'])]
class Desa extends Model
{
    /** @use HasFactory<DesaFactory> */
    use HasFactory;

    /**
     * @return HasMany<Dusun, $this>
     */
    public function dusun(): HasMany
    {
        return $this->hasMany(Dusun::class);
    }

    /**
     * Gapoktan yang berwilayah di desa ini.
     *
     * @return HasMany<Gapoktan, $this>
     */
    public function gapoktan(): HasMany
    {
        return $this->hasMany(Gapoktan::class);
    }

    /**
     * Contoh: "Ds. Carangrejo, Kec. Kesamben, Kab. Jombang".
     */
    public function label(): string
    {
        return "Ds. {$this->nama}, Kec. {$this->kecamatan}, Kab. {$this->kabupaten}";
    }
}