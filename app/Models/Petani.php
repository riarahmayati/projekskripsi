<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Table('petani')]
#[Fillable(['nik', 'no_kk', 'nama', 'alamat', 'no_hp', 'aktif'])]
class Petani extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * Seluruh bidang lahan milik atau garapan petani.
     *
     * @return HasMany<Lahan, $this>
     */
    public function lahan(): HasMany
    {
        return $this->hasMany(Lahan::class);
    }

    /**
     * Seluruh catatan penggunaan lahan petani, melalui tabel lahan.
     *
     * @return HasManyThrough<PenggunaanLahan, Lahan, $this>
     */
    public function penggunaanLahan(): HasManyThrough
    {
        return $this->hasManyThrough(PenggunaanLahan::class, Lahan::class);
    }

    /**
     * @return HasMany<KuotaResmi, $this>
     */
    public function kuotaResmi(): HasMany
    {
        return $this->hasMany(KuotaResmi::class);
    }

    /**
     * NIK yang disamarkan untuk tampilan daftar, contoh: 3517********0001.
     */
    public function nikSamaran(): string
    {
        return substr($this->nik, 0, 4).str_repeat('*', 8).substr($this->nik, -4);
    }
}