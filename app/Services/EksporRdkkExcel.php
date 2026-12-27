<?php

namespace App\Services;

use App\Models\Lahan;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Rekap RDKK poktan dalam bentuk Excel, mengikuti susunan kolom file rekap RDKK poktan
 * ("FOM REKAP RDKK"): kolom A–Z, satu petani beberapa baris (satu baris per SPPT).
 *
 * Angka pupuk diambil dari DokumenAjuan::tabelRdkk (estimasi sistem atau kuota resmi),
 * jadi selalu sama dengan Tabel RDKK yang dicetak. Kolom jumlah ditulis sebagai rumus Excel
 * agar tetap terhitung ulang kalau angkanya diubah di Excel.
 */
class EksporRdkkExcel
{
    /** Kolom pupuk: nama jenis pupuk di sistem => judul kolom di Excel, masing-masing 4 kolom (MT I–III + Jml). */
    public const KOLOM_PUPUK = ['Urea' => 'UREA', 'NPK' => 'NPK', 'NPK Formula' => 'NPK FK'];

    private const BARIS_DATA_PERTAMA = 10;

    public function __construct(private DokumenAjuan $dokumenAjuan) {}

    public function buat(Poktan $poktan, int $tahun, string $sumber): Spreadsheet
    {
        $daftarBaris = $this->barisPerPetani($tahun, $sumber);

        $spreadsheet = new Spreadsheet;
        $lembar = $spreadsheet->getActiveSheet();
        $lembar->setTitle('RDKK');

        $this->tulisJudul($lembar, $poktan, $tahun, $daftarBaris);
        $this->tulisKepalaTabel($lembar);

        $baris = self::BARIS_DATA_PERTAMA;
        foreach ($daftarBaris->values() as $nomor => $data) {
            $baris = $this->tulisPetani($lembar, $baris, $nomor + 1, $data);
        }

        $this->tulisJumlah($lembar, $baris);
        $this->aturTampilan($lembar, $baris);

        $lembar->setCellValue('A'.($baris + 2), $sumber === DokumenAjuan::SUMBER_KUOTA
            ? 'Angka pupuk: kuota resmi dari PDF RDKK.'
            : 'Angka pupuk: hasil estimasi sistem (Rule-Based System) untuk ajuan RDKK.');

        return $spreadsheet;
    }

