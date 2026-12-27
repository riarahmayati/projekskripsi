<?php

namespace App\Models;

use App\Services\HakAksesPeran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password', 'peran', 'gapoktan_id', 'poktan_id', 'aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PERAN_SUPER_ADMIN = 'super_admin';

    public const PERAN_GAPOKTAN = 'gapoktan';

    public const PERAN_POKTAN = 'poktan';

    /** Nama peran untuk ditampilkan. */
    public const LABEL_PERAN = [
        self::PERAN_SUPER_ADMIN => 'Super Admin',
        self::PERAN_GAPOKTAN => 'Gapoktan',
        self::PERAN_POKTAN => 'Ketua Poktan',
    ];

    /**
     * Poktan yang dikelola pengguna ini (hanya untuk peran poktan).
     *
     * @return BelongsTo<Poktan, $this>
     */
    public function poktan(): BelongsTo
    {
        return $this->belongsTo(Poktan::class);
    }

    /**
     * Gapoktan yang dikelola pengguna ini (hanya untuk peran gapoktan).
     *
     * @return BelongsTo<Gapoktan, $this>
     */
    public function gapoktan(): BelongsTo
    {
        return $this->belongsTo(Gapoktan::class);
    }

    public function adalahSuperAdmin(): bool
    {
        return $this->peran === self::PERAN_SUPER_ADMIN;
    }

    public function adalahGapoktan(): bool
    {
        return $this->peran === self::PERAN_GAPOKTAN;
    }

    public function adalahPoktan(): bool
    {
        return $this->peran === self::PERAN_POKTAN;
    }

        /**
     * Tingkat akses pengguna pada suatu fitur: "tidak", "lihat", atau "kelola".
     * Ditentukan oleh perannya, sesuai pengaturan Super Admin di menu Hak Akses Peran.
     */
    public function tingkatAkses(string $fitur): string
    {
        return app(HakAksesPeran::class)->tingkat($this->peran, $fitur);
    }

    public function bolehLihat(string $fitur): bool
    {
        return app(HakAksesPeran::class)->boleh($this->peran, $fitur, HakAkses::LIHAT);
    }

    public function bolehKelola(string $fitur): bool
    {
        return app(HakAksesPeran::class)->boleh($this->peran, $fitur, HakAkses::KELOLA);
    }
    
    public function labelPeran(): string
    {
        return self::LABEL_PERAN[$this->peran] ?? $this->peran;
    }

    /**
     * Nama unit kerja yang tampil di menu samping:
     * nama poktan, nama gapoktan, atau "Super Admin".
     */
    public function namaUnitKerja(): string
    {
        return match ($this->peran) {
            self::PERAN_POKTAN => $this->poktan?->nama ?? 'Poktan',
            self::PERAN_GAPOKTAN => 'Gapoktan '.($this->gapoktan?->nama ?? ''),
            default => 'Super Admin',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }
}