<?php

namespace App\Models;

use App\Models\Scopes\MilikPoktanPengguna;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('transaksi_penebusan')]
#[Fillable(['kuota_resmi_id', 'kios_id', 'tanggal', 'jumlah_kg', 'sumber_informasi', 'media', 'status', 'keterangan'])]
#[ScopedBy([MilikPoktanPengguna::class])]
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

    /**
     * Kios (titik serah) tempat pupuk ditebus.
     *
     * @return BelongsTo<Kios, $this>
     */
    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }
}