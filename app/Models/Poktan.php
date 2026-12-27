<?php

namespace App\Models;

use Database\Factories\PoktanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('poktan')]
#[Fillable(['gapoktan_id', 'nama', 'dusun_id', 'dusun', 'desa', 'kecamatan', 'kabupaten', 'nama_ketua', 'nama_ppl'])]
class Poktan extends Model
{
    /** @use HasFactory<PoktanFactory> */
    use HasFactory;

    /**
     * Gapoktan yang membawahi poktan ini.
     *
     * @return BelongsTo<Gapoktan, $this>
     */
    public function gapoktan(): BelongsTo
    {
        return $this->belongsTo(Gapoktan::class);
    }

    /**
     * Dusun wilayah hamparan poktan (dari master alamat). Keanggotaan poktan mengikuti
     * letak lahan, jadi alamat KTP petani boleh berada di dusun lain.
     *
     * @return BelongsTo<Dusun, $this>
     */
    public function wilayahDusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class, 'dusun_id');
    }

    /**
     * Akun pengguna (Ketua Poktan) milik poktan ini.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Anggota poktan.
     *
     * @return HasMany<Petani, $this>
     */
    public function petani(): HasMany
    {
        return $this->hasMany(Petani::class);
    }


    /**
     * @return HasMany<MusimTanam, $this>
     */
    public function musimTanam(): HasMany
    {
        return $this->hasMany(MusimTanam::class);
    }

    /**
     * Aturan dosis yang berlaku untuk poktan ini, yaitu aturan dosis kecamatannya.
     * Aturan dosis adalah master umum per kecamatan yang dikelola Super Admin.
     *
     * @return HasMany<AturanDosis, $this>
     */
    public function aturanDosis(): HasMany
    {
        return $this->hasMany(AturanDosis::class, 'kecamatan', 'kecamatan');
    }

        /**
     * Dokumen RDKK tahunan poktan ini.
     *
     * @return HasMany<Rdkk, $this>
     */
    public function rdkk(): HasMany
    {
        return $this->hasMany(Rdkk::class);
    }

    /**
     * Menyiapkan data awal agar poktan baru bisa langsung bekerja: tiga musim tanam pada
     * tahun yang diberikan. Komoditas dan jenis pupuk adalah master umum; di sini hanya
     * dipastikan daftar awalnya sudah ada. Aturan dosis diisi Super Admin per kecamatan.
     */
    public function buatDataAwal(int $tahun): void
    {
        Komoditas::pastikanDaftarAwal();
        JenisPupuk::pastikanDaftarAwal();

        foreach ([1, 2, 3] as $periode) {
            $this->musimTanam()->firstOrCreate(['tahun' => $tahun, 'periode' => $periode]);
        }
    }
}