<?php

use App\Models\Lahan;
use App\Models\Petani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
});

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataPetaniValid(array $ubahan = []): array
{
    return array_merge([
        'nik' => '3517000000000001',
        'no_kk' => '3517000000000099',
        'nama' => 'AGUS SALIM',
        'alamat' => 'Dsn. Cangkringmalang',
        'no_hp' => '081234567890',
        'aktif' => '1',
    ], $ubahan);
}

test('daftar petani dapat dibuka dan menampilkan nama petani', function () {
    Petani::factory()->create(['nama' => 'RIANTO']);

    $this->get(route('petani.index'))
        ->assertOk()
        ->assertSee('RIANTO');
});

test('daftar petani tidak dapat dibuka sebelum login', function () {
    auth()->logout();

    $this->get(route('petani.index'))->assertRedirect(route('login'));
});

test('pencarian menampilkan petani yang cocok saja', function () {
    Petani::factory()->create(['nama' => 'RIANTO']);
    Petani::factory()->create(['nama' => 'SAHUDI']);

    $this->get(route('petani.index', ['cari' => 'rian']))
        ->assertSee('RIANTO')
        ->assertDontSee('SAHUDI');
});

test('petani baru dapat disimpan', function () {
    $this->post(route('petani.store'), dataPetaniValid())
        ->assertRedirect(route('petani.index'))
        ->assertSessionHas('status');

    expect(Petani::where('nik', '3517000000000001')->first())
        ->nama->toBe('AGUS SALIM')
        ->aktif->toBeTrue();
});

test('nik yang sudah terdaftar ditolak', function () {
    Petani::factory()->create(['nik' => '3517000000000001']);

    $this->post(route('petani.store'), dataPetaniValid())
        ->assertSessionHasErrors('nik');

    expect(Petani::count())->toBe(1);
});

test('nik yang bukan 16 angka ditolak', function () {
    $this->post(route('petani.store'), dataPetaniValid(['nik' => '12345']))
        ->assertSessionHasErrors('nik');

    expect(Petani::count())->toBe(0);
});

test('data petani dapat diubah tanpa ditolak karena nik miliknya sendiri', function () {
    $petani = Petani::factory()->create(['nik' => '3517000000000001']);

    $this->put(route('petani.update', $petani), dataPetaniValid(['nama' => 'AGUS SALIM BARU', 'aktif' => null]))
        ->assertRedirect(route('petani.index'))
        ->assertSessionHasNoErrors();

    expect($petani->fresh())
        ->nama->toBe('AGUS SALIM BARU')
        ->aktif->toBeFalse();
});

test('petani tanpa lahan dapat dihapus', function () {
    $petani = Petani::factory()->create();

    $this->delete(route('petani.destroy', $petani))
        ->assertRedirect(route('petani.index'));

    expect(Petani::count())->toBe(0);
});

test('petani yang masih memiliki lahan tidak dapat dihapus', function () {
    $petani = Petani::factory()->create();
    Lahan::create(['petani_id' => $petani->id, 'luas_m2' => 3400, 'status_kepemilikan' => 'pemilik']);

    $this->delete(route('petani.destroy', $petani))
        ->assertSessionHas('error');

    expect(Petani::count())->toBe(1);
});