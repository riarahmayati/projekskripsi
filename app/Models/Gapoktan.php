<?php

namespace App\Models;

use Database\Factories\GapoktanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('gapoktan')]
#[Fillable(['nama', 'desa_id', 'desa', 'kecamatan', 'kabupaten', 'nama_ketua'])]
class Gapoktan extends Model
{
    /** @use HasFactory<GapoktanFactory> */
    use HasFactory;

    /**
     * Desa wilayah gapoktan (dari master alamat).
     *
     * @return BelongsTo<Desa, $this>
     */
    public function wilayahDesa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'desa_id');
    }

    /**
     * Poktan anggota gapoktan ini.
     *
     * @return HasMany<Poktan, $this>
     */
    public function poktan(): HasMany
    {
        return $this->hasMany(Poktan::class);
    }

    /**
     * Akun pengurus gapoktan.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}