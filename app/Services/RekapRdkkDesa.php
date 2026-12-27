<?php

namespace App\Services;

use App\Models\Gapoktan;
use App\Models\Poktan;
use Illuminate\Support\Collection;

/**
 * Rekapitulasi RDKK Tingkat Desa/Gapoktan (Lampiran 2 Pedoman Penyusunan RDKK):
 * satu tabel per subsektor, satu baris per kelompok tani, kolom pupuk per MT I–III.
 *
 * Angkanya diambil dari tabel RDKK setiap poktan (DokumenAjuan::tabelRdkk), sehingga
 * rekap desa selalu sama dengan jumlah RDKK poktan-poktannya.
 */
class RekapRdkkDesa
{
    public function __construct(private DokumenAjuan $dokumenAjuan) {}

    /**
     * @return Collection<string, array{baris: Collection<int, array<string, mixed>>, total: array<string, mixed>}>
     */
    public function susun(Gapoktan $gapoktan, int $tahun, string $sumber): Collection
    {
        $rekap = [];

        foreach ($gapoktan->poktan()->orderBy('nama')->get() as $poktan) {
            foreach ($this->dokumenAjuan->tabelRdkk($tahun, $sumber, $poktan) as $kelompok) {
                $subsektor = DokumenAjuan::subsektor($kelompok['komoditas']->nama);

                $rekap[$subsektor][$poktan->id] ??= $this->barisKosong($poktan);
                $rekap[$subsektor][$poktan->id]['rencana_m2'] += $kelompok['total']['rencana_m2'];

                foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk) {
                    foreach (DokumenAjuan::PERIODE as $periode) {
                        $rekap[$subsektor][$poktan->id]['pupuk'][$namaPupuk][$periode] += $kelompok['total']['pupuk'][$namaPupuk][$periode];
                    }
                }
            }
        }

        return collect($rekap)->map(function (array $barisPoktan) {
            $daftarBaris = collect($barisPoktan)->values();

            return [
                'baris' => $daftarBaris,
                'total' => [
                    'rencana_m2' => $daftarBaris->sum('rencana_m2'),
                    'pupuk' => collect(DokumenAjuan::PUPUK_DICETAK)
                        ->mapWithKeys(fn (string $namaPupuk) => [$namaPupuk => collect(DokumenAjuan::PERIODE)
                            ->mapWithKeys(fn (int $periode) => [$periode => $daftarBaris->sum(fn (array $baris) => $baris['pupuk'][$namaPupuk][$periode])])
                            ->all()])
                        ->all(),
                ],
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function barisKosong(Poktan $poktan): array
    {
        return [
            'poktan' => $poktan,
            'rencana_m2' => 0,
            'pupuk' => collect(DokumenAjuan::PUPUK_DICETAK)
                ->mapWithKeys(fn (string $nama) => [$nama => array_fill_keys(DokumenAjuan::PERIODE, 0)])
                ->all(),
        ];
    }
}