    /**
     * Gabungan semua komoditas per petani: pupuk per MT, komoditas per MT, dan bidang lahannya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function barisPerPetani(int $tahun, string $sumber): Collection
    {
        $tabel = $this->dokumenAjuan->tabelRdkk($tahun, $sumber, null, array_keys(self::KOLOM_PUPUK));

        // Komoditas per MT per petani, dari rencana tanam.
        $komoditasPerPetani = PenggunaanLahan::query()
            ->with(['lahan:id,petani_id', 'komoditas', 'musimTanam'])
            ->whereHas('musimTanam', fn ($query) => $query->where('tahun', $tahun))
            ->get()
            ->groupBy('lahan.petani_id');

        $hasil = [];

        foreach ($tabel as $kelompok) {
            foreach ($kelompok['baris'] as $baris) {
                $id = $baris['petani']->id;
                $hasil[$id] ??= ['petani' => $baris['petani'], 'pupuk' => []];

                foreach ($baris['pupuk'] as $namaPupuk => $perMusim) {
                    foreach ($perMusim as $periode => $kg) {
                        $hasil[$id]['pupuk'][$namaPupuk][$periode] = ($hasil[$id]['pupuk'][$namaPupuk][$periode] ?? 0) + $kg;
                    }
                }
            }
        }

        return collect($hasil)
            ->map(function (array $data) use ($komoditasPerPetani) {
                $data['petani']->loadMissing(['lahan' => fn ($query) => $query->orderBy('id'), 'dusun']);
                $data['komoditas'] = $this->teksKomoditas($komoditasPerPetani->get($data['petani']->id, collect()));

                return $data;
            })
            ->sortBy(fn (array $data) => $data['petani']->nama)
            ->values();
    }

    /**
     * Contoh: "PADI / PADI / JAGUNG" untuk MT I, MT II, MT III.
     *
     * @param  Collection<int, PenggunaanLahan>  $daftarPenggunaan
     */
    private function teksKomoditas(Collection $daftarPenggunaan): string
    {
        return collect(DokumenAjuan::PERIODE)
            ->map(fn (int $periode) => $daftarPenggunaan
                ->filter(fn (PenggunaanLahan $penggunaan) => (int) $penggunaan->musimTanam->periode === $periode)
                ->map(fn (PenggunaanLahan $penggunaan) => mb_strtoupper($penggunaan->komoditas->nama))
                ->unique()
                ->implode('+') ?: '-')
            ->implode(' / ');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $daftarBaris
     */
    private function tulisJudul(Worksheet $lembar, Poktan $poktan, int $tahun, Collection $daftarBaris): void
    {
        $lembar->setCellValue('A1', 'RENCANA DEFINITIF KEBUTUHAN KELOMPOK ( RDKK )');
        $lembar->setCellValue('A2', "PUPUK BERSUBSIDI TAHUN {$tahun}");
        $lembar->mergeCells('A1:Z1');
        $lembar->mergeCells('A2:Z2');
        $lembar->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $lembar->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $subsektor = $daftarBaris->isEmpty() ? '-' : 'Tanaman Pangan';
        $keterangan = [
            3 => ['Kelompok Tani', mb_strtoupper($poktan->nama)],
            4 => ['Gapoktan', mb_strtoupper($poktan->gapoktan?->nama ?? '-')],
            5 => ['Desa/Kecamatan', mb_strtoupper("{$poktan->desa} / {$poktan->kecamatan}")],
            6 => ['Sub Sektor', $subsektor],
        ];

        foreach ($keterangan as $baris => [$label, $isi]) {
            $lembar->setCellValue("A{$baris}", $label);
            $lembar->setCellValue("C{$baris}", ": {$isi}");
            $lembar->mergeCells("A{$baris}:B{$baris}");
        }
    }

    /**
     * Kepala tabel tiga baris (7–9), sama seperti file rekap RDKK poktan.
     */
    private function tulisKepalaTabel(Worksheet $lembar): void
    {
        $kolomTigaBaris = [
            'A' => 'NO', 'B' => 'NAMA', 'C' => 'NIK', 'D' => 'NO KK', 'E' => 'TEMPAT TGL LAHIR', 'F' => 'ALAMAT',
            'G' => 'NOMOR SPPT/ SERTIFIKAT', 'H' => 'LUAS M² SPPT/ SERTIFIKAT', 'I' => 'LUAS (M²) KESELURUHAN SPPT/ SERTIFIKAT',
            'J' => 'PEMILIK / PENGGARAP', 'K' => 'KOORDINAT', 'L' => 'NO TLP / HP', 'M' => 'KOMODITAS (MT I / II / III)',
            'N' => 'LUAS TANAM 3 MUSIM (Ha)',
        ];

        foreach ($kolomTigaBaris as $kolom => $judul) {
            $lembar->setCellValue("{$kolom}7", $judul);
            $lembar->mergeCells("{$kolom}7:{$kolom}9");
        }

        $lembar->setCellValue('O7', 'Kebutuhan Pupuk Bersubsidi (Kg)');
        $lembar->mergeCells('O7:Z7');

        $kolom = Coordinate::columnIndexFromString('O');
        foreach (self::KOLOM_PUPUK as $judulPupuk) {
            $awal = Coordinate::stringFromColumnIndex($kolom);
            $akhir = Coordinate::stringFromColumnIndex($kolom + 3);
            $lembar->setCellValue("{$awal}8", $judulPupuk);
            $lembar->mergeCells("{$awal}8:{$akhir}8");

            foreach (['MT I', 'MT II', 'MT III', 'Jml'] as $i => $judulKolom) {
                $lembar->setCellValue(Coordinate::stringFromColumnIndex($kolom + $i).'9', $judulKolom);
            }

            $kolom += 4;
        }

        $kepala = $lembar->getStyle('A7:Z9');
        $kepala->getFont()->setBold(true);
        $kepala->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E7E5E4');
    }

    /**
     * Satu petani = satu baris per bidang lahan (paling sedikit satu baris).
     * Mengembalikan nomor baris berikutnya.
     *
     * @param  array<string, mixed>  $data
     */
    private function tulisPetani(Worksheet $lembar, int $baris, int $nomor, array $data): int
    {
        /** @var Petani $petani */
        $petani = $data['petani'];
        $daftarLahan = $petani->lahan;
        $awal = $baris;
        $akhir = $baris + max(1, $daftarLahan->count()) - 1;

        $lembar->setCellValue("A{$awal}", $nomor);
        $lembar->setCellValue("B{$awal}", $petani->nama);
        // NIK dan KK ditulis sebagai teks agar 16 angkanya tidak diubah Excel menjadi 3,517E+15.
        $lembar->setCellValueExplicit("C{$awal}", $petani->nik, DataType::TYPE_STRING);
        $lembar->setCellValueExplicit("D{$awal}", (string) $petani->no_kk, DataType::TYPE_STRING);
        $lembar->setCellValue("E{$awal}", collect([mb_strtoupper((string) $petani->tempat_lahir), $petani->tanggal_lahir?->format('d-m-Y')])->filter()->implode(', '));
        $lembar->setCellValue("F{$awal}", $petani->dusun
            ? mb_strtoupper("DSN. {$petani->dusun->nama}").($petani->rt ? " {$petani->rt}/{$petani->rw}" : '')
            : (string) $petani->alamat);
        $lembar->setCellValueExplicit("L{$awal}", (string) $petani->no_hp, DataType::TYPE_STRING);
        $lembar->setCellValue("M{$awal}", $data['komoditas']);

        foreach ($daftarLahan->values() as $i => $lahan) {
            /** @var Lahan $lahan */
            $lembar->setCellValueExplicit('G'.($awal + $i), (string) $lahan->nomor_sppt, DataType::TYPE_STRING);
            $lembar->setCellValue('H'.($awal + $i), $lahan->luas_m2);
            $lembar->setCellValue('J'.($awal + $i), mb_strtoupper($lahan->status_kepemilikan));
            $lembar->setCellValue('K'.($awal + $i), $lahan->koordinat);
        }

        // Rumus seperti file asli: luas keseluruhan = jumlah luas SPPT, luas tanam (ha) = luas keseluruhan / 10.000.
        $lembar->setCellValue("I{$awal}", "=SUM(H{$awal}:H{$akhir})");
        $lembar->setCellValue("N{$awal}", "=I{$awal}/10000");

        $kolom = Coordinate::columnIndexFromString('O');
        foreach (array_keys(self::KOLOM_PUPUK) as $namaPupuk) {
            foreach (DokumenAjuan::PERIODE as $i => $periode) {
                $lembar->setCellValue(Coordinate::stringFromColumnIndex($kolom + $i).$awal, $data['pupuk'][$namaPupuk][$periode] ?? 0);
            }

            $mt1 = Coordinate::stringFromColumnIndex($kolom);
            $mt3 = Coordinate::stringFromColumnIndex($kolom + 2);
            $lembar->setCellValue(Coordinate::stringFromColumnIndex($kolom + 3).$awal, "=SUM({$mt1}{$awal}:{$mt3}{$awal})");
            $kolom += 4;
        }

        // Kolom yang berlaku untuk seluruh petani digabung setinggi jumlah bidangnya.
        if ($akhir > $awal) {
            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'I', 'L', 'M', 'N', ...$this->kolomPupuk()] as $kolomGabung) {
                $lembar->mergeCells("{$kolomGabung}{$awal}:{$kolomGabung}{$akhir}");
            }
        }

