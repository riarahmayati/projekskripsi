<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kuota_resmi')]
#[Fillable(['petani_id', 'musim_tanam_id', 'komoditas_id', 'jenis_pupuk_id', 'jumlah_kg', 'sumber_dokumen'])]
class KuotaResmi extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_kg' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Petani, $this>
     */
    public function petani(): BelongsTo
    {
        return $this->belongsTo(Petani::class);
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

    /**
     * @return BelongsTo<JenisPupuk, $this>
     */
    public function jenisPupuk(): BelongsTo
    {
        return $this->belongsTo(JenisPupuk::class);
    }

    /**
     * @return HasMany<TransaksiPenebusan, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiPenebusan::class);
    }

    /**
     * Total penebusan yang sudah terverifikasi (kg).
     */
    public function totalDitebus(): int
    {
        return (int) $this->transaksi()->where('status', 'terverifikasi')->sum('jumlah_kg');
    }

    /**
     * Sisa Kuota = Kuota Resmi − Total Penebusan Terverifikasi.
     */
    public function sisaKuota(): int
    {
        return $this->jumlah_kg - $this->totalDitebus();
    }
}