<?php

use App\Models\AturanDosis;
use App\Models\Gapoktan;
use App\Models\JenisPupuk;
use App\Models\KuotaResmi;
use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use App\Services\RekapRdkkDesa;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Menyiapkan satu poktan berisi satu petani padi dengan luas tanam tertentu di musim tanam tertentu.
 * Dosis padi: Urea 275 kg/ha, NPK 250 kg/ha (sama dengan RDKK 2026 Kesamben).
 *
 * @param  list<int>  $daftarPeriode
 */
function poktanUntukRekapDesa(Gapoktan $gapoktan, string $nama, int $luasM2, array $daftarPeriode): Poktan
{
    $poktan = Poktan::factory()->for($gapoktan)->create(['nama' => $nama, 'kecamatan' => 'Kesamben']);
    $poktan->buatDataAwal(2026);

    $padiId = Komoditas::where('nama', 'Padi')->value('id');

    foreach (['Urea' => 275, 'NPK' => 250] as $namaPupuk => $dosis) {
        AturanDosis::firstOrCreate([
            'kecamatan' => 'Kesamben',
            'komoditas_id' => $padiId,
            'jenis_pupuk_id' => JenisPupuk::where('nama', $namaPupuk)->value('id'),
            'tahun' => 2026,
            'dosis_kg_per_ha' => $dosis,
            'sumber' => 'Uji',
        ]);
    }

    $petani = Petani::factory()->create(['poktan_id' => $poktan->id, 'nama' => 'PETANI '.mb_strtoupper($nama), 'aktif' => true]);
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => $luasM2]);

    foreach ($daftarPeriode as $periode) {
        PenggunaanLahan::create([
            'lahan_id' => $lahan->id,
            'musim_tanam_id' => $poktan->musimTanam()->where('tahun', 2026)->where('periode', $periode)->value('id'),
            'komoditas_id' => $padiId,
            'luas_tanam_m2' => $luasM2,
        ]);
    }

    return $poktan;
}

/**
 * Gapoktan Cangkringmalang membawahi:
 *  - Poktan Satu: padi 0,34 ha di MT 1 → Urea 93, NPK 85.
 *  - Poktan Dua : padi 1 ha di MT 1 dan MT 2 → Urea 275 + 275, NPK 250 + 250.
 * Gapoktan Lain membawahi Poktan Tiga (tidak boleh ikut direkap).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-19 10:00:00');

    $this->gapoktan = Gapoktan::factory()->create(['nama' => 'Cangkringmalang', 'nama_ketua' => 'Ketua Gapoktan Uji']);
    $gapoktanLain = Gapoktan::factory()->create(['nama' => 'Gapoktan Lain']);

    $this->poktanSatu = poktanUntukRekapDesa($this->gapoktan, 'Poktan Satu', 3400, [1]);
    poktanUntukRekapDesa($this->gapoktan, 'Poktan Dua', 10000, [1, 2]);
    poktanUntukRekapDesa($gapoktanLain, 'Poktan Tiga', 5000, [1]);

    $this->pengurus = User::factory()->gapoktan($this->gapoktan)->create();
});

test('gapoktan mencetak rekap rdkk tingkat desa untuk semua poktan anggotanya', function () {
    $this->actingAs($this->pengurus)
        ->get(route('gapoktan.rekap-rdkk', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('REKAPITULASI RDKK PUPUK BERSUBSIDI TINGKAT DESA/GAPOKTAN')
        ->assertSee('TANAMAN PANGAN')
        ->assertSeeInOrder([
            'Poktan Dua', '2,000', '275', '275', '0', '550', '250', '250', '0', '500',
            'Poktan Satu', '0,340', '93', '0', '0', '93', '85', '0', '0', '85',
            'Total', '2,340', '368', '275', '0', '643',
        ])
        ->assertSee('Ketua Gapoktan Uji')
        ->assertSee('Kepala Desa/Lurah')
        ->assertSee('Penyuluh Pendamping')
        ->assertDontSee('Poktan Tiga');
});

test('rekap desa sama dengan jumlah rdkk setiap poktan', function () {
    $this->actingAs($this->pengurus);

    $tabel = app(RekapRdkkDesa::class)->susun($this->gapoktan, 2026, 'estimasi')['Tanaman Pangan'];

    expect($tabel['baris'])->toHaveCount(2)
        ->and($tabel['total']['rencana_m2'])->toBe(23400)
        ->and($tabel['total']['pupuk']['Urea'])->toBe([1 => 368, 2 => 275, 3 => 0])
        ->and($tabel['total']['pupuk']['NPK'])->toBe([1 => 335, 2 => 250, 3 => 0]);
});

test('rekap desa dapat memakai angka kuota resmi', function () {
    $petaniSatu = Petani::where('poktan_id', $this->poktanSatu->id)->first();

    KuotaResmi::create([
        'petani_id' => $petaniSatu->id,
        'musim_tanam_id' => $this->poktanSatu->musimTanam()->where('periode', 1)->value('id'),
        'komoditas_id' => Komoditas::where('nama', 'Padi')->value('id'),
        'jenis_pupuk_id' => JenisPupuk::where('nama', 'Urea')->value('id'),
        'jumlah_kg' => 100,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);

    $this->actingAs($this->pengurus)
        ->get(route('gapoktan.rekap-rdkk', ['tahun' => 2026, 'sumber' => 'kuota']))
        ->assertOk()
        ->assertSee('Kuota Resmi')
        ->assertSeeInOrder(['Poktan Satu', '0,340', '100', '0', '0', '100']);
});

test('rekap rdkk desa tidak dapat dibuka ketua poktan', function () {
    $this->actingAs(User::factory()->for($this->poktanSatu)->create())
        ->get(route('gapoktan.rekap-rdkk'))
        ->assertForbidden();
});

test('super admin melihat rekap desa gapoktan dari poktan yang dipantau, sama dengan milik gapoktan', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.pantau-poktan.update'), ['poktan_id' => $this->poktanSatu->id]);

    $this->get(route('gapoktan.rekap-rdkk', ['tahun' => 2026]))
        ->assertOk()
        ->assertSeeInOrder([
            'Poktan Dua', '2,000', '275', '275', '0', '550',
            'Poktan Satu', '0,340', '93', '0', '0', '93',
            'Total', '2,340', '368', '275', '0', '643',
        ])
        ->assertDontSee('Poktan Tiga');
});

test('menu gapoktan menampilkan rekap rdkk tingkat desa', function () {
    $this->actingAs($this->pengurus)
        ->get(route('dashboard'))
        ->assertSee(route('gapoktan.rekap-rdkk'))
        ->assertDontSee('segera');
});