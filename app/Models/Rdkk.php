<?php

namespace App\Models;

use App\Models\Concerns\MilikPoktan;
use App\Models\Scopes\MilikPoktanPengguna;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('rdkk')]
#[Fillable(['tahun', 'kios_id', 'status', 'tanggal_diserahkan', 'tanggal_ditetapkan', 'keterangan'])]
#[ScopedBy([MilikPoktanPengguna::class])]
class Rdkk extends Model
{
    use MilikPoktan;

    /**
     * Status alur RDKK di lokasi penelitian:
     * ketua poktan menyusun → menyerahkan ke PPL → PPL menginput ke e-RDKK dan alokasi ditetapkan.
     */
    public const STATUS = [
        'disusun' => 'Disusun poktan',
        'diserahkan' => 'Diserahkan ke PPL',
        'ditetapkan' => 'Ditetapkan (tercatat di e-RDKK)',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_diserahkan' => 'date',
            'tanggal_ditetapkan' => 'date',
        ];
    }

    /**
     * Kios (titik serah) yang tercantum pada cetakan e-RDKK.
     *
     * @return BelongsTo<Kios, $this>
     */
    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * RDKK suatu tahun milik poktan pengguna yang sedang login (null jika belum dicatat).
     */
    public static function untukTahun(int $tahun): ?self
    {
        return self::query()->with('kios')->where('tahun', $tahun)->first();
    }
}