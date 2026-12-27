<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('aturan_dosis')]
#[Fillable(['kecamatan', 'komoditas_id', 'jenis_pupuk_id', 'tahun', 'dosis_kg_per_ha', 'sumber'])]
class AturanDosis extends Model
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
            'dosis_kg_per_ha' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Komoditas, $this>
     */
    public function komoditas(): BelongsTo
    {
        return $this->belongsTo(Komoditas::class);
    }

    /**
     * @return BelongsTo<JenisPupuk, $this>
     */
    public function jenisPupuk(): BelongsTo
    {
        return $this->belongsTo(JenisPupuk::class);
    }
}