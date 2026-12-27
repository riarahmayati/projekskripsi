<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master umum kios (titik serah), dikelola Super Admin. Satu kios dapat melayani banyak poktan.
 */
#[Table('kios')]
#[Fillable(['kode', 'nama', 'jenis', 'nama_pemilik', 'no_hp', 'alamat'])]
class Kios extends Model
{

    /** Jenis Titik Serah menurut Juknis Pupuk Bersubsidi 2026. */
    public const JENIS = [
        'pengecer' => 'Pengecer',
        'gapoktan' => 'Gapoktan',
        'pokdakan' => 'Pokdakan',
        'koperasi' => 'Koperasi',
    ];

    /**
     * @return HasMany<TransaksiPenebusan, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiPenebusan::class);
    }

    /**
     * Dokumen RDKK yang mencantumkan kios ini.
     *
     * @return HasMany<Rdkk, $this>
     */
    public function rdkk(): HasMany
    {
        return $this->hasMany(Rdkk::class);
    }

    /**
     * Label untuk pilihan dan laporan, contoh: "RT0000052205 - Rejeki Tani".
     */
    public function label(): string
    {
        return $this->kode ? "{$this->kode} - {$this->nama}" : $this->nama;
    }

    /**
     * Kios yang sudah dipakai transaksi atau tercantum di RDKK tidak boleh dihapus.
     */
    public function sedangDipakai(): bool
    {
        return $this->transaksi()->exists() || $this->rdkk()->exists();
    }
}