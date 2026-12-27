<?php

namespace App\Models;

use App\Models\Concerns\MilikPoktan;
use App\Models\Scopes\MilikPoktanPengguna;
use Database\Factories\PetaniFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Table('petani')]
#[Fillable(['nik', 'no_kk', 'nama', 'tempat_lahir', 'tanggal_lahir', 'nama_ibu_kandung', 'dusun_id', 'rt', 'rw', 'alamat', 'no_hp', 'aktif'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class Petani extends Model
{
    public const STATUS_PEMILIK_PENGGARAP = 'pemilik_penggarap';

    public const STATUS_PENGGARAP = 'penggarap';
    /** @use HasFactory<PetaniFactory> */
    use HasFactory, MilikPoktan;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tanggal_lahir' => 'date',
        ];
    }

        /**
     * Dusun tempat tinggal petani (dari master alamat).
     *
     * @return BelongsTo<Dusun, $this>
     */
    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class);
    }

    /**
     * Alamat lengkap dengan susunan seperti KTP, contoh:
     * "Dsn. Cangkringmalang RT 001/RW 002, Ds. Carangrejo, Kec. Kesamben, Kab. Jombang".
     * Keterangan tambahan (jalan, nomor rumah) ditaruh paling depan jika diisi.
     */
    public function alamatLengkap(): ?string
    {
        if ($this->dusun === null) {
            return $this->alamat;
        }

        $rtRw = $this->rt && $this->rw ? " RT {$this->rt}/RW {$this->rw}" : '';

        return collect([
            $this->alamat,
            "Dsn. {$this->dusun->nama}{$rtRw}",
            $this->dusun->desa->label(),
        ])->filter()->implode(', ');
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

        /**
     * Total luas semua bidang lahan yang diusahakan petani (m²), untuk isian blangko.
     */
    public function luasDiusahakanM2(): int
    {
        return (int) $this->lahan()->sum('luas_m2');
    }

    /**
     * Total luas bidang lahan berstatus milik sendiri (m²), untuk isian blangko.
     */
    public function luasDimilikiM2(): int
    {
        return (int) $this->lahan()->where('status_kepemilikan', 'pemilik')->sum('luas_m2');
    }

    /**
     * Pilihan "Status Kepemilikan Lahan" pada blangko, diturunkan dari data bidang lahan:
     * punya minimal satu bidang berstatus pemilik → pemilik dan penggarap;
     * hanya bidang garapan → penggarap; belum ada lahan → null.
     */
    public function statusKepemilikanBlangko(): ?string
    {
        $statusLahan = $this->lahan()->pluck('status_kepemilikan');

        return match (true) {
            $statusLahan->isEmpty() => null,
            $statusLahan->contains('pemilik') => self::STATUS_PEMILIK_PENGGARAP,
            default => self::STATUS_PENGGARAP,
        };
    }

    /**
     * Total luas tanam asli petani pada satu musim tanam (m²), dari semua bidang lahannya.
     */
    public function luasTanamM2(MusimTanam $musimTanam): int
    {
        return (int) $this->penggunaanLahan()
            ->where('penggunaan_lahan.musim_tanam_id', $musimTanam->id)
            ->sum('luas_tanam_m2');
    }

    /**
     * Aturan batas luas (capping): luas untuk perhitungan pupuk paling besar 2 ha (20.000 m²)
     * per petani per musim tanam. Luas asli tetap disimpan apa adanya.
     *
     * IF total luas tanam > batas THEN luas perhitungan = batas, ELSE luas perhitungan = total luas tanam.
     */
    public static function batasiLuasPerhitungan(int $luasTanamM2): int
    {
        return min($luasTanamM2, (int) config('poktan.batas_luas_m2'));
    }
}