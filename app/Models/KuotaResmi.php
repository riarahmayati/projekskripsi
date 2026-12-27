<?php

namespace App\Models;

use App\Models\Scopes\MilikPoktanPengguna;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kuota_resmi')]
#[Fillable(['petani_id', 'musim_tanam_id', 'komoditas_id', 'jenis_pupuk_id', 'jumlah_kg', 'sumber_dokumen'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class KuotaResmi extends Model
{
    public const SISA_TERSEDIA = 'tersedia';

    public const SISA_HABIS = 'habis';

    public const SISA_HANGUS = 'hangus';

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
     * Ikut menjumlahkan transaksi terverifikasi dan menunggu dalam query yang sama,
     * supaya halaman berisi ratusan kuota tidak perlu satu query per baris.
     *
     * Pemakaian: KuotaResmi::query()->denganRekapPenebusan()->get()
     *
     * @param  Builder<KuotaResmi>  $query
     */
    #[Scope]
    protected function denganRekapPenebusan(Builder $query): void
    {
        $query->withSum(['transaksi as ditebus_kg' => fn ($transaksi) => $transaksi->where('status', 'terverifikasi')], 'jumlah_kg')
            ->withSum(['transaksi as menunggu_kg' => fn ($transaksi) => $transaksi->where('status', 'menunggu')], 'jumlah_kg');
    }

    /**
     * Label kuota, contoh: "MT 1 2026 · Padi · Urea".
     */
    public function label(): string
    {
        return "{$this->musimTanam->label()} · {$this->komoditas->nama} · {$this->jenisPupuk->nama}";
    }

    /**
     * Total penebusan yang sudah terverifikasi (kg).
     * Kalau jumlahnya sudah dibawa oleh denganRekapPenebusan(), pakai itu; kalau belum, hitung ke database.
     */
    public function totalDitebus(): int
    {
        if (array_key_exists('ditebus_kg', $this->attributes)) {
            return (int) $this->attributes['ditebus_kg'];
        }

        return (int) $this->transaksi()->where('status', 'terverifikasi')->sum('jumlah_kg');
    }

    /**
     * Total penebusan yang masih menunggu verifikasi (kg).
     */
    public function totalMenunggu(): int
    {
        if (array_key_exists('menunggu_kg', $this->attributes)) {
            return (int) $this->attributes['menunggu_kg'];
        }

        return (int) $this->transaksi()->where('status', 'menunggu')->sum('jumlah_kg');
    }

    /**
     * Sisa Kuota = Kuota Resmi − Total Penebusan Terverifikasi.
     */
    public function sisaKuota(): int
    {
        return $this->jumlah_kg - $this->totalDitebus();
    }

    /**
     * Jumlah paling besar yang masih boleh dicatat sebagai transaksi baru (R-07).
     * Transaksi yang masih menunggu verifikasi ikut diperhitungkan agar totalnya tidak melebihi kuota.
     */
    public function sisaUntukTransaksiBaru(?TransaksiPenebusan $kecuali = null): int
    {
        $terpakai = (int) $this->transaksi()
            ->when($kecuali, fn ($query) => $query->whereKeyNot($kecuali->id))
            ->sum('jumlah_kg');

        return $this->jumlah_kg - $terpakai;
    }

    /**
     * Batas akhir pengambilan sisa kuota pada tahun RDKK (R-08), default 30 November.
     */
    public function batasPengambilanSisa(): CarbonImmutable
    {
        return self::batasPengambilanSisaTahun($this->musimTanam->tahun);
    }

    /**
     * Batas akhir pengambilan sisa untuk tahun tertentu, tanpa perlu data kuota.
     * Dipakai juga oleh halaman pemantauan dan dashboard.
     */
    public static function batasPengambilanSisaTahun(int $tahun): CarbonImmutable
    {
        [$bulan, $hari] = array_map('intval', explode('-', (string) config('poktan.batas_pengambilan_sisa')));

        return CarbonImmutable::create($tahun, $bulan, $hari)->endOfDay();
    }

    /**
     * Status sisa kuota: habis (sudah ditebus semua), hangus (lewat batas), atau tersedia.
     */
    public function statusSisa(): string
    {
        return match (true) {
            $this->sisaKuota() <= 0 => self::SISA_HABIS,
            now()->greaterThan($this->batasPengambilanSisa()) => self::SISA_HANGUS,
            default => self::SISA_TERSEDIA,
        };
    }
}