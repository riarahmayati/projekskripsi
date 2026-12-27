<?php

namespace App\Models;

use App\Models\Concerns\MilikPoktan;
use App\Models\Scopes\MilikPoktanPengguna;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('musim_tanam')]
#[Fillable(['tahun', 'periode', 'tanggal_mulai', 'tanggal_selesai'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class MusimTanam extends Model
{
    use MilikPoktan;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'periode' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * Label musim tanam, contoh: "MT 1 2026".
     */
    public function label(): string
    {
        return "MT {$this->periode} {$this->tahun}";
    }

    /**
     * @return HasMany<PenggunaanLahan, $this>
     */
    public function penggunaanLahan(): HasMany
    {
        return $this->hasMany(PenggunaanLahan::class);
    }

    /**
     * @return HasMany<RealisasiTanam, $this>
     */
    public function realisasiTanam(): HasMany
    {
        return $this->hasMany(RealisasiTanam::class);
    }

    /**
     * @return HasMany<KuotaResmi, $this>
     */
    public function kuotaResmi(): HasMany
    {
        return $this->hasMany(KuotaResmi::class);
    }

    /**
     * Musim tanam yang sudah dipakai data lain tidak boleh dihapus.
     */
    public function sedangDipakai(): bool
    {
        return $this->penggunaanLahan()->exists()
            || $this->realisasiTanam()->exists()
            || $this->kuotaResmi()->exists();
    }
}