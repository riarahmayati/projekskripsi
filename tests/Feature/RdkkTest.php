<?php

use App\Models\Kios;
use App\Models\Lahan;
use App\Models\Komoditas;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Rdkk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-19 10:00:00');

    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->user->poktan->buatDataAwal(2026);

    $this->kios = Kios::create(['kode' => 'RT0000052205', 'nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);
});

test('rdkk yang sudah ditetapkan dapat dicatat beserta kiosnya', function () {
    $this->post(route('rdkk.store'), [
        'tahun' => 2026,
        'kios_id' => $this->kios->id,
        'status' => 'ditetapkan',
        'tanggal_diserahkan' => '2025-12-01',
        'tanggal_ditetapkan' => '2025-12-24',
        'keterangan' => 'Cetak e-RDKK 24 Desember 2025',
    ])->assertRedirect(route('rdkk.index'))->assertSessionHasNoErrors();

    $this->get(route('rdkk.index'))
        ->assertOk()
        ->assertSeeInOrder(['2026', 'RT0000052205 - Rejeki Tani', 'Ditetapkan (tercatat di e-RDKK)', '01/12/2025', '24/12/2025']);
});

test('rdkk tahun yang sama tidak dapat dicatat dua kali', function () {
    Rdkk::create(['tahun' => 2026, 'status' => 'disusun']);

    $this->post(route('rdkk.store'), ['tahun' => 2026, 'status' => 'disusun'])
        ->assertSessionHasErrors('tahun');
});

test('tanggal wajib sesuai status alur rdkk', function (array $isian, string $kolom) {
    $this->post(route('rdkk.store'), ['tahun' => 2026, ...$isian])->assertSessionHasErrors($kolom);
})->with([
    'diserahkan tanpa tanggal' => [['status' => 'diserahkan'], 'tanggal_diserahkan'],
    'ditetapkan tanpa tanggal' => [['status' => 'ditetapkan', 'tanggal_diserahkan' => '2025-12-01'], 'tanggal_ditetapkan'],
    'ditetapkan sebelum diserahkan' => [['status' => 'ditetapkan', 'tanggal_diserahkan' => '2025-12-10', 'tanggal_ditetapkan' => '2025-12-01'], 'tanggal_ditetapkan'],
]);

test('kios yang tidak terdaftar di master tidak dapat dipilih', function () {
    $this->post(route('rdkk.store'), ['tahun' => 2026, 'status' => 'disusun', 'kios_id' => 99999])
        ->assertSessionHasErrors('kios_id');
});

test('rdkk poktan lain tidak terlihat dan tidak dapat diubah', function () {
    $this->actingAs(User::factory()->create());
    $rdkkLain = Rdkk::create(['tahun' => 2025, 'status' => 'disusun', 'keterangan' => 'RDKK POKTAN LAIN']);

    $this->actingAs($this->user);
    $this->get(route('rdkk.index'))->assertDontSee('RDKK POKTAN LAIN');
    $this->get(route('rdkk.edit', $rdkkLain))->assertNotFound();
});

test('cetak rdkk menampilkan kios dari master rdkk', function () {
    $petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => 3400]);
    PenggunaanLahan::create([
        'lahan_id' => $lahan->id,
        'musim_tanam_id' => $this->user->poktan->musimTanam()->where('periode', 1)->value('id'),
        'komoditas_id' => Komoditas::where('nama', 'Padi')->value('id'),
        'luas_tanam_m2' => 3400,
    ]);
    Rdkk::create(['tahun' => 2026, 'status' => 'ditetapkan', 'kios_id' => $this->kios->id, 'tanggal_diserahkan' => '2025-12-01', 'tanggal_ditetapkan' => '2025-12-24']);

    $this->get(route('cetak.rdkk', ['tahun' => 2026]))
        ->assertOk()
        ->assertSeeInOrder(['Komoditas', 'PADI', 'Kios', 'RT0000052205 - REJEKI TANI', 'AGUS SALIM']);
});

test('formulir penebusan langsung memilih kios yang tercantum di rdkk', function () {
    Kios::create(['nama' => 'Kios Cadangan', 'jenis' => 'koperasi']);
    Rdkk::create(['tahun' => 2026, 'status' => 'disusun', 'kios_id' => $this->kios->id]);
    $petani = Petani::factory()->create();

    $this->get(route('transaksi.create', ['petani_id' => $petani->id]))
        ->assertOk()
        ->assertSee('<option value="'.$this->kios->id.'" selected>', false);
});

test('kios yang tercantum di rdkk tidak dapat dihapus', function () {
    Rdkk::create(['tahun' => 2026, 'status' => 'disusun', 'kios_id' => $this->kios->id]);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->delete(route('kios.destroy', $this->kios))
        ->assertSessionHas('error');

    expect(Kios::find($this->kios->id))->not->toBeNull();
});

test('master rdkk hanya untuk ketua poktan', function () {
    $this->actingAs(User::factory()->gapoktan()->create())
        ->get(route('rdkk.index'))
        ->assertForbidden();
});