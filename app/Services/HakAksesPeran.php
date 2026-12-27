<?php

namespace App\Services;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Container\Attributes\Singleton;

/**
 * Menentukan tingkat akses suatu peran pada suatu fitur.
 *
 * #[Singleton] membuat Laravel memakai satu objek yang sama selama satu permintaan,
 * sehingga tabel hak_akses cukup dibaca sekali walaupun menu memeriksa banyak fitur.
 */
#[Singleton]
class HakAksesPeran
{
    /** @var array<string, array<string, string>>|null peran => [fitur => tingkat] */
    private ?array $tersimpan = null;

    /**
     * Tingkat akses: "tidak", "lihat", atau "kelola".
     */
    public function tingkat(?string $peran, string $fitur): string
    {
        $definisi = HakAkses::FITUR[$fitur] ?? null;

        if ($definisi === null || $peran === null) {
            return HakAkses::TIDAK;
        }

        if (isset($definisi['tetap'][$peran])) {
            return $definisi['tetap'][$peran];
        }

        if ($peran === User::PERAN_SUPER_ADMIN && in_array($fitur, HakAkses::PANTAU_SUPER_ADMIN, true)) {
            return HakAkses::LIHAT;
        }

        $aturan = $definisi['atur'][$peran] ?? null;

        if ($aturan === null) {
            return HakAkses::TIDAK;
        }

        $tingkat = $this->tersimpan()[$peran][$fitur] ?? $aturan['bawaan'];

        // Nilai di database yang tidak termasuk pilihan (misalnya karena daftar pilihan diubah) diabaikan.
        return in_array($tingkat, $aturan['pilihan'], true) ? $tingkat : $aturan['bawaan'];
    }

    /**
     * Apakah tingkat akses peran pada fitur ini paling sedikit $minimal.
     */
    public function boleh(?string $peran, string $fitur, string $minimal): bool
    {
        return HakAkses::URUTAN_TINGKAT[$this->tingkat($peran, $fitur)] >= HakAkses::URUTAN_TINGKAT[$minimal];
    }

    /**
     * Dipanggil setelah pengaturan disimpan agar pembacaan berikutnya mengambil data terbaru.
     */
    public function lupakan(): void
    {
        $this->tersimpan = null;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function tersimpan(): array
    {
        return $this->tersimpan ??= HakAkses::query()
            ->get()
            ->groupBy('peran')
            ->map(fn ($baris) => $baris->pluck('tingkat', 'fitur')->all())
            ->all();
    }
}