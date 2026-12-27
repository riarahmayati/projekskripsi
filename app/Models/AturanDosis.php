<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Basis pengetahuan Rule-Based System: dosis per kecamatan, komoditas, jenis pupuk, dan tahun.
 * Master umum yang dikelola Super Admin; setiap poktan memakai aturan kecamatannya.
 */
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

    /**
     * Kode aturan untuk tampilan dan dokumentasi, contoh: "AD-001".
     */
    public function kode(): string
    {
        return 'AD-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Aturan dalam bentuk IF–THEN, contoh:
     * "IF kecamatan = Kesamben AND komoditas = Padi AND pupuk = Urea AND tahun = 2026 THEN dosis = 275 kg/ha".
     */
    public function teksAturan(): string
    {
        return "IF kecamatan = {$this->kecamatan}"
            ." AND komoditas = {$this->komoditas->nama}"
            ." AND pupuk = {$this->jenisPupuk->nama}"
            ." AND tahun = {$this->tahun}"
            ." THEN dosis = {$this->dosis_kg_per_ha} kg/ha";
    }
}