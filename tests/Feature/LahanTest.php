<?php

use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->petani = Petani::factory()->create(['nama' => 'RIANTO']);
});

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataLahanValid(int $petaniId, array $ubahan = []): array
{
    return array_merge([
        'petani_id' => $petaniId,
        'nomor_sppt' => '004.001-0025.0',
        'luas_m2' => 1346,
        'status_kepemilikan' => 'pemilik',
        'koordinat' => '-7.480936,112.342861',
        'keterangan' => null,
    ], $ubahan);
}

test('daftar lahan dapat dibuka', function () {
    Lahan::factory()->for($this->petani)->create(['nomor_sppt' => '004.001-0087.0']);

    $this->get(route('lahan.index'))
        ->assertOk()
        ->assertSee('RIANTO')
        ->assertSee('004.001-0087.0');
});

test('saringan per petani menampilkan total luas lahannya', function () {
    Lahan::factory()->for($this->petani)->create(['luas_m2' => 2020]);
    Lahan::factory()->for($this->petani)->create(['luas_m2' => 5498]);
    Lahan::factory()->create(['luas_m2' => 9999]);

    $this->get(route('lahan.index', ['petani_id' => $this->petani->id]))
        ->assertOk()
        ->assertSee('7.518 m²')
        ->assertSee('0,7518 ha');
});

test('bidang lahan baru dapat disimpan', function () {
    $this->post(route('lahan.store'), dataLahanValid($this->petani->id))
        ->assertRedirect(route('lahan.index', ['petani_id' => $this->petani->id]))
        ->assertSessionHasNoErrors();

    expect($this->petani->lahan()->first())
        ->luas_m2->toBe(1346)
        ->nomor_sppt->toBe('004.001-0025.0');
});

test('luas lahan harus bilangan bulat positif dalam m2', function (mixed $luasSalah) {
    $this->post(route('lahan.store'), dataLahanValid($this->petani->id, ['luas_m2' => $luasSalah]))
        ->assertSessionHasErrors('luas_m2');

    expect(Lahan::count())->toBe(0);
})->with([
    'nol' => 0,
    'negatif' => -100,
    'desimal' => '1346.5',
    'huruf' => 'abc',
]);

test('petani yang tidak terdaftar ditolak', function () {
    $this->post(route('lahan.store'), dataLahanValid(99999))
        ->assertSessionHasErrors('petani_id');
});

test('format koordinat yang salah ditolak', function () {
    $this->post(route('lahan.store'), dataLahanValid($this->petani->id, ['koordinat' => 'jombang']))
        ->assertSessionHasErrors('koordinat');
});

test('halaman ubah bidang lahan dapat dibuka', function () {
    $lahan = Lahan::factory()->for($this->petani)->create(['nomor_sppt' => '004.001-0127.0']);

    $this->get(route('lahan.edit', $lahan))
        ->assertOk()
        ->assertSee('Ubah Bidang Lahan')
        ->assertSee('004.001-0127.0');
});

test('bidang lahan dapat diubah', function () {
    $lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 1000]);

    $this->put(route('lahan.update', $lahan), dataLahanValid($this->petani->id, ['luas_m2' => 1750]))
        ->assertSessionHasNoErrors();

    expect($lahan->fresh()->luas_m2)->toBe(1750);
});

test('bidang lahan yang belum dipakai dapat dihapus', function () {
    $lahan = Lahan::factory()->for($this->petani)->create();

    $this->delete(route('lahan.destroy', $lahan))->assertSessionHas('status');

    expect(Lahan::count())->toBe(0);
});

test('bidang lahan yang sudah dicatat penggunaannya tidak dapat dihapus', function () {
    $lahan = Lahan::factory()->for($this->petani)->create();
    PenggunaanLahan::create([
        'lahan_id' => $lahan->id,
        'musim_tanam_id' => MusimTanam::create(['tahun' => 2026, 'periode' => 1])->id,
        'komoditas_id' => Komoditas::create(['nama' => 'Padi'])->id,
        'luas_tanam_m2' => $lahan->luas_m2,
    ]);

    $this->delete(route('lahan.destroy', $lahan))->assertSessionHas('error');

    expect(Lahan::count())->toBe(1);
});