<?php

namespace App\Models;

use App\Models\Scopes\MilikPoktanPengguna;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('penggunaan_lahan')]
#[Fillable(['lahan_id', 'musim_tanam_id', 'komoditas_id', 'luas_tanam_m2'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class PenggunaanLahan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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