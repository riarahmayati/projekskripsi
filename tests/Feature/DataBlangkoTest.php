<?php

use App\Models\Komoditas;
use App\Models\JenisPupuk;
use App\Models\Lahan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('formulir petani memuat data identitas sesuai blangko', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('petani.create'))
        ->assertOk()
        ->assertSee('Tempat lahir')
        ->assertSee('Tanggal lahir')
        ->assertSee('Nama ibu kandung')
        ->assertSee('Alamat (sesuai KTP)');
});

test('data identitas petani tersimpan lengkap', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('petani.store'), [
        'nik' => '3517000000000001',
        'nama' => 'AGUS SALIM',
        'tempat_lahir' => 'Jombang',
        'tanggal_lahir' => '1980-05-17',
        'nama_ibu_kandung' => 'SITI AMINAH',
        'alamat' => 'Dsn. Cangkringmalang RT 001 RW 001',
        'aktif' => '1',
    ])->assertSessionHasNoErrors();

    $petani = Petani::where('nik', '3517000000000001')->first();

    expect($petani->tempat_lahir)->toBe('Jombang')
        ->and($petani->tanggal_lahir->toDateString())->toBe('1980-05-17')
        ->and($petani->nama_ibu_kandung)->toBe('SITI AMINAH');
});

test('tanggal lahir di masa depan ditolak', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('petani.store'), [
        'nik' => '3517000000000001',
        'nama' => 'AGUS SALIM',
        'tanggal_lahir' => now()->addDay()->toDateString(),
        'aktif' => '1',
    ])->assertSessionHasErrors('tanggal_lahir');

    expect(Petani::count())->toBe(0);
});

test('batas lahan tersimpan bersama bidang lahan', function () {
    $this->actingAs(User::factory()->create());
    $petani = Petani::factory()->create();

    $this->get(route('lahan.create'))->assertOk()->assertSee('Batas sebelah utara');

    $this->post(route('lahan.store'), [
        'petani_id' => $petani->id,
        'luas_m2' => 1512,
        'status_kepemilikan' => 'penggarap',
        'batas_utara' => 'Sawah Pak A',
        'batas_selatan' => 'Perumahan',
        'batas_barat' => 'Jalan raya',
        'batas_timur' => 'Sungai',
    ])->assertSessionHasNoErrors();

    $lahan = Lahan::first();

    expect($lahan->batas_utara)->toBe('Sawah Pak A')
        ->and($lahan->batas_selatan)->toBe('Perumahan')
        ->and($lahan->batas_barat)->toBe('Jalan raya')
        ->and($lahan->batas_timur)->toBe('Sungai');
});

test('luas diusahakan, luas dimiliki, dan status kepemilikan diturunkan dari bidang lahan', function () {
    $this->actingAs(User::factory()->create());

    $petaniCampuran = Petani::factory()->create();
    Lahan::factory()->for($petaniCampuran)->create(['luas_m2' => 1000, 'status_kepemilikan' => 'pemilik']);
    Lahan::factory()->for($petaniCampuran)->create(['luas_m2' => 500, 'status_kepemilikan' => 'penggarap']);

    $petaniPenggarap = Petani::factory()->create();
    Lahan::factory()->for($petaniPenggarap)->create(['luas_m2' => 800, 'status_kepemilikan' => 'penggarap']);

    $petaniTanpaLahan = Petani::factory()->create();

    expect($petaniCampuran->luasDiusahakanM2())->toBe(1500)
        ->and($petaniCampuran->luasDimilikiM2())->toBe(1000)
        ->and($petaniCampuran->statusKepemilikanBlangko())->toBe(Petani::STATUS_PEMILIK_PENGGARAP)
        ->and($petaniPenggarap->luasDimilikiM2())->toBe(0)
        ->and($petaniPenggarap->statusKepemilikanBlangko())->toBe(Petani::STATUS_PENGGARAP)
        ->and($petaniTanpaLahan->statusKepemilikanBlangko())->toBeNull();
});

test('data awal poktan memuat komoditas pada blangko dan aman dijalankan berulang', function () {
    $poktan = Poktan::factory()->create();

    $poktan->buatDataAwal(2026);
    $poktan->buatDataAwal(2026);

    $namaKomoditas = Komoditas::pluck('nama');

    expect($namaKomoditas)->toHaveCount(10)
        ->and($namaKomoditas)->toContain('Padi', 'Jagung', 'Kedelai', 'Ubi Kayu', 'Cabai', 'Bawang Merah', 'Bawang Putih', 'Kakao', 'Kopi')
        ->and(JenisPupuk::count())->toBe(5)
        ->and($poktan->musimTanam()->count())->toBe(3);
});