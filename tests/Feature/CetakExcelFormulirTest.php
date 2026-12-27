<?php

use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use App\Services\DokumenAjuan;
use App\Services\EksporRdkkExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-10 10:00:00');

    // Data real Poktan Dusun Cangkringmalang (53 petani, RDKK 2026).
    $this->seed();
    $this->ketua = User::where('username', 'ketua')->firstOrFail();
    $this->actingAs($this->ketua);
});

function lembarRdkk(string $sumber): Worksheet
{
    $poktan = Poktan::where('nama', 'Poktan Dusun Cangkringmalang')->firstOrFail();

    return app(EksporRdkkExcel::class)->buat($poktan, 2026, $sumber)->getActiveSheet();
}

/**
 * Baris JUMLAH di bagian bawah tabel.
 */
function barisJumlah(Worksheet $lembar): int
{
    foreach ($lembar->getRowIterator(10) as $baris) {
        if ($lembar->getCell('A'.$baris->getRowIndex())->getValue() === 'JUMLAH') {
            return $baris->getRowIndex();
        }
    }

    throw new RuntimeException('Baris JUMLAH tidak ditemukan.');
}

test('excel rdkk kuota resmi berjumlah sama dengan baris total pdf rdkk 2026', function () {
    $lembar = lembarRdkk(DokumenAjuan::SUMBER_KUOTA);
    $jumlah = barisJumlah($lembar);

    // Urea = 16.732 (padi) + 7.615 (jagung); NPK = 15.230 (padi) + 9.147 (jagung).
    expect($lembar->getCell("R{$jumlah}")->getCalculatedValue())->toEqual(24347)
        ->and($lembar->getCell("V{$jumlah}")->getCalculatedValue())->toEqual(24377)
        ->and($lembar->getCell("Z{$jumlah}")->getCalculatedValue())->toEqual(0);
});

test('susunan kolom excel sama dengan file rekap rdkk poktan', function () {
    $lembar = lembarRdkk(DokumenAjuan::SUMBER_ESTIMASI);

    expect($lembar->getCell('A1')->getValue())->toBe('RENCANA DEFINITIF KEBUTUHAN KELOMPOK ( RDKK )')
        ->and($lembar->getCell('A2')->getValue())->toBe('PUPUK BERSUBSIDI TAHUN 2026')
        ->and($lembar->getCell('C3')->getValue())->toBe(': POKTAN DUSUN CANGKRINGMALANG')
        ->and($lembar->getCell('C4')->getValue())->toBe(': CARANGREJO')
        ->and([$lembar->getCell('B7')->getValue(), $lembar->getCell('G7')->getValue(), $lembar->getCell('O8')->getValue(), $lembar->getCell('S8')->getValue(), $lembar->getCell('W8')->getValue()])
        ->toBe(['NAMA', 'NOMOR SPPT/ SERTIFIKAT', 'UREA', 'NPK', 'NPK FK'])
        ->and($lembar->getCell('R9')->getValue())->toBe('Jml');
});

test('satu petani menempati satu baris per sppt dengan nik sebagai teks', function () {
    $lembar = lembarRdkk(DokumenAjuan::SUMBER_KUOTA);
    $petani = Petani::where('nama', 'AGUS SALIM')->with('lahan')->firstOrFail();

    // AGUS SALIM adalah petani pertama menurut abjad.
    expect($lembar->getCell('B10')->getValue())->toBe('AGUS SALIM')
        ->and($lembar->getCell('C10')->getValue())->toBe($petani->nik)
        ->and($lembar->getCell('C10')->getDataType())->toBe('s')
        ->and($lembar->getCell('M10')->getValue())->toBe('PADI / PADI / JAGUNG')
        ->and($lembar->getCell('I10')->getCalculatedValue())->toEqual($petani->lahan->sum('luas_m2'))
        ->and($lembar->getMergeCells())->toHaveKey('B10:B'.(9 + $petani->lahan->count()))
        ->and($lembar->getCell('G11')->getValue())->toBe($petani->lahan->sortBy('id')->values()->get(1)->nomor_sppt);
});

test('tombol unduh menghasilkan file xlsx', function () {
    $this->get(route('cetak.rdkk-excel', ['tahun' => 2026, 'sumber' => 'estimasi']))
        ->assertOk()
        ->assertDownload('RDKK_POKTAN_DUSUN_CANGKRINGMALANG_2026_estimasi.xlsx');

    $this->get(route('cetak.rdkk-excel', ['sumber' => 'ngawur']))->assertSessionHasErrors('sumber');
});

test('formulir pendataan petani berisi identitas, sppt, dan luas garapan per mt', function () {
    $petani = Petani::where('nama', 'RIANTO')->with('lahan')->firstOrFail();
    $luasHa = number_format($petani->lahan->sum('luas_m2') / 10000, 3, ',', '.');

    $this->get(route('cetak.formulir', ['petani' => $petani, 'tahun' => 2026]))
        ->assertOk()
        ->assertSee('FORMULIR PENDATAAN PETANI TAHUN 2025')
        ->assertSee('UNTUK PENYUSUNAN RDKK TAHUN 2026')
        ->assertSee('POKTAN DUSUN CANGKRINGMALANG')
        ->assertSee($petani->nik)
        ->assertSee($petani->lahan->first()->nomor_sppt)
        ->assertSee($luasHa)
        ->assertSeeInOrder(['MT 1 (PADI)', 'MT 2 (PADI)', 'MT 3 (JAGUNG)'])
        ->assertSeeInOrder(['Ketua Kelompok Tani', 'KETUA POKTAN', 'Anggota Poktan', 'RIANTO']);
});

test('formulir semua petani mencetak satu halaman per petani yang punya lahan', function () {
    $respons = $this->get(route('cetak.formulir-semua', ['tahun' => 2026]))->assertOk();

    expect(substr_count($respons->getContent(), 'FORMULIR PENDATAAN PETANI TAHUN 2025'))
        ->toBe(Petani::where('aktif', true)->has('lahan')->count());
});

test('halaman cetak menampilkan tombol excel dan formulir', function () {
    $this->get(route('cetak.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Unduh Excel RDKK ajuan')
        ->assertSee(route('cetak.formulir-semua', ['tahun' => 2026]))
        ->assertSee('Formulir');
});

test('formulir petani poktan lain tidak dapat dibuka', function () {
    $petani = Petani::where('nama', 'RIANTO')->firstOrFail();
    $ketuaLain = User::factory()->for(Poktan::factory())->create();

    $this->actingAs($ketuaLain)->get(route('cetak.formulir', $petani))->assertNotFound();
});