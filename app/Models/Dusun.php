<?php

namespace App\Models;

use Database\Factories\DusunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master alamat tingkat dusun, selalu berada di dalam satu desa.
 */
#[Table('dusun')]
#[Fillable(['nama'])]
class Dusun extends Model
{
    /** @use HasFactory<DusunFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Desa, $this>
     */
    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    /**
     * Poktan yang wilayah hamparannya di dusun ini.
     *
     * @return HasMany<Poktan, $this>
     */
    public function poktan(): HasMany
    {
        return $this->hasMany(Poktan::class);
    }

    /**
     * Petani yang beralamat di dusun ini.
     *
     * @return HasMany<Petani, $this>
     */
    public function petani(): HasMany
    {
        return $this->hasMany(Petani::class);
    }
}