<?php

use App\Models\AturanDosis;
use App\Models\Desa;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    // Aturan dosis adalah master umum per kecamatan yang dikelola Super Admin.
    // Kecamatan yang boleh dipilih diambil dari master alamat.
    Desa::create(['nama' => 'Carangrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    Desa::create(['nama' => 'Rejoagung', 'kecamatan' => 'Ploso', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);

    $this->actingAs(User::factory()->superAdmin()->create());
    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->urea = JenisPupuk::create(['nama' => 'Urea']);
});

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataAturanValid(int $komoditasId, int $jenisPupukId, array $ubahan = []): array
{
    return array_merge([
        'kecamatan' => 'Kesamben',
        'komoditas_id' => $komoditasId,
        'jenis_pupuk_id' => $jenisPupukId,
        'tahun' => 2026,
        'dosis_kg_per_ha' => 275,
        'sumber' => 'Rekonstruksi PDF RDKK 2026',
    ], $ubahan);
}

test('aturan dosis baru dapat disimpan dan tampil dalam bentuk IF-THEN', function () {
    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id))
        ->assertRedirect(route('aturan-dosis.index'))
        ->assertSessionHasNoErrors();

    $aturan = AturanDosis::first();

    expect($aturan->teksAturan())
        ->toBe('IF kecamatan = Kesamben AND komoditas = Padi AND pupuk = Urea AND tahun = 2026 THEN dosis = 275 kg/ha');

    $this->get(route('aturan-dosis.index'))
        ->assertSee($aturan->kode())
        ->assertSee('275 kg/ha');
});

test('aturan ganda untuk kombinasi yang sama ditolak', function () {
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id));

    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => 300]))
        ->assertSessionHasErrors('komoditas_id');

    expect(AturanDosis::count())->toBe(1);
});

test('kombinasi sama dengan tahun berbeda diterima sebagai aturan baru', function () {
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id));

    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id, ['tahun' => 2027]))
        ->assertSessionHasNoErrors();

    expect(AturanDosis::count())->toBe(2);
});

test('dosis harus bilangan bulat positif', function (mixed $dosisSalah) {
    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => $dosisSalah]))
        ->assertSessionHasErrors('dosis_kg_per_ha');
})->with([
    'nol' => 0,
    'desimal' => '275.5',
    'kosong' => '',
]);

test('komoditas yang tidak terdaftar ditolak', function () {
    $this->post(route('aturan-dosis.store'), dataAturanValid(99999, $this->urea->id))
        ->assertSessionHasErrors('komoditas_id');
});

test('aturan dapat diubah tanpa ditolak karena dirinya sendiri', function () {
    $aturan = AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id));

    $this->put(route('aturan-dosis.update', $aturan), dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => 280]))
        ->assertSessionHasNoErrors();

    expect($aturan->fresh()->dosis_kg_per_ha)->toBe(280);
});

test('aturan dapat dihapus', function () {
    $aturan = AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id));

    $this->delete(route('aturan-dosis.destroy', $aturan))->assertSessionHas('status');

    expect(AturanDosis::count())->toBe(0);
});

test('saringan tahun hanya menampilkan aturan tahun tersebut', function () {
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => 275]));
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['tahun' => 2027, 'dosis_kg_per_ha' => 290]));

    $this->get(route('aturan-dosis.index', ['tahun' => 2027]))
        ->assertSee('290 kg/ha')
        ->assertDontSee('275 kg/ha');
});


test('kecamatan yang tidak ada di master alamat ditolak', function () {
    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id, ['kecamatan' => 'Kesambenn']))
        ->assertSessionHasErrors('kecamatan');
});

test('saringan kecamatan hanya menampilkan aturan kecamatan tersebut', function () {
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => 275]));
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['kecamatan' => 'Ploso', 'dosis_kg_per_ha' => 310]));

    $this->get(route('aturan-dosis.index', ['kecamatan' => 'Ploso']))
        ->assertSee('310 kg/ha')
        ->assertDontSee('275 kg/ha');
});

test('ketua poktan hanya melihat aturan kecamatannya tanpa formulir ubah', function () {
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['dosis_kg_per_ha' => 275]));
    $aturanPloso = AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['kecamatan' => 'Ploso', 'dosis_kg_per_ha' => 310]));

    $ketua = User::factory()->for(Poktan::factory()->state(['kecamatan' => 'Kesamben']))->create();

    $this->actingAs($ketua)
        ->get(route('aturan-dosis.index'))
        ->assertOk()
        ->assertSee('275 kg/ha')
        ->assertDontSee('310 kg/ha')
        ->assertSee('Aturan dosis diatur oleh Super Admin')
        ->assertDontSee('Tambah Aturan');

    $this->post(route('aturan-dosis.store'), dataAturanValid($this->padi->id, $this->urea->id, ['tahun' => 2027]))->assertForbidden();
    $this->delete(route('aturan-dosis.destroy', $aturanPloso))->assertForbidden();
});

test('poktan memakai aturan dosis kecamatannya', function () {
    $aturan = AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id));
    AturanDosis::create(dataAturanValid($this->padi->id, $this->urea->id, ['kecamatan' => 'Ploso']));

    $poktanKesamben = Poktan::factory()->create(['kecamatan' => 'Kesamben']);

    expect($poktanKesamben->aturanDosis()->pluck('id')->all())->toBe([$aturan->id]);
});