        return $akhir + 1;
    }

    private function tulisJumlah(Worksheet $lembar, int $baris): void
    {
        $terakhir = $baris - 1;
        $lembar->setCellValue("A{$baris}", 'JUMLAH');
        $lembar->mergeCells("A{$baris}:G{$baris}");

        foreach (['H', 'I', 'N', ...$this->kolomPupuk()] as $kolom) {
            $lembar->setCellValue("{$kolom}{$baris}", $terakhir >= self::BARIS_DATA_PERTAMA ? "=SUM({$kolom}".self::BARIS_DATA_PERTAMA.":{$kolom}{$terakhir})" : 0);
        }

        $lembar->getStyle("A{$baris}:Z{$baris}")->getFont()->setBold(true);
        $lembar->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function aturTampilan(Worksheet $lembar, int $barisJumlah): void
    {
        $lebar = ['A' => 4, 'B' => 22, 'C' => 19, 'D' => 19, 'E' => 21, 'F' => 26, 'G' => 16, 'H' => 10, 'I' => 13,
            'J' => 13, 'K' => 22, 'L' => 15, 'M' => 22, 'N' => 10];
        foreach ($lebar as $kolom => $ukuran) {
            $lembar->getColumnDimension($kolom)->setWidth($ukuran);
        }
        foreach ($this->kolomPupuk() as $kolom) {
            $lembar->getColumnDimension($kolom)->setWidth(7);
        }

        $tabel = $lembar->getStyle("A7:Z{$barisJumlah}");
        $tabel->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $tabel->getFont()->setSize(9);
        $lembar->getStyle('A'.self::BARIS_DATA_PERTAMA.":Z{$barisJumlah}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        $lembar->getStyle('H'.self::BARIS_DATA_PERTAMA.":I{$barisJumlah}")->getNumberFormat()->setFormatCode('#,##0');
        $lembar->getStyle('N'.self::BARIS_DATA_PERTAMA.":N{$barisJumlah}")->getNumberFormat()->setFormatCode('0.000');

        // Siap cetak: A4 mendatar, lebar menyesuaikan satu halaman, kepala tabel diulang tiap halaman.
        $halaman = $lembar->getPageSetup();
        $halaman->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4);
        $halaman->setFitToWidth(1)->setFitToHeight(0);
        $halaman->setRowsToRepeatAtTopByStartAndEnd(7, 9);
        $lembar->freezePane('C'.self::BARIS_DATA_PERTAMA);
    }

    /**
     * Huruf kolom pupuk O sampai Z.
     *
     * @return list<string>
     */
    private function kolomPupuk(): array
    {
        return array_map(
            fn (int $i) => Coordinate::stringFromColumnIndex($i),
            range(Coordinate::columnIndexFromString('O'), Coordinate::columnIndexFromString('Z')),
        );
    }
}