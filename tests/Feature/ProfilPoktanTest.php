<?php

use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $this->poktan = Poktan::factory()->create([
        'nama' => 'Poktan Cangkringmalang',
        'desa' => 'Carangrejo',
        'kecamatan' => 'Kesamben',
    ]);
    $this->ketua = User::factory()->for($this->poktan)->create(['username' => 'ketua']);

    $this->actingAs($this->ketua);
});

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataProfilValid(array $ubahan = []): array
{
    return array_merge([
        'nama' => 'Poktan Cangkringmalang Makmur',
        'gapoktan' => 'Gapoktan Carangrejo',
        'dusun' => 'Cangkringmalang',
        'desa' => 'Carangrejo',
        'kabupaten' => 'Jombang',
        'nama_ketua' => 'Slamet Riyadi',
        'nama_ppl' => 'Ika Wulandari',
    ], $ubahan);
}

test('halaman profil menampilkan identitas poktan', function () {
    $this->get(route('profil.edit'))
        ->assertOk()
        ->assertSee('Poktan Cangkringmalang')
        ->assertSee('Kesamben')
        ->assertSee('Nama PPL pendamping')
        ->assertSee('Ganti password');
});

test('identitas poktan dapat diperbarui tetapi kecamatan tidak berubah', function () {
    $this->put(route('profil.update'), dataProfilValid(['kecamatan' => 'Ploso']))
        ->assertRedirect(route('profil.edit'))
        ->assertSessionHasNoErrors();

    $poktan = $this->poktan->fresh();

    expect($poktan->nama)->toBe('Poktan Cangkringmalang Makmur')
        ->and($poktan->nama_ppl)->toBe('Ika Wulandari')
        ->and($poktan->kecamatan)->toBe('Kesamben')
        ->and($this->ketua->fresh()->name)->toBe('Slamet Riyadi');
});

test('poktan boleh menyimpan profil tanpa mengubah namanya', function () {
    $this->put(route('profil.update'), dataProfilValid(['nama' => 'Poktan Cangkringmalang']))
        ->assertSessionHasNoErrors();
});

test('nama yang sudah dipakai poktan lain pada desa dan kecamatan yang sama ditolak', function () {
    Poktan::factory()->create(['nama' => 'Poktan Lain', 'desa' => 'Carangrejo', 'kecamatan' => 'Kesamben']);

    $this->put(route('profil.update'), dataProfilValid(['nama' => 'Poktan Lain']))
        ->assertSessionHasErrors('nama');

    expect($this->poktan->fresh()->nama)->toBe('Poktan Cangkringmalang');
});

test('password dapat diganti dengan password lama yang benar', function () {
    $this->put(route('profil.password'), [
        'current_password' => 'password',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertRedirect(route('profil.edit'))->assertSessionHas('status');

    expect(Hash::check('passwordbaru1', $this->ketua->fresh()->password))->toBeTrue();
});

test('password lama yang salah ditolak', function () {
    $this->put(route('profil.password'), [
        'current_password' => 'salah-total',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertSessionHasErrors('current_password', errorBag: 'gantiPassword');

    expect(Hash::check('password', $this->ketua->fresh()->password))->toBeTrue();
});

test('password baru kurang dari 8 karakter ditolak', function () {
    $this->put(route('profil.password'), [
        'current_password' => 'password',
        'password' => 'pendek',
        'password_confirmation' => 'pendek',
    ])->assertSessionHasErrors('password', errorBag: 'gantiPassword');
});