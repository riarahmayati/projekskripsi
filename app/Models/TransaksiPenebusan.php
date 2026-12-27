<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('transaksi_penebusan')]
#[Fillable(['kuota_resmi_id', 'tanggal', 'jumlah_kg', 'sumber_informasi', 'media', 'status', 'keterangan'])]
class TransaksiPenebusan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_kg' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<KuotaResmi, $this>
     */
    public function kuotaResmi(): BelongsTo
    {
        return $this->belongsTo(KuotaResmi::class);
    }
}