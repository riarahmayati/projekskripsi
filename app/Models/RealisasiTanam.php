<?php

namespace App\Models;

use App\Models\Scopes\MilikPoktanPengguna;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Apa yang benar-benar ditanam pada satu bidang lahan dalam satu musim tanam.
 * Rencananya (untuk ajuan RDKK) ada di PenggunaanLahan.
 */
#[Table('realisasi_tanam')]
#[Fillable(['lahan_id', 'musim_tanam_id', 'ditanam', 'komoditas_id', 'luas_tanam_m2', 'keterangan'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class RealisasiTanam extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ditanam' => 'boolean',
            'luas_tanam_m2' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lahan, $this>
     */
    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class);
    }

    /**
     * @return BelongsTo<MusimTanam, $this>
     */
    public function musimTanam(): BelongsTo
    {
        return $this->belongsTo(MusimTanam::class);
    }

    /**
     * @return BelongsTo<Komoditas, $this>
     */
    public function komoditas(): BelongsTo
    {
        return $this->belongsTo(Komoditas::class);
    }